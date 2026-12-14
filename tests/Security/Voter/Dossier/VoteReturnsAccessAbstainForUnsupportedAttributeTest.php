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

final class VoteReturnsAccessAbstainForUnsupportedAttributeTest extends TestCase
{
    public function testVoteReturnsAccessAbstainForUnsupportedAttribute(): void
    {
        $resourcesRepository = $this->createStub(ResourcesRepository::class);
        $collectionAccessChecker = $this->createStub(EtablissementCollectionAccessChecker::class);
        $voter = new DossierVoter($resourcesRepository, new PrivilegeChecker(), $collectionAccessChecker);

        $dossier = $this->createStub(Dossier::class);
        $token = $this->createStub(TokenInterface::class);

        $result = $voter->vote($token, $dossier, ['unsupported_attribute']);

        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $result);
    }
}
