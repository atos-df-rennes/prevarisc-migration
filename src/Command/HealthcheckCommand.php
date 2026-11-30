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
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'platau:healthcheck', description: 'Vérifie la configuration de la passerelle Plat’AU.', aliases: ['healthcheck'])]
final readonly class HealthcheckCommand
{
    public function __construct(
        private HealthcheckApi $api,
        private Connection $db,
        private SyncplicityUpload $syncplicity,
        #[Autowire(env: 'PISTE_CLIENT_ID')] private string $clientId,
        #[Autowire(env: 'PLATAU_ID_ACTEUR_APPELANT')] private string $actorId,
    ) {
    }

    public function __invoke(OutputInterface $output): int
    {
        $output->writeln([
            'Prevarisc - '.InstalledVersions::getRootPackage()['pretty_version'],
            "Version de Plat'AU : 13",
            'Identifiant du client : '.$this->clientId,
            "ID Acteur Plat'AU : ".$this->actorId,
            'Syncplicity : '.($this->syncplicity->configured() ? 'Activé' : 'Non activé'),
        ], OutputInterface::OUTPUT_RAW);

        try {
            $this->api->verifier();
        } catch (PlatauException $platauException) {
            $output->writeln($platauException->getMessage(), OutputInterface::OUTPUT_RAW);

            return Command::FAILURE;
        }

        $output->writeln("Plat'AU : OK");
        try {
            $this->db->fetchOne('SELECT 1');
        } catch (Exception) {
            $output->writeln('Base de données Prevarisc déconnectée.');

            return Command::FAILURE;
        }

        $output->writeln('DB Prevarisc : OK');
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
            $output->writeln('Base de données Prevarisc incompatible. Avez-vous pensé à la mise à jour ?');

            return Command::FAILURE;
        }

        $output->writeln(['Validation DB Prevarisc : OK', "RAS. Tout est disponible et prêt à l'emploi !"]);

        return Command::SUCCESS;
    }
}
