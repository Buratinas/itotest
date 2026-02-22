<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Event;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class EventFixtures extends Fixture
{
    public const SYMFONY_MEETUP_REFERENCE = 'event.symfony_meetup';
    public const API_WORKSHOP_REFERENCE = 'event.api_workshop';
    public const COMMUNITY_HACKDAY_REFERENCE = 'event.community_hackday';

    public function load(ObjectManager $manager): void
    {
        $nextYear = (int) (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y') + 1;

        $events = [
            [
                'reference' => self::SYMFONY_MEETUP_REFERENCE,
                'name' => 'Symfony Meetup',
                'date' => sprintf('%d-09-15T18:30:00+00:00', $nextYear),
                'location' => 'Paris',
                'capacity' => 120,
            ],
            [
                'reference' => self::API_WORKSHOP_REFERENCE,
                'name' => 'API Platform Workshop',
                'date' => sprintf('%d-09-20T09:00:00+00:00', $nextYear),
                'location' => 'Berlin',
                'capacity' => 45,
            ],
            [
                'reference' => self::COMMUNITY_HACKDAY_REFERENCE,
                'name' => 'Community Hackday',
                'date' => sprintf('%d-10-01T00:00:00+00:00', $nextYear),
                'location' => 'Remote',
                'capacity' => 300,
            ],
        ];

        foreach ($events as $eventData) {
            $event = (new Event())
                ->setName($eventData['name'])
                ->setDate(new \DateTimeImmutable($eventData['date']))
                ->setLocation($eventData['location'])
                ->setCapacity($eventData['capacity']);

            $manager->persist($event);
            $this->addReference($eventData['reference'], $event);
        }

        $manager->flush();
    }
}
