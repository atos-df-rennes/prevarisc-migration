<?php

declare(strict_types=1);

namespace App\Tests\Command;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
#[Group('database')]
#[WithEnvironmentVariable('PISTE_CLIENT_ID', 'client-recette')]
#[WithEnvironmentVariable('PISTE_CLIENT_SECRET', 'secret-fictif')]
#[WithEnvironmentVariable('PISTE_ACCESS_TOKEN_URL', 'https://oauth.example.test/token')]
#[WithEnvironmentVariable('PLATAU_URL', 'https://api.example.test/dau/')]
#[WithEnvironmentVariable('PLATAU_ID_ACTEUR_APPELANT', 'ACTEUR-TEST')]
#[WithEnvironmentVariable('PREVARISC_REAL_DATA_PATH', '')]
final class PlatauRenvoiErreursTest extends PlatauEchangeTestCase
{
    public function testSansRepriseEligibleAucunAppelReseau(): void
    {
        $this->dossier(null, 'in_error');
        $this->db->update('platauconsultation', ['STATUT_AVIS' => 'to_export'], ['ID_PLATAU' => self::ID]);
        $this->dossier(0, 'awaiting', 'AUTRE');

        $this->assertSame(Command::SUCCESS, $this->console->run(['command' => 'renvoi-erreurs']));
        $this->assertStringContainsString('0 prise(s) en compte métier à renvoyer.', $this->console->getDisplay());
        $this->assertStringContainsString('0 avis à renvoyer.', $this->console->getDisplay());
        $this->assertCount(0, $this->calls->getTracedRequests());
    }

    public function testLesDeuxListesSontCibleesMalgreUnEchecEtLeChangementDeStatutAvis(): void
    {
        $this->dossier(1, 'in_error', 'AAA-000');
        $dossier = $this->dossier(0, 'to_export');
        $this->db->update('dossier', ['AVIS_DOSSIER_COMMISSION' => 1], ['ID_DOSSIER' => $dossier]);
        $this->db->update('platauconsultation', ['STATUT_AVIS' => 'in_error'], ['ID_PLATAU' => self::ID]);

        $refus = new JsonMockResponse([], ['http_code' => 403]);
        $pec = new JsonMockResponse([['consultations' => [['pecMetier' => ['documents' => []]]]]]);
        $avis = new JsonMockResponse([['avis' => [['idAvis' => 'AVIS-1']]]]);
        $this->http->setResponseFactory([
            $this->token(), $refus,
            $this->consultation(1), $this->consultation(1), $pec,
            $this->consultation(3), $this->consultation(3), $avis,
        ]);

        $this->assertSame(Command::SUCCESS, $this->console->run(['command' => 'platau:renvoi-erreurs']));
        $display = $this->console->getDisplay();
        $this->assertStringContainsString('2 prise(s) en compte métier à renvoyer.', $display);
        $this->assertStringContainsString('1 avis à renvoyer.', $display);
        $this->assertStringContainsString('403', $display);
        $this->assertSame(['criteresSurConsultations' => ['idConsultation' => 'AAA-000']], json_decode($refus->getRequestOptions()['body'], true, flags: JSON_THROW_ON_ERROR));
        $this->assertSame('https://api.example.test/dau/pecMetier/consultations', $pec->getRequestUrl());
        $this->assertSame('https://api.example.test/dau/avis', $avis->getRequestUrl());
        $this->assertSame(['STATUT_PEC' => 'taken_into_account', 'STATUT_AVIS' => 'treated'], $this->db->fetchAssociative('SELECT STATUT_PEC, STATUT_AVIS FROM platauconsultation WHERE ID_PLATAU = ?', [self::ID]), $display);
    }

    private function consultation(int $etat): JsonMockResponse
    {
        return new JsonMockResponse(['nombrePages' => 1, 'resultats' => [['dossier' => [
            'idDossier' => 'DOS', 'noVersion' => 1,
            'consultations' => [['idConsultation' => self::ID, 'noVersion' => 1, 'nomEtatConsultation' => ['idNom' => $etat],
                'delaiDeReponse' => 1, 'nomTypeDelai' => ['libNom' => 'Mois']]],
        ]]]]);
    }
}
