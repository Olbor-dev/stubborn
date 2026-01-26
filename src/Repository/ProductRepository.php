<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    public function countFeaturedExcept(?int $excludeId): int
    {
        $qb = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.featured = true');

        if ($excludeId) {
            $qb->andWhere('p.id != :id')->setParameter('id', $excludeId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function findFeatured(int $limit = 3): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.featured = :featured')
            ->setParameter('featured', true)
            //->orderBy('p.updatedAt', 'DESC') // ou createdAt, ou un champ "position"
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findAllOrderedForAdmin(): array
        {
            return $this->createQueryBuilder('p')
                ->orderBy('p.featured', 'DESC') // les "mis en avant" d'abord
                ->addOrderBy('p.name', 'ASC')   // puis tri A->Z sur le nom
                ->getQuery()
                ->getResult();
        }

    public function findByPriceRange(? float $minPrice, ?float $maxPrice): array
    {
        $qb = $this->createQueryBuilder('p');

        if ($minPrice !== null) {
            $qb->andWhere('p.price >= :minPrice')
               ->setParameter('minPrice', $minPrice);
        }

        if ($maxPrice !== null) {
            $qb->andWhere('p.price <= :maxPrice')
               ->setParameter('maxPrice', $maxPrice);
        }

        return $qb->getQuery()->getResult();
    }    

}

