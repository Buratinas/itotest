<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\Registration;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Registration>
 */
final class RegistrationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Registration::class);
    }

    public function countForEvent(Event $event): int
    {
        return (int) $this->createQueryBuilder('registration')
            ->select('COUNT(registration.id)')
            ->andWhere('registration.event = :event')
            ->setParameter('event', $event)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @param list<Event> $events
     *
     * @return array<int, int> Map of event id to registration count.
     */
    public function countMapForEvents(array $events): array
    {
        $eventIds = array_values(array_filter(
            array_map(static fn (Event $event): ?int => $event->getId(), $events),
            static fn (?int $id): bool => null !== $id,
        ));

        if ([] === $eventIds) {
            return [];
        }

        /** @var list<array{eventId: int|string, registrationCount: int|string}> $rows */
        $rows = $this->createQueryBuilder('registration')
            ->select('IDENTITY(registration.event) AS eventId', 'COUNT(registration.id) AS registrationCount')
            ->andWhere('registration.event IN (:eventIds)')
            ->setParameter('eventIds', $eventIds)
            ->groupBy('registration.event')
            ->getQuery()
            ->getArrayResult();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['eventId']] = (int) $row['registrationCount'];
        }

        return $counts;
    }
}
