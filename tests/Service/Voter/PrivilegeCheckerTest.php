<?php

declare(strict_types=1);

namespace App\Tests\Service\Voter;

use App\Entity\Privileges;
use App\Entity\Resources;
use App\Service\Voter\PrivilegeChecker;
use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\TestCase;

final class PrivilegeCheckerTest extends TestCase
{
    public function testMatchingNameAndResource(): void
    {
        $resource = $this->createConfiguredStub(Resources::class, ['getId' => 42]);
        $sameId = $this->createConfiguredStub(Resources::class, ['getId' => 42]);
        $otherId = $this->createConfiguredStub(Resources::class, ['getId' => 43]);
        $privileges = new ArrayCollection([new Privileges()->setName('view_ets')->setResource($resource)]);
        $checker = new PrivilegeChecker();

        $this->assertTrue($checker->has($privileges, 'view_ets', $resource));
        $this->assertTrue($checker->has($privileges, 'view_ets', $sameId));
        $this->assertFalse($checker->has($privileges, 'edit_ets', $resource));
        $this->assertFalse($checker->has($privileges, 'view_ets', $otherId));
        $this->assertTrue($checker->hasNamed($privileges, 'view_ets'));
        $this->assertFalse($checker->hasNamed($privileges, 'edit_ets'));
    }

    public function testDistinctResourcesWithoutIdsDoNotMatch(): void
    {
        $resource = new Resources();
        $privileges = new ArrayCollection([new Privileges()->setName('view_ets')->setResource($resource)]);
        $checker = new PrivilegeChecker();

        $this->assertTrue($checker->has($privileges, 'view_ets', $resource));
        $this->assertFalse($checker->has($privileges, 'view_ets', new Resources()));
        $this->assertFalse($checker->has(new ArrayCollection([new Privileges()->setName('view_ets')]), 'view_ets', $resource));
    }
}
