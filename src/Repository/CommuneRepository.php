<?php

namespace App\Repository;

use App\Entity\Commune;
use App\Entity\UtilisateurInformations;
use App\Interfaces\HasContacts;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commune>
 *
 * @method Commune|null find($id, $lockMode = null, $lockVersion = null)
 * @method Commune|null findOneBy(array $criteria, array $orderBy = null)
 * @method Commune[]    findAll()
 * @method Commune[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CommuneRepository extends ServiceEntityRepository implements HasContacts
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commune::class);
    }

    /**
     * Retourne le nombre de communes ayant comme contact celui passé en paramètre.
     */
    public function findNumberByContacts(UtilisateurInformations $contact): int
    {
        $queryBuilder = $this->createQueryBuilder('c');
        $query = $queryBuilder
            ->select('COUNT(c.id)')
            ->join('c.utilisateurInformations', 'ui')
            ->where('ui.id = :id')
            ->setParameter('id', $contact->getId())
            ->getQuery()
        ;

        return $query->getSingleScalarResult();
    }

    /**
     * @return array<int, array{NUMINSEE_COMMUNE: string, LIBELLE_COMMUNE: string}>
     */
    public function findAllForSearch(): array
    {
        return $this->createQueryBuilder('c')
            ->select('c.id AS NUMINSEE_COMMUNE, c.libelle AS LIBELLE_COMMUNE')
            ->orderBy('c.libelle', 'ASC')
            ->getQuery()
            ->getArrayResult()
        ;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByCodePostal(string $codePostal, int $limit): array
    {
        return $this->getEntityManager()->getConnection()->createQueryBuilder()
            ->select('*')
            ->from('adressecommune')
            ->where('CODEPOSTAL_COMMUNE = :codePostal')
            ->setParameter('codePostal', $codePostal)
            ->setMaxResults($limit)
            ->executeQuery()
            ->fetchAllAssociative()
        ;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByLibelle(string $libelle, int $limit): array
    {
        return $this->getEntityManager()->getConnection()->createQueryBuilder()
            ->select('*')
            ->from('adressecommune')
            ->where('LIBELLE_COMMUNE LIKE :libelle')
            ->setParameter('libelle', '%'.$libelle.'%')
            ->orderBy('LENGTH(LIBELLE_COMMUNE)')
            ->setMaxResults($limit)
            ->executeQuery()
            ->fetchAllAssociative()
        ;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findRowByCodeInsee(string $codeInsee): ?array
    {
        $row = $this->getEntityManager()->getConnection()->executeQuery(
            'SELECT * FROM adressecommune WHERE NUMINSEE_COMMUNE = ?',
            [$codeInsee],
        )->fetchAssociative();

        return false === $row ? null : $row;
    }

    public function findFirstByLibelle(string $libelle): ?Commune
    {
        return $this->createQueryBuilder('c')
            ->addSelect('ui')
            ->leftJoin('c.utilisateurInformations', 'ui')
            ->where('c.libelle LIKE :libelle')
            ->setParameter('libelle', '%'.$libelle.'%')
            ->addSelect('LENGTH(c.libelle) AS HIDDEN longueur')
            ->orderBy('longueur', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
}
