<?php

namespace App\Repository;

use App\Entity\Comment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<Comment>
 */
class CommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Comment::class);
    }

    /**
     * @return Comment[]
     */
    public function findLatest(int $number = 10): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.datetime', SortDirection::Descending)
            ->setMaxResults($number)
            ->getQuery()
            ->getResult();
    }
}
