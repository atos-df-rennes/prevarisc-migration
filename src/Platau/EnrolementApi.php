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
        $erreurs = is_array($service) ? ($service['erreurs'] ?? []) : [];
        if (!is_string($id) || '' === trim($id) || !empty($erreurs)) {
            $diagnostic = is_string($id) && '' !== trim($id)
                ? sprintf("Plat'AU a renvoyé l'acteur %s avec des erreurs.", $id)
                : "L'enrôlement n'a pas été confirmé par Plat'AU.";
            foreach (is_array($erreurs) ? $erreurs : [] as $erreur) {
                if (is_array($erreur) && is_string($erreur['attribut'] ?? null) && is_string($erreur['libErreur'] ?? null)) {
                    $diagnostic .= sprintf("\n%s : %s", $erreur['attribut'], $erreur['libErreur']);
                }
            }

            throw new PlatauException($diagnostic);
        }

        return $id;
    }
}
