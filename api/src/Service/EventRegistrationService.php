<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Event;
use App\Entity\Registration;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final readonly class EventRegistrationService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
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

        $this->entityManager->persist($registration);
        $this->entityManager->flush();

        return $violations;
    }
}
