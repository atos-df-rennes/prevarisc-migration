<?php

declare(strict_types=1);

namespace App\Command;

use App\Platau\HealthcheckApi;
use App\Platau\PlatauException;
use App\Platau\SyncplicityUpload;
use Composer\InstalledVersions;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'platau:healthcheck', description: 'Vérifie la configuration de la passerelle Plat’AU.', aliases: ['healthcheck'])]
final readonly class HealthcheckCommand
{
    public function __construct(
        private HealthcheckApi $api,
        private Connection $db,
        private SyncplicityUpload $syncplicity,
        #[Autowire(param: 'kernel.environment')] private string $environment,
        #[Autowire(env: 'PISTE_CLIENT_ID')] private string $clientId,
        #[Autowire(env: 'PLATAU_ID_ACTEUR_APPELANT')] private string $actorId,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->title("Diagnostic de la passerelle Plat'AU");
        $io->definitionList(
            ['Prevarisc' => InstalledVersions::getRootPackage()['pretty_version']],
            ['Environnement Symfony' => OutputFormatter::escape($this->environment)],
            ["API Plat'AU" => 'v13'],
            ['Client PISTE' => OutputFormatter::escape($this->clientId)],
            ["Acteur Plat'AU" => OutputFormatter::escape($this->actorId)],
            ['Syncplicity' => $this->syncplicity->configured() ? 'Configuré' : 'Non configuré'],
        );

        $io->section('Contrôles de disponibilité');
        try {
            $this->api->verifier();
        } catch (PlatauException $platauException) {
            $io->error('[1/3] '.OutputFormatter::escape($platauException->getMessage()));

            return Command::FAILURE;
        }

        $io->writeln("[1/3] Plat'AU : <info>OK</info>");
        try {
            $this->db->fetchOne('SELECT 1');
        } catch (Exception) {
            $io->error('[2/3] Base de données Prevarisc déconnectée.');

            return Command::FAILURE;
        }

        $io->writeln('[2/3] Connexion à la base Prevarisc : <info>OK</info>');
        try {
            // Vérifier les colonnes historiques sans lire les données des dossiers.
            foreach ([
                'SELECT ID_PLATAU FROM dossier WHERE 1 = 0',
                'SELECT ID_PLATAU, MESSAGE_ERREUR, TYPE, SOUS_TYPE, NATURE, DATE_DEPOT, no_version FROM piecejointe WHERE 1 = 0',
                'SELECT STATUT_PEC, DATE_PEC, STATUT_AVIS, DATE_AVIS, DATE_REPONSE_ATTENDUE FROM platauconsultation WHERE 1 = 0',
                'SELECT 1 FROM piecejointestatut WHERE 1 = 0',
            ] as $query) {
                $this->db->executeQuery($query)->free();
            }
        } catch (Exception) {
            $io->error('[3/3] Base de données Prevarisc incompatible. Vérifiez que les migrations ont été appliquées.');

            return Command::FAILURE;
        }

        $io->writeln('[3/3] Schéma de la base Prevarisc : <info>OK</info>');
        $io->success('Les trois contrôles ont réussi.');

        return Command::SUCCESS;
    }
}
