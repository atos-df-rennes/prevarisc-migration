<?php

declare(strict_types=1);

namespace App\Command;

use App\Platau\HttpConsultationReader;
use App\Platau\PlatauException;
use App\Platau\ReceptionException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

abstract readonly class AbstractPlatauImportCommand
{
    protected const string DEPRECATION = 'Commande dépréciée : utilisez platau:lecture-notifications.';

    public function __construct(private HttpConsultationReader $reader)
    {
    }

    protected function warnDeprecated(OutputInterface $output): void
    {
        $output->writeln('<comment>'.self::DEPRECATION.'</comment>', OutputInterface::VERBOSITY_QUIET);
    }

    protected function importByState(int $state, OutputInterface $output): int
    {
        $rows = $this->reader->byState($state);
        if ([] === $rows) {
            $output->writeln('Aucune consultation trouvée.');
        }

        foreach ($rows as $row) {
            $dossier = is_array($row) ? ($row['dossier'] ?? null) : null;
            if (!is_array($dossier) || !is_array($dossier['consultations'] ?? null) || !array_is_list($dossier['consultations'])) {
                $output->writeln('Liste de consultations incorrecte.');

                continue;
            }

            foreach ($dossier['consultations'] as $consultation) {
                if (!is_array($consultation) || !is_string($consultation['idConsultation'] ?? null) || '' === trim($consultation['idConsultation'])) {
                    $output->writeln('Identifiant de consultation incorrect.');

                    continue;
                }

                try {
                    $this->process($dossier, $consultation, $output);
                } catch (\Throwable $exception) {
                    $reason = $exception instanceof PlatauException || $exception instanceof ReceptionException ? $exception->getMessage() : 'import impossible.';
                    $output->writeln(sprintf('Problème lors du traitement de la consultation %s : %s', $consultation['idConsultation'], $reason), OutputInterface::OUTPUT_RAW);
                }
            }
        }

        return Command::SUCCESS;
    }

    /**
     * @param array<array-key, mixed>            $dossier
     * @param array{idConsultation: string, ...} $consultation
     */
    abstract protected function process(array $dossier, array $consultation, OutputInterface $output): void;
}
