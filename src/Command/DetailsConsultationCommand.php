<?php

declare(strict_types=1);

namespace App\Command;

use App\Platau\ConsultationReader;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(
    name: 'platau:details-consultation',
    description: "Affiche les détails d'une consultation.",
    aliases: ['details-consultation'],
)]
final readonly class DetailsConsultationCommand extends AbstractPlatauDetailsCommand
{
    public function __construct(private ConsultationReader $reader)
    {
    }

    protected function details(string $id): array
    {
        return $this->reader->details($id);
    }
}
