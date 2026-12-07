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
     * Recherche des menus par mot-clé dans le titre et/ou par catégorie.
     * Les deux filtres sont facultatifs : s'ils sont vides, on renvoie tous les menus.
     *
     * @return Menu[]
     */
    public function rechercher(?string $motCle, ?int $categoryId): array
    {
        // 'm' est un surnom (alias) pour l'entité Menu, comme "SELECT m FROM Menu m"
        $qb = $this->createQueryBuilder('m')
            ->orderBy('m.titre', 'ASC');

        // Filtre 1 : le titre CONTIENT le mot tapé
        if ($motCle) {
            $qb->andWhere('m.titre LIKE :mot')
               ->setParameter('mot', '%' . $motCle . '%');   // % = "n'importe quels caractères"
        }

        // Filtre 2 : le menu appartient à la catégorie choisie
        if ($categoryId) {
            $qb->andWhere('m.category = :cat')
               ->setParameter('cat', $categoryId);
        }

        // On transforme en vraie requête SQL, on l'exécute, et on récupère un tableau de Menu
        return $qb->getQuery()->getResult();
    }
}
