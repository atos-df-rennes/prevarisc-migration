<?php

declare(strict_types=1);

namespace App\Tests\Security\Voter\Dossier;

use App\Entity\Dossier;
use App\Repository\ResourcesRepository;
use App\Security\Voter\DossierVoter;
use App\Service\Voter\EtablissementCollectionAccessChecker;
use App\Service\Voter\PrivilegeChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class VoteReturnsAccessAbstainWhenNoSpecializedResourcesExistTest extends TestCase
{
    public function testVoteReturnsAccessAbstainWhenNoSpecializedResourcesExist(): void
    {
        $resourcesRepository = $this->createStub(ResourcesRepository::class);
        $collectionAccessChecker = $this->createStub(EtablissementCollectionAccessChecker::class);
        $voter = new DossierVoter($resourcesRepository, new PrivilegeChecker(), $collectionAccessChecker);

        $dossier = $this->createStub(Dossier::class);
        $resourcesRepository->method('findRessourcesSpecialiseesSimplesDossier')->willReturn([]);
        $token = $this->createStub(TokenInterface::class);

        $result = $voter->vote($token, $dossier, [DossierVoter::LECTURE]);

        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $result);
    }

    public function testEmptyResourcesAreLoadedOnce(): void
    {
        $resourcesRepository = $this->createMock(ResourcesRepository::class);
        $resourcesRepository->expects($this->once())->method('findRessourcesSpecialiseesSimplesDossier')->willReturn([]);
        $voter = new DossierVoter($resourcesRepository, new PrivilegeChecker(), $this->createStub(EtablissementCollectionAccessChecker::class));
        $token = $this->createStub(TokenInterface::class);
        $dossier = $this->createStub(Dossier::class);

        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote($token, $dossier, [DossierVoter::LECTURE]));
        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote($token, $dossier, [DossierVoter::MODIFICATION]));
    }
}
