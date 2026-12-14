<?php

namespace App\Service\Voter;

use App\Entity\Privileges;
use App\Entity\Resources;
use Doctrine\Common\Collections\Collection;

final class PrivilegeChecker
{
    /** @param Collection<int, Privileges> $privileges */
    public function has(Collection $privileges, string $name, Resources $resource): bool
    {
        return $privileges->exists(static function (int $key, Privileges $privilege) use ($name, $resource): bool {
            $privilegeResource = $privilege->getResource();

            return $privilege->getName() === $name
                && $privilegeResource instanceof Resources
                && ($privilegeResource === $resource
                    || (null !== $resource->getId() && $privilegeResource->getId() === $resource->getId()));
        });
    }

    /** @param Collection<int, Privileges> $privileges */
    public function hasNamed(Collection $privileges, string $name): bool
    {
        return $privileges->exists(static fn (int $key, Privileges $privilege): bool => $privilege->getName() === $name);
    }
}
