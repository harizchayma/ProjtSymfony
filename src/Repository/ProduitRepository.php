<?php

namespace App\Repository;

use App\Entity\Produit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ProduitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Produit::class);
    }

    /**
     * Recherche par catégorie, mot-clé, et optionnellement uniquement les produits en stock.
     */
    public function searchProducts(?string $category, ?string $search, bool $onlyInStock = false): array
    {
        $qb = $this->createQueryBuilder('p');

        // Filtrer par catégorie si fournie
        if ($category) {
            $qb->andWhere('p.categorie = :cat')
               ->setParameter('cat', $category);
        }

        // Filtrer par mot-clé (Nom ou Description)
        if ($search) {
            $qb->andWhere('LOWER(p.nom) LIKE LOWER(:val) OR LOWER(p.description) LIKE LOWER(:val)')
               ->setParameter('val', '%' . $search . '%');
        }

        // Filtrer si on veut seulement les produits disponibles
        if ($onlyInStock) {
            $qb->andWhere('p.stock > 0');
        }

        return $qb->orderBy('p.id', 'DESC')
                  ->getQuery()
                  ->getResult();
    }
}