<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Event>
 */
final class EventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Event::class);
    }

    /** @return list<Event> */
    public function findOrderedByDatePage(int $page, int $perPage): array
    {
        $offset = ($page - 1) * $perPage;

        return $this->createQueryBuilder('event')
            ->orderBy('event.date', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($perPage + 1)
            ->getQuery()
            ->getResult();
    }

    public function countRegistrationsForEvent(Event $event): int
    {
        return (int) $this->createQueryBuilder('event')
            ->select('COUNT(registration.id)')
            ->leftJoin('event.registrations', 'registration')
            ->andWhere('event = :event')
            ->setParameter('event', $event)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
