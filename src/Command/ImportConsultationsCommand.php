<?php

declare(strict_types=1);

namespace App\Command;

use App\Enum\Platau\EtatConsultation;
use App\Platau\ConsultationImporter;
use App\Platau\HttpConsultationReader;
use App\Platau\ReceptionReader;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'platau:import', description: 'Importe les consultations versées. '.self::DEPRECATION, aliases: ['import'])]
final readonly class ImportConsultationsCommand extends AbstractPlatauImportCommand
{
    public function __construct(
        HttpConsultationReader $reader,
        private ReceptionReader $reception,
        private ConsultationImporter $importer,
    ) {
        parent::__construct($reader);
    }

    public function __invoke(OutputInterface $output): int
    {
        $this->warnDeprecated($output);
        $this->importer->requireCreator();

        return $this->importByState(EtatConsultation::VERSEE->value, $output);
    }

    protected function process(array $dossier, array $consultation, OutputInterface $output): void
    {
        $id = $consultation['idConsultation'];
        $localId = $this->importer->recevoir(
            $this->reception->denormalize($dossier, $consultation),
            fromNotification: false,
        );
        if (null === $localId) {
            $output->writeln(sprintf('Consultation %s déjà existante dans Prevarisc.', $id), OutputInterface::OUTPUT_RAW);

            return;
        }

        $output->writeln(sprintf('Consultation %s récupérée et stockée dans Prevarisc !', $id), OutputInterface::OUTPUT_RAW);
    }
}
