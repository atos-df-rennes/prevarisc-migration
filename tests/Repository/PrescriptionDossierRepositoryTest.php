<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Constant\TypePrescription;
use App\Entity\Dossier;
use App\Repository\PrescriptionDossierRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[Group('functional')]
final class PrescriptionDossierRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private PrescriptionDossierRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->repository = self::getContainer()->get(PrescriptionDossierRepository::class);
    }

    public function testFindByDossiersAndTypesRegroupeEtTrieLesPrescriptions(): void
    {
        /** @var Dossier[] $dossiers */
        $dossiers = $this->entityManager->createQueryBuilder()
            ->select('DISTINCT d')
            ->from(Dossier::class, 'd')
            ->innerJoin('d.prescriptions', 'pd')
            ->setMaxResults(2)
            ->getQuery()
            ->getResult()
        ;

        if (count($dossiers) < 2) {
            $this->markTestSkipped('Deux dossiers avec prescriptions sont nécessaires.');
        }

        $prescriptionsByDossier = $this->repository->findByDossiersAndTypes($dossiers, TypePrescription::ALL);

        foreach ($dossiers as $dossier) {
            $dossierId = $dossier->getId();
            $this->assertNotNull($dossierId);
            $this->assertArrayHasKey($dossierId, $prescriptionsByDossier);
            $prescriptionsByType = $prescriptionsByDossier[$dossierId];

            foreach (TypePrescription::ALL as $type) {
                $this->assertArrayHasKey($type, $prescriptionsByType);
                $numeros = [];

                foreach ($prescriptionsByType[$type] as $prescription) {
                    $this->assertSame($dossierId, $prescription->getDossier()?->getId());
                    $this->assertSame($type, $prescription->getType());

                    $numero = $prescription->getNumero();
                    $this->assertNotNull($numero);
                    $numeros[] = $numero;
                }

                $numerosTries = $numeros;
                sort($numerosTries, SORT_NUMERIC);
                $this->assertSame($numerosTries, $numeros);
            }
        }
    }
}
