<?php

declare(strict_types=1);

namespace App\Platau;

final readonly class EnrolementApi extends PlatauApiReader
{
    public function enroler(string $designation, string $mail, string $siren): string
    {
        $response = $this->postOnce('enrolement/acteurs', ['servicesConsultables' => [[
            'txLibelleServiceConsultable' => $designation,
            'mail' => $mail,
            'siren' => $siren,
            'txLogicielActeur' => 'Prevarisc',
            'txVersionLogiciel' => '3',
            'txVersionPLATAU' => '13',
        ]]], actorRequired: false);

        $services = $response['servicesConsultables'] ?? null;
        $service = is_array($services) && 1 === count($services) ? ($services[0] ?? null) : null;
        $id = is_array($service) ? ($service['idActeur'] ?? null) : null;
        if (!is_string($id) || '' === trim($id) || !empty($service['erreurs'])) {
            throw new PlatauException("L'enrôlement n'a pas été confirmé par Plat'AU.");
        }

        return $id;
    }
}
