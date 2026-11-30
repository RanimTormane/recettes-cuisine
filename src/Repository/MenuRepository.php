<?php

namespace App\Repository;

use App\Entity\Menu;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Menu>
 */
class MenuRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Menu::class);
    }

    /**
     * Recherche par titre et filtre par type (les deux sont facultatifs)
     *
     * @return Menu[]
     */
    public function search(string $q = '', string $type = ''): array
    {
        $qb = $this->createQueryBuilder('m')->orderBy('m.id', 'DESC');

        if ($q !== '') {
            $qb->andWhere('m.titre LIKE :q')->setParameter('q', '%'.$q.'%');
        }
        if ($type !== '') {
            $qb->andWhere('m.type = :type')->setParameter('type', $type);
        }

        return $qb->getQuery()->getResult();
    }
}
