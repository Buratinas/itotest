<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Event;
use App\Entity\Registration;
use App\Exception\EventCapacityReachedException;
use App\Repository\RegistrationRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final readonly class RegistrationService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private RegistrationRepository $registrationRepository,
    ) {
    }

    /**
     * Uses a transaction and pessimistic lock to prevent overselling seats when multiple
     * users submit registrations concurrently.
     */
    public function register(Event $event, string $name, string $email): void
    {
        $eventId = $event->getId();
        if (null === $eventId) {
            throw new \LogicException('Event must be persisted before registration.');
        }

        $this->entityManager->wrapInTransaction(function () use ($eventId, $name, $email): void {
            // Reload and lock the event row so capacity checks and insert happen atomically.
            $lockedEvent = $this->entityManager->find(Event::class, $eventId, LockMode::PESSIMISTIC_WRITE);

            if (null === $lockedEvent) {
                throw new \LogicException('Event not found while processing registration.');
            }

            $registrationCount = $this->registrationRepository->countForEvent($lockedEvent);

            if ($registrationCount >= $lockedEvent->getCapacity()) {
                throw new EventCapacityReachedException();
            }

            $registration = (new Registration())
                ->setEvent($lockedEvent)
                ->setName($name)
                ->setEmail($email);

            $this->entityManager->persist($registration);
            $this->entityManager->flush();
        });
    }
}
