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

    /**
     * @return list<array{event: Event, registrationCount: string}>
     */
    public function findUpcomingWithRegistrationCountPage(int $page, int $perPage): array
    {
        $offset = ($page - 1) * $perPage;

        /** @var list<array{0: Event, registrationCount: string}> $rows */
        $rows = $this->createQueryBuilder('event')
            ->select('event', 'COUNT(registration.id) AS registrationCount')
            ->leftJoin('event.registrations', 'registration')
            ->andWhere('event.date >= :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->groupBy('event.id')
            ->orderBy('event.date', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($perPage + 1)
            ->getQuery()
            ->getResult();

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'event' => $row[0],
                'registrationCount' => $row['registrationCount'],
            ];
        }

        return $result;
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
