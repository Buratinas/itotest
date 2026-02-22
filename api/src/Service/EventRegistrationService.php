<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Event;
use App\Entity\Registration;
use App\Repository\RegistrationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final readonly class EventRegistrationService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
        private RegistrationRepository $registrationRepository,
    ) {
    }

    public function register(Event $event, string $name, string $email): ConstraintViolationListInterface
    {
        $registration = (new Registration())
            ->setEvent($event)
            ->setName($name)
            ->setEmail($email);

        $violations = $this->validator->validate($registration);
        if (0 !== count($violations)) {
            return $violations;
        }

        $registrationCount = $this->registrationRepository->countForEvent($event);
        if ($registrationCount >= $event->getCapacity()) {
            return new ConstraintViolationList([
                new ConstraintViolation(
                    'This event is already full.',
                    null,
                    [],
                    $registration,
                    'event',
                    $event,
                ),
            ]);
        }

        $this->entityManager->persist($registration);
        $this->entityManager->flush();

        return $violations;
    }
}
