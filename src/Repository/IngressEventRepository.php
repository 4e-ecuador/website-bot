<?php

namespace App\Repository;

use App\Entity\IngressEvent;
use App\Helper\Paginator\PaginatorOptions;
use App\Helper\Paginator\PaginatorRepoTrait;
use DateTime;
use DateTimeInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<IngressEvent>
 */
class IngressEventRepository extends ServiceEntityRepository
{
    use PaginatorRepoTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, IngressEvent::class);
    }

    /**
     * @return IngressEvent[]
     */
    public function findFutureEvents(): array
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.date_start >= :val')
            ->setParameter('val', new DateTime()->format('Y-m-d)'))
            ->orderBy('i.id', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return IngressEvent[]
     */
    public function findFutureFS(): array
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.date_start >= :val')
            ->andWhere('i.type = :type')
            ->setParameter('val', new DateTime()->format('Y-m-d)'))
            ->setParameter('type', 'fs')
            ->orderBy('i.name', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return IngressEvent[]
     */
    public function findFutureMD(): array
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.date_start >= :val')
            ->andWhere('i.type = :type')
            ->setParameter('val', new DateTime()->format('Y-m-d)'))
            ->setParameter('type', 'md')
            ->orderBy('i.name', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return IngressEvent[]
     */
    public function findAllByDate(): array
    {
        return $this->createQueryBuilder('i')
            ->orderBy('i.date_start', SortDirection::Descending)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Paginator<IngressEvent>
     */
    public function getPaginatedList(PaginatorOptions $options): Paginator
    {
        $query = $this->createQueryBuilder('e');

        $query->orderBy('e.'.$options->getOrder(), $options->getOrderDir());

        /** @var Query<null, IngressEvent> $query */
        $query = $query->getQuery();

        return $this->paginate(
            $query,
            $options->getPage(),
            $options->getLimit()
        );
    }

    /**
     * @return IngressEvent[]
     */
    public function findBetween(
        DateTimeInterface $start,
        DateTimeInterface $end
    ): array {
        return $this
            ->createQueryBuilder('event')
            ->where(
                'event.date_start BETWEEN :start and :end OR event.date_end BETWEEN :start and :end'
            )
            ->setParameter('start', $start->format('Y-m-d H:i:s'))
            ->setParameter('end', $end->format('Y-m-d H:i:s'))
            ->getQuery()
            ->getResult();
    }
}
