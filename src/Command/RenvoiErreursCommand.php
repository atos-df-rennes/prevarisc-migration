<?php

declare(strict_types=1);

namespace App\Command;

use App\Platau\AvisDossiers;
use App\Platau\PecDossiers;
use App\Platau\PlatauConsole;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'platau:renvoi-erreurs', description: 'Relance les exports des PEC et avis à renvoyer ou en erreur.', aliases: ['renvoi-erreurs'])]
final readonly class RenvoiErreursCommand
{
    public function __construct(private PecDossiers $pecs, private AvisDossiers $avis)
    {
    }

    public function __invoke(Application $application, OutputInterface $output): int
    {
        PlatauConsole::write($output, 'Recherche des éléments à renvoyer.');
        $pecs = $this->pecs->retryIds();
        $avis = $this->avis->retryIds(transmissiblesUniquement: false);
        $output->writeln(sprintf('%d prise(s) en compte métier à renvoyer.', count($pecs)));
        $output->writeln(sprintf('%d avis à renvoyer.', count($avis)));

        foreach (['platau:export-pec' => $pecs, 'platau:export-avis' => $avis] as $command => $ids) {
            foreach ($ids as $id) {
                $output->writeln(sprintf('Renvoi pour la consultation %s (%s).', $id, $command), OutputInterface::OUTPUT_RAW);
                $input = new ArrayInput(['command' => $command, '--consultation-id' => $id]);
                $input->setInteractive(false);
                try {
                    $code = $application->doRun($input, $output);
                    if (Command::SUCCESS !== $code) {
                        $output->writeln(sprintf("Erreur lors du renvoi, code d'erreur : %d", $code));
                    }
                } catch (\Exception $exception) {
                    $output->writeln(sprintf('Erreur lors du renvoi : %s', $exception->getMessage()), OutputInterface::OUTPUT_RAW);
                }
            }
        }

        return Command::SUCCESS;
    }
}
