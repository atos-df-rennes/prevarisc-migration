<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Platau\ConsultationImporter;
use App\Platau\Dto\Consultation;
use App\Platau\Dto\Dossier;
use App\Platau\Dto\Nomenclature;
use App\Tests\Factory\UtilisateurFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
#[Group('database')]
#[WithEnvironmentVariable('PISTE_CLIENT_ID', 'client-recette')]
#[WithEnvironmentVariable('PISTE_CLIENT_SECRET', 'secret-fictif')]
#[WithEnvironmentVariable('PISTE_ACCESS_TOKEN_URL', 'https://oauth.example.test/token')]
#[WithEnvironmentVariable('PLATAU_URL', 'https://api.example.test/dau/')]
#[WithEnvironmentVariable('PLATAU_ID_ACTEUR_APPELANT', 'ACTEUR-TEST')]
#[WithEnvironmentVariable('PREVARISC_REAL_DATA_PATH', '')]
#[WithEnvironmentVariable('PREVARISC_DB_PLATAU_USER_ID', '')]
final class PlatauImportHistoriqueTest extends PlatauEchangeTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_ENV['PREVARISC_DB_PLATAU_USER_ID'] = (string) UtilisateurFactory::createOne()->getId();
    }

    public function testCreateurInconnuRefuseAvantToutAppelDistant(): void
    {
        $_ENV['PREVARISC_DB_PLATAU_USER_ID'] = (string) $this->db->fetchOne('SELECT MAX(ID_UTILISATEUR) + 1 FROM utilisateur');

        $this->assertNotSame(Command::SUCCESS, $this->console->run(['command' => 'import']));
        $this->assertStringContainsString('Utilisateur Prevarisc introuvable', $this->console->getDisplay());
        $this->assertDepreciationVisible();
        $this->assertCount(0, $this->calls->getTracedRequests());
    }

    public function testImportTraiteToutesLesConsultationsSansSimulerDeNotification(): void
    {
        $this->dossier(0, 'taken_into_account');
        $premiere = $this->page([self::ID, 'AAA-BBB-002', 'AAA-BBB-003'], 2);
        $seconde = $this->page(['AAA-BBB-004'], 2);
        $this->http->setResponseFactory([$this->token(), $premiere, $seconde]);

        $this->assertSame(Command::SUCCESS, $this->console->run(['command' => 'import']), $this->console->getDisplay());
        $this->assertEtatRecherche($premiere, 1);
        $this->assertStringContainsString('numeroPage=1', $seconde->getRequestUrl());
        $this->assertSame(['taken_into_account', 'awaiting', 'awaiting', 'awaiting'], $this->db->fetchFirstColumn('SELECT STATUT_PEC FROM platauconsultation ORDER BY ID_PLATAU'));
        $this->assertSame(['AAA-BBB-002', 'AAA-BBB-003', 'AAA-BBB-004'], $this->db->fetchFirstColumn('SELECT ID_PLATAU FROM dossier WHERE ID_PLATAU <> ? AND DATE_NOTIFICATION IS NULL ORDER BY ID_PLATAU', [self::ID]));
        $this->assertCount(3, $this->calls->getTracedRequests());
    }

    public function testRefusDeLaSecondePageNeLaissePasDeLotPartiellementImporte(): void
    {
        $this->http->setResponseFactory([$this->token(), $this->page([self::ID], 2), new JsonMockResponse([], ['http_code' => 403])]);
        $this->assertNotSame(Command::SUCCESS, $this->console->run(['command' => 'platau:import']));
        $this->assertStringContainsString('403', $this->console->getDisplay());
        $this->assertSame([], $this->db->fetchFirstColumn('SELECT ID_PLATAU FROM dossier'));
    }

    public function testUneConsultationEnErreurNEmpechePasLImportDeLaSuivante(): void
    {
        $page = new JsonMockResponse(['nombrePages' => 1, 'resultats' => [
            ['dossier' => ['idDossier' => 'DOS-001', 'nomTypeDossier' => ['idNom' => 7], 'consultations' => [['idConsultation' => 'AAA-BBB-002']]]],
            ['dossier' => ['idDossier' => 'DOS-002', 'nomTypeDossier' => ['idNom' => 3], 'consultations' => [['idConsultation' => self::ID]]]],
        ]]);
        $this->http->setResponseFactory([$this->token(), $page]);
        $this->assertSame(Command::SUCCESS, $this->console->run(['command' => 'platau:import']));
        $this->assertStringContainsString('non supportée', $this->console->getDisplay());
        $this->assertSame([self::ID], $this->db->fetchFirstColumn('SELECT ID_PLATAU FROM dossier'));
    }

    /** @return iterable<string, array{bool}> */
    public static function originesReception(): iterable
    {
        yield 'notification' => [true];
        yield 'import historique' => [false];
    }

    #[DataProvider('originesReception')]
    public function testReceptionCommuneEtRejeuSansRechercheDesActeurs(bool $fromNotification): void
    {
        $this->http->setResponseFactory([
            $this->token(),
            new JsonMockResponse(['resultats' => [['idActeur' => 'INS', 'designationActeur' => 'Service instructeur fictif']]]),
            new JsonMockResponse(['resultats' => [['idActeur' => 'CST', 'designationActeur' => 'Service consultant fictif']]]),
        ]);
        $importer = self::getContainer()->get(ConsultationImporter::class);
        $dossier = new Dossier(
            new Consultation(self::ID, idServiceConsultant: 'CST'),
            idServiceInstructeur: 'INS',
            nomTypeDossier: new Nomenclature(idNom: 3),
        );

        $localId = $importer->recevoir($dossier, $fromNotification);
        $this->assertNotNull($localId);
        $this->assertSame($localId, $importer->dossierId(self::ID));
        $row = $this->db->fetchAssociative('SELECT * FROM dossier WHERE ID_DOSSIER = ?', [$localId]);
        $this->assertIsArray($row);
        $this->assertSame($fromNotification, null !== $row['DATE_NOTIFICATION']);
        $this->assertSame('Service instructeur fictif', $row['SERVICEINSTRUC_DOSSIER']);
        $this->assertStringContainsString('Service consultant fictif', (string) $row['OBSERVATION_DOSSIER']);
        $this->assertSame('awaiting', $this->db->fetchOne('SELECT STATUT_PEC FROM platauconsultation WHERE ID_PLATAU = ?', [self::ID]));

        $this->db->update('platauconsultation', ['STATUT_PEC' => 'taken_into_account'], ['ID_PLATAU' => self::ID]);
        $this->assertNull($importer->recevoir($dossier, $fromNotification));
        $this->assertCount(3, $this->calls->getTracedRequests());
        $this->assertSame([$row], $this->db->fetchAllAssociative('SELECT * FROM dossier'));
        $this->assertSame('taken_into_account', $this->db->fetchOne('SELECT STATUT_PEC FROM platauconsultation WHERE ID_PLATAU = ?', [self::ID]));
    }

    /** @return iterable<string, array{mixed}> */
    public static function identifiantsDossierInvalides(): iterable
    {
        yield 'absent' => [null];
        yield 'mauvais type' => [123];
        yield 'vide' => [' '];
        yield 'répertoire courant' => ['.'];
        yield 'répertoire parent' => ['..'];
    }

    #[DataProvider('identifiantsDossierInvalides')]
    public function testImportPiecesRefuseUnIdentifiantDeDossierInvalide(mixed $id): void
    {
        $this->dossier(null);
        $this->http->setResponseFactory([
            $this->token(),
            new JsonMockResponse(['nombrePages' => 1, 'resultats' => [['dossier' => [
                'idDossier' => $id,
                'consultations' => [['idConsultation' => self::ID]],
            ]]]]),
        ]);

        $this->assertSame(Command::SUCCESS, $this->console->run(['command' => 'import-pieces']));
        $this->assertStringContainsString('Identifiant de dossier manquant ou incorrect.', $this->console->getDisplay());
        $this->assertCount(2, $this->calls->getTracedRequests());
        $this->assertSame([], $this->db->fetchFirstColumn('SELECT ID_PIECEJOINTE FROM piecejointe'));
    }

    public function testImportPiecesContinueApresUnEchecEtNeDupliquePasAuRejeu(): void
    {
        $local = $this->dossier(null);
        // Reproduit un dossier historique antérieur à la contrainte de clé étrangère.
        $this->db->executeStatement('SET SESSION FOREIGN_KEY_CHECKS = 0');
        try {
            $this->db->delete('platauconsultation', ['ID_PLATAU' => self::ID]);
        } finally {
            $this->db->executeStatement('SET SESSION FOREIGN_KEY_CHECKS = 1');
        }
        $page = $this->page(['AAA-BBB-002', self::ID]);
        $piece = ['idPiece' => 'PJ-001', 'noPiece' => 'PC1', 'noVersion' => 1, 'txFileName' => 'plan',
            'url' => 'https://stockage.example.test/plan', 'token' => 'ticket-fictif'];
        $liste = new JsonMockResponse([[], $piece]);
        $fichier = new MockResponse('contenu de recette', ['response_headers' => ['Content-Disposition: attachment; filename="plan.pdf"']]);
        $this->http->setResponseFactory([$this->token(), $page, $liste, $fichier]);
        $this->assertSame(Command::SUCCESS, $this->console->run(['command' => 'platau:import-pieces']), $this->console->getDisplay());
        $this->assertEtatRecherche($page, 3);
        $this->assertStringContainsString('échec', mb_strtolower($this->console->getDisplay()));
        $this->assertSame('https://api.example.test/dau/dossiers/DOS-001/pieces', $liste->getRequestUrl());
        $id = $this->db->fetchOne('SELECT p.ID_PIECEJOINTE FROM piecejointe p JOIN dossierpj d USING (ID_PIECEJOINTE) WHERE d.ID_DOSSIER = ? AND p.DATE_NOTIFICATION IS NULL', [$local]);
        $this->assertNotFalse($id);
        $this->assertSame('contenu de recette', file_get_contents($this->directory.'/uploads/pieces-jointes/'.$id.'.pdf'));
        $this->assertSame([self::ID], $this->db->fetchFirstColumn('SELECT ID_PLATAU FROM dossier'));

        $rejeu = $this->page([self::ID]);
        $this->http->setResponseFactory([$rejeu, new JsonMockResponse([$piece])]);
        $this->assertSame(Command::SUCCESS, $this->console->run(['command' => 'import-pieces', '--force-non-pec' => true]));
        $this->assertEtatRecherche($rejeu, 1);
        $this->assertCount(6, $this->calls->getTracedRequests());
        $this->assertSame(['PJ-001'], $this->db->fetchFirstColumn('SELECT ID_PLATAU FROM piecejointe'));
        $this->assertSame([], $this->db->fetchFirstColumn('SELECT ID_PLATAU FROM platauconsultation'));
    }

    /** @return iterable<string, array{string}> */
    public static function commandes(): iterable
    {
        foreach (['import', 'platau:import', 'import-pieces', 'platau:import-pieces'] as $nom) {
            yield $nom => [$nom];
        }
    }

    #[DataProvider('commandes')]
    public function testDepreciationVisibleDansLAideEtSurLotVide(string $nom): void
    {
        $this->assertSame(Command::SUCCESS, $this->console->run(['command' => 'help', 'command_name' => $nom]));
        $this->assertDepreciationVisible();
        $this->http->setResponseFactory([$this->token(), new JsonMockResponse(['nombrePages' => 0, 'resultats' => []])]);
        $this->assertSame(Command::SUCCESS, $this->console->run(['command' => $nom]));
        $this->assertDepreciationVisible();
    }

    private function assertDepreciationVisible(): void
    {
        $this->assertStringContainsString('déprécié', mb_strtolower($this->console->getDisplay()));
        $this->assertStringContainsString('platau:lecture-notifications', $this->console->getDisplay());
    }

    /** @param list<string> $ids */
    private function page(array $ids, int $pages = 1): JsonMockResponse
    {
        return new JsonMockResponse(['nombrePages' => $pages, 'resultats' => [['dossier' => [
            'idDossier' => 'DOS-001', 'nomTypeDossier' => ['idNom' => 3],
            'consultations' => array_map(static fn (string $id): array => ['idConsultation' => $id], $ids),
        ]]]]);
    }

    private function assertEtatRecherche(JsonMockResponse $page, int $etat): void
    {
        $this->assertSame('POST', $page->getRequestMethod());
        $this->assertStringStartsWith('https://api.example.test/dau/consultations/recherche?', $page->getRequestUrl());
        $this->assertSame(['criteresSurConsultations' => ['nomEtatConsultation' => [$etat]]], json_decode($page->getRequestOptions()['body'], true, flags: JSON_THROW_ON_ERROR));
    }
}
