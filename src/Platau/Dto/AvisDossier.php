<?php

declare(strict_types=1);

namespace App\Platau\Dto;

final readonly class AvisDossier
{
    /** @param array{prenomAuteur: ?string, nomAuteur: ?string, emailAuteur: ?string, telephoneAuteur: ?string} $author */
    public function __construct(
        public int $id,
        public ?int $opinion,
        public ?string $status,
        public ?string $date,
        public array $author,
    ) {
    }
}
