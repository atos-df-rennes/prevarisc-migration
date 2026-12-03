<?php

declare(strict_types=1);

namespace App\Command;

use App\Enum\Platau\EtatConsultation;
use App\Platau\HttpConsultationReader;
use App\Platau\PieceReception;
use App\Platau\PieceStorage;
use App\Platau\ReceptionException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'platau:import-pieces', description: 'Importe les pièces des consultations déjà présentes. '.self::DEPRECATION, aliases: ['import-pieces'])]
final readonly class ImportPiecesCommand extends AbstractPlatauImportCommand
{
    public function __construct(HttpConsultationReader $reader, private PieceStorage $storage, private PieceReception $pieces)
    {
        parent::__construct($reader);
    }

    public function __invoke(
        OutputInterface $output,
        #[Option(description: 'Recherche les consultations versées au lieu des consultations prises en compte.')]
        bool $forceNonPec = false,
    ): int {
        $this->warnDeprecated($output);

        return $this->importByState($forceNonPec ? EtatConsultation::VERSEE->value : EtatConsultation::PRISE_EN_COMPTE->value, $output);
    }

    protected function process(array $dossier, array $consultation, OutputInterface $output): void
    {
        $id = $consultation['idConsultation'];
        $localId = $this->storage->dossierId($id);
        if (null === $localId) {
            $output->writeln(sprintf("La consultation %s n'existe pas dans Prevarisc.", $id), OutputInterface::OUTPUT_RAW);

            return;
        }

        $remoteId = $dossier['idDossier'] ?? null;
        if (!is_string($remoteId) || '' === trim($remoteId) || in_array($remoteId, ['.', '..'], true)) {
            throw new ReceptionException('Identifiant de dossier manquant ou incorrect.');
        }

        $failures = 0;
        foreach ($this->pieces->initial($remoteId, $localId, fromNotification: false) as $diagnostic) {
            ++$failures;
            $output->writeln(sprintf('Consultation %s : %s', $id, $diagnostic), OutputInterface::OUTPUT_RAW);
        }
        $message = 0 === $failures
            ? sprintf('Consultation %s traitée.', $id)
            : sprintf('Consultation %s traitée avec %d pièce(s) en échec.', $id, $failures);
        $output->writeln($message, OutputInterface::OUTPUT_RAW);
    }
}
