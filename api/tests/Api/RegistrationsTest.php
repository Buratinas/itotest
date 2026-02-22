<?php

declare(strict_types=1);

namespace App\Tests\Api;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use ApiPlatform\Symfony\Bundle\Test\Client;
use PHPUnit\Framework\Attributes\Depends;

final class RegistrationsTest extends ApiTestCase
{
    protected static bool|null $alwaysBootKernel = true;

    public function testAdminCanCreateRegistration(): array
    {
        $client = static::createClient();
        $authorizationHeader = $this->authenticateAsAdmin($client);
        $eventId = $this->createEvent($client, $authorizationHeader);

        $payload = [
            'event' => sprintf('/api/events/%d', $eventId),
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ];

        $response = $client->request('POST', '/api/registrations', [
            'headers' => [
                'Authorization' => $authorizationHeader,
            ],
            'json' => $payload,
        ]);

        $this->assertResponseStatusCodeSame(201);

        $createdRegistration = $response->toArray();
        self::assertArrayHasKey('id', $createdRegistration);
        self::assertArrayHasKey('createdAt', $createdRegistration);
        self::assertSame($payload['name'], $createdRegistration['name']);
        self::assertSame($payload['email'], $createdRegistration['email']);
        self::assertSame($payload['event'], $createdRegistration['event']);
        self::assertIsInt($createdRegistration['id']);

        return [
            'authorizationHeader' => $authorizationHeader,
            'registrationId' => $createdRegistration['id'],
            'eventIri' => $payload['event'],
        ];
    }

    #[Depends('testAdminCanCreateRegistration')]
    public function testAdminCanReadRegistration(array $context): array
    {
        $client = static::createClient();

        $response = $client->request('GET', sprintf('/api/registrations/%d', $context['registrationId']), [
            'headers' => [
                'Authorization' => $context['authorizationHeader'],
            ],
        ]);

        $this->assertResponseIsSuccessful();

        $registration = $response->toArray();
        self::assertSame('Ada Lovelace', $registration['name']);
        self::assertSame('ada@example.com', $registration['email']);
        self::assertSame($context['eventIri'], $registration['event']);

        return $context;
    }

    #[Depends('testAdminCanReadRegistration')]
    public function testAdminCanUpdateRegistration(array $context): array
    {
        $client = static::createClient();

        $client->request('PATCH', sprintf('/api/registrations/%d', $context['registrationId']), [
            'headers' => [
                'Authorization' => $context['authorizationHeader'],
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => [
                'name' => 'Grace Hopper',
                'email' => 'grace@example.com',
            ],
        ]);

        $this->assertResponseIsSuccessful();

        $response = $client->request('GET', sprintf('/api/registrations/%d', $context['registrationId']), [
            'headers' => [
                'Authorization' => $context['authorizationHeader'],
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $registration = $response->toArray();
        self::assertSame('Grace Hopper', $registration['name']);
        self::assertSame('grace@example.com', $registration['email']);

        return $context;
    }

    #[Depends('testAdminCanUpdateRegistration')]
    public function testAdminCanDeleteRegistration(array $context): void
    {
        $client = static::createClient();

        $client->request('DELETE', sprintf('/api/registrations/%d', $context['registrationId']), [
            'headers' => [
                'Authorization' => $context['authorizationHeader'],
            ],
        ]);

        $this->assertResponseStatusCodeSame(204);

        $client->request('GET', sprintf('/api/registrations/%d', $context['registrationId']), [
            'headers' => [
                'Authorization' => $context['authorizationHeader'],
            ],
        ]);

        $this->assertResponseStatusCodeSame(404);
    }

    private function authenticateAsAdmin(Client $client): string
    {
        $loginResponse = $client->request('POST', '/api/login_check', [
            'json' => [
                'username' => 'admin',
                'password' => 'admin-change-me',
            ],
        ]);

        $tokenPayload = $loginResponse->toArray();
        self::assertArrayHasKey('token', $tokenPayload);
        self::assertIsString($tokenPayload['token']);

        return sprintf('Bearer %s', $tokenPayload['token']);
    }

    private function createEvent(Client $client, string $authorizationHeader): int
    {
        $response = $client->request('POST', '/api/events', [
            'headers' => [
                'Authorization' => $authorizationHeader,
            ],
            'json' => [
                'name' => 'Registration test event',
                'date' => '2031-06-10T18:00:00+00:00',
                'location' => 'Berlin',
                'capacity' => 150,
            ],
        ]);

        $this->assertResponseStatusCodeSame(201);

        $event = $response->toArray();
        self::assertArrayHasKey('id', $event);
        self::assertIsInt($event['id']);

        return $event['id'];
    }
}
