<?php

declare(strict_types=1);

namespace App\Platau\Dto;

final readonly class PecDossier
{
    /** @param array{prenomAuteur: ?string, nomAuteur: ?string, emailAuteur: ?string, telephoneAuteur: ?string} $author */
    public function __construct(
        public int $id,
        public ?bool $incomplete,
        public ?string $status,
        public ?string $date,
        public ?string $observations,
        public array $author,
    ) {
    }
}
