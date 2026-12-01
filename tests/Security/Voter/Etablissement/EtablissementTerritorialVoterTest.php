<?php

declare(strict_types=1);

namespace App\Tests\Security\Voter\Etablissement;

use App\Constant\GenreEtablissement;
use App\Entity\Commune;
use App\Entity\Etablissement;
use App\Entity\EtablissementAdresse;
use App\Entity\EtablissementInformations;
use App\Entity\Genre;
use App\Entity\Groupe;
use App\Entity\Groupement;
use App\Entity\Privileges;
use App\Entity\Resources;
use App\Entity\Utilisateur;
use App\Repository\PrivilegesRepository;
use App\Repository\ResourcesRepository;
use App\Security\Voter\Etablissement\EtablissementCampingVoter;
use App\Security\Voter\Etablissement\EtablissementIopVoter;
use App\Security\Voter\Etablissement\EtablissementManifestationTemporaireVoter;
use App\Security\Voter\Etablissement\EtablissementVoter;
use App\Security\Voter\Etablissement\EtablissementZoneVoter;
use App\Service\Voter\VoterUtils;
use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class EtablissementTerritorialVoterTest extends TestCase
{
    /**
     * @param list<string> $filtres
     */
    #[DataProvider('territorialScenarios')]
    public function testRespecteLesFiltresEtLesPrivileges(
        int $genreId,
        string $prefixe,
        string $methode,
        string $attribut,
        array $filtres,
        bool $dansGroupement,
        bool $dansCommune,
        bool $avecAdresse,
        bool $avecPrivilege,
        bool $attendu,
    ): void {
        $commune = new Commune();
        $autreCommune = new Commune();
        $groupement = new Groupement()->addCommune($commune);
        $privilege = new Privileges();
        $groupe = $this->createConfiguredStub(Groupe::class, [
            'getPrivileges' => new ArrayCollection($avecPrivilege ? [$privilege] : []),
        ]);
        $user = new Utilisateur()->setGroupe($groupe);
        if ($dansGroupement) {
            $user->addGroupement($groupement);
        }
        if ($dansCommune) {
            $user->setCommune($autreCommune);
        }

        $genre = $this->createConfiguredStub(Genre::class, ['getId' => $genreId]);
        $informations = $this->createConfiguredStub(EtablissementInformations::class, ['getGenre' => $genre]);
        $adresses = $avecAdresse
            ? [new EtablissementAdresse()->setCommune($commune), new EtablissementAdresse()->setCommune($autreCommune)]
            : [new EtablissementAdresse()];
        $etablissement = $this->createConfiguredStub(Etablissement::class, [
            'getLatestInformations' => $informations,
            'getAdresses' => new ArrayCollection($adresses),
        ]);
        $resources = array_map(fn (string $filtre): Resources => new Resources()->setName($prefixe.$filtre), $filtres);
        $resourcesRepository = $this->createStub(ResourcesRepository::class);
        $resourcesRepository->method($methode)->willReturn($resources);
        $privilegesRepository = $this->createStub(PrivilegesRepository::class);
        $privilegesRepository->method('findOneBy')->willReturnCallback(function (array $criteria) use ($attribut, $privilege): Privileges {
            $this->assertSame($attribut, $criteria['name']);

            return $privilege;
        });
        $utils = new VoterUtils();
        $logger = new NullLogger();
        $voter = match ($genreId) {
            GenreEtablissement::CAMPING => new EtablissementCampingVoter($resourcesRepository, $privilegesRepository, $logger, $utils),
            GenreEtablissement::MANIFESTATION_TEMPORAIRE => new EtablissementManifestationTemporaireVoter($resourcesRepository, $privilegesRepository, $logger, $utils),
            GenreEtablissement::IOP => new EtablissementIopVoter($resourcesRepository, $privilegesRepository, $logger, $utils),
            GenreEtablissement::ZONE => new EtablissementZoneVoter($resourcesRepository, $privilegesRepository, $utils),
        };
        $token = $this->createConfiguredStub(TokenInterface::class, ['getUser' => $user]);

        $this->assertSame($attendu ? VoterInterface::ACCESS_GRANTED : VoterInterface::ACCESS_DENIED, $voter->vote($token, $etablissement, [$attribut]));
    }

    public static function territorialScenarios(): iterable
    {
        $genres = [
            'camping' => [GenreEtablissement::CAMPING, 'etablissement_camp_', 'findRessourcesSpecialiseesEtablissementCamping'],
            'manifestation' => [GenreEtablissement::MANIFESTATION_TEMPORAIRE, 'etablissement_temp_', 'findRessourcesSpecialiseesEtablissementManifestationTemporaire'],
            'iop' => [GenreEtablissement::IOP, 'etablissement_iop_', 'findRessourcesSpecialiseesEtablissementIop'],
            'zone' => [GenreEtablissement::ZONE, 'etablissement_zone_0_', 'findRessourcesSpecialiseesEtablissementZone'],
        ];
        $scenarios = [
            'sans filtre ni rattachement' => [['0_0'], false, false, false, true, true],
            'groupement correspondant' => [['1_0'], true, false, true, true, true],
            'commune correspondante' => [['0_1'], false, true, true, true, true],
            'deux filtres sur adresses distinctes' => [['1_1'], true, true, true, true, true],
            'groupement absent' => [['1_0'], false, true, true, true, false],
            'commune absente' => [['0_1'], true, false, true, true, false],
            'deux filtres dont commune absente' => [['1_1'], true, false, true, true, false],
            'deux filtres dont groupement absent' => [['1_1'], false, true, true, true, false],
            'adresse sans commune' => [['1_1'], true, true, false, true, false],
            'commune utilisateur et adresse nulles' => [['0_1'], false, false, false, true, false],
            'privilege non attribue' => [['1_1'], true, true, true, false, false],
            'seconde ressource suffisante' => [['1_1', '0_1'], false, true, true, true, true],
        ];
        foreach ($genres as $genre => $configuration) {
            foreach ([EtablissementVoter::LECTURE, EtablissementVoter::MODIFICATION] as $attribut) {
                foreach ($scenarios as $scenario => $valeurs) {
                    yield $genre.' '.$attribut.' '.$scenario => [...$configuration, $attribut, ...$valeurs];
                }
            }
        }
    }
}
