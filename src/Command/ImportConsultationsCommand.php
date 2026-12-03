<?php

declare(strict_types=1);

namespace App\Command;

use App\Enum\Platau\EtatConsultation;
use App\Platau\ConsultationImporter;
use App\Platau\HttpConsultationReader;
use App\Platau\HttpNotificationReader;
use App\Platau\ReceptionReader;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'platau:import', description: 'Importe les consultations versées. '.self::DEPRECATION, aliases: ['import'])]
final readonly class ImportConsultationsCommand extends AbstractPlatauImportCommand
{
    public function __construct(
        HttpConsultationReader $reader,
        private ReceptionReader $reception,
        private HttpNotificationReader $actors,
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
        if ($this->importer->exists($id)) {
            $output->writeln(sprintf('Consultation %s déjà existante dans Prevarisc.', $id), OutputInterface::OUTPUT_RAW);

            return;
        }

        $data = $this->reception->denormalize($dossier, $consultation);
        $instructeur = $this->actors->actorDesignation($data->idServiceInstructeur);
        $consultant = $this->actors->actorDesignation($data->consultation->idServiceConsultant);
        $this->importer->import($data, $consultant, $instructeur, fromNotification: false);
        $this->importer->markAwaiting($id);

        $output->writeln(sprintf('Consultation %s récupérée et stockée dans Prevarisc !', $id), OutputInterface::OUTPUT_RAW);
    }
}
