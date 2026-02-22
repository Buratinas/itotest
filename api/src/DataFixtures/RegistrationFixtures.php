<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Event;
use App\Entity\Registration;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

final class RegistrationFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $registrations = [
            [
                'eventReference' => EventFixtures::SYMFONY_MEETUP_REFERENCE,
                'name' => 'Alice Martin',
                'email' => 'alice.martin@example.com',
            ],
            [
                'eventReference' => EventFixtures::SYMFONY_MEETUP_REFERENCE,
                'name' => 'Bob Nguyen',
                'email' => 'bob.nguyen@example.com',
            ],
            [
                'eventReference' => EventFixtures::API_WORKSHOP_REFERENCE,
                'name' => 'Carla Rossi',
                'email' => 'carla.rossi@example.com',
            ],
        ];

        foreach ($registrations as $registrationData) {
            $registration = (new Registration())
                ->setEvent($this->getReference($registrationData['eventReference'], Event::class))
                ->setName($registrationData['name'])
                ->setEmail($registrationData['email']);

            $manager->persist($registration);
        }

        $manager->flush();
    }

    /** @return list<class-string<Fixture>> */
    public function getDependencies(): array
    {
        return [
            EventFixtures::class,
        ];
    }
}
