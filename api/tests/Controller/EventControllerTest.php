<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Event;
use App\Entity\Registration;
use App\Repository\RegistrationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class EventControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        self::bootKernel();

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        self::ensureKernelShutdown();
    }

    public function testPublicUserCanViewEventsListAndDetail(): void
    {
        $client = static::createClient();
        $event = $this->createEvent('Public event', 2);

        $client->request('GET', '/events');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Upcoming events');
        self::assertSelectorTextContains('table', 'Public event');

        $client->request('GET', sprintf('/events/%d', $event->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Public event');
        self::assertSelectorTextContains('body', 'Register');
    }

    public function testInvalidRegistrationInputShowsValidationErrors(): void
    {
        $client = static::createClient();
        $event = $this->createEvent('Validation event', 5);

        $crawler = $client->request('GET', sprintf('/events/%d', $event->getId()));
        $form = $crawler->selectButton('Register')->form([
            'registration[name]' => '',
            'registration[email]' => 'not-an-email',
        ]);

        $client->submit($form);

        self::assertResponseStatusCodeSame(200);
        self::assertSelectorTextContains('body', 'Please fix the form errors and try again.');
        self::assertSelectorTextContains('body', 'This value should not be blank.');
        self::assertSelectorTextContains('body', 'This value is not a valid email address.');
    }

    public function testSuccessfulRegistrationPersistsRow(): void
    {
        $client = static::createClient();
        $event = $this->createEvent('Persisted registration event', 3);

        $crawler = $client->request('GET', sprintf('/events/%d', $event->getId()));
        $form = $crawler->selectButton('Register')->form([
            'registration[name]' => 'Ada Lovelace',
            'registration[email]' => 'ada@example.com',
        ]);

        $client->submit($form);
        self::assertResponseRedirects(sprintf('/events/%d', $event->getId()));

        $client->followRedirect();
        self::assertSelectorTextContains('body', 'Registration submitted successfully.');

        $registrationRepository = self::getContainer()->get(RegistrationRepository::class);
        self::assertSame(1, $registrationRepository->countForEvent($event));
    }

    public function testFullCapacityEventRejectsAdditionalRegistration(): void
    {
        $client = static::createClient();
        $event = $this->createEvent('Capacity event', 1);
        $this->createRegistration($event, 'Existing Person', 'existing@example.com');

        $crawler = $client->request('GET', sprintf('/events/%d', $event->getId()));
        self::assertSelectorTextContains('body', 'Capacity reached');

        $form = $crawler->filter('form')->form([
            'registration[name]' => 'Late Person',
            'registration[email]' => 'late@example.com',
        ]);

        $client->submit($form);

        self::assertResponseStatusCodeSame(200);
        self::assertSelectorTextContains('body', 'Sorry, this event is already full.');

        $registrationRepository = self::getContainer()->get(RegistrationRepository::class);
        self::assertSame(1, $registrationRepository->countForEvent($event));
    }

    private function createEvent(string $name, int $capacity): Event
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $event = (new Event())
            ->setName($name)
            ->setDate(new \DateTimeImmutable('+3 days'))
            ->setLocation('Paris')
            ->setCapacity($capacity);

        $entityManager->persist($event);
        $entityManager->flush();

        return $event;
    }

    private function createRegistration(Event $event, string $name, string $email): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $registration = (new Registration())
            ->setEvent($event)
            ->setName($name)
            ->setEmail($email);

        $entityManager->persist($registration);
        $entityManager->flush();
    }
}
