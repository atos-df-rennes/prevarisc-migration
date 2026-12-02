<?php

declare(strict_types=1);

namespace App\Command;

use App\Platau\EnrolementApi;
use App\Platau\PlatauException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'platau:enroler-acteur', description: "Crée un service consultable sur Plat'AU.", aliases: ['enroler-acteur'])]
final readonly class EnrolerActeurCommand
{
    public function __construct(private EnrolementApi $api)
    {
    }

    public function __invoke(
        OutputInterface $output,
        #[Option(description: 'Libellé du service consultable')] string $designation = '',
        #[Option(description: 'Courriel de contact')] string $mail = '',
        #[Option(description: 'Numéro SIREN')] string $siren = '',
    ): int {
        if (1 !== preg_match('/\A[A-Za-z0-9-]+\z/', $designation)) {
            $output->writeln('--designation doit contenir uniquement des lettres ASCII, des chiffres ou des tirets.');

            return Command::INVALID;
        }
        if ('' === trim($mail) || '' === trim($siren)) {
            $output->writeln('Les options --mail et --siren sont obligatoires.');

            return Command::INVALID;
        }

        try {
            $id = $this->api->enroler($designation, $mail, $siren);
        } catch (PlatauException $platauException) {
            $output->writeln($platauException->getMessage(), OutputInterface::OUTPUT_RAW);

            return Command::FAILURE;
        }
        $output->writeln("Acteur enrôlé ! Son identifiant Plat'AU est : ".$id, OutputInterface::OUTPUT_RAW);

        return Command::SUCCESS;
    }
}
