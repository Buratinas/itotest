<?php

declare(strict_types=1);

namespace App\Tests\Api;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;

final class EventsTest extends ApiTestCase
{
    protected static bool|null $alwaysBootKernel = true;

    public function testEventsEndpointRequiresAuthentication(): void
    {
        static::createClient()->request('GET', '/api/events');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testAdminCanAuthenticateAndReceiveJwtToken(): void
    {
        static::createClient()->request('POST', '/api/login_check', [
            'json' => [
                'username' => 'admin',
                'password' => 'admin-change-me',
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $content = static::getClient()->getResponse()->getContent();
        self::assertNotFalse($content);
        $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

        self::assertArrayHasKey('token', $data);
        self::assertIsString($data['token']);
        self::assertNotSame('', $data['token']);
    }

    public function testJwtAllowsAccessToProtectedApiRoutes(): void
    {
        $client = static::createClient();

        $response = $client->request('POST', '/api/login_check', [
            'json' => [
                'username' => 'admin',
                'password' => 'admin-change-me',
            ],
        ]);

        $payload = $response->toArray();

        $client->request('GET', '/api/not-found', [
            'headers' => [
                'Authorization' => sprintf('Bearer %s', $payload['token']),
            ],
        ]);

        $this->assertResponseStatusCodeSame(404);
    }

    public function testDocsRouteRemainsPublic(): void
    {
        static::createClient()->request('GET', '/docs');

        $this->assertResponseIsSuccessful();
    }

    public function testAdminCanCreateReadUpdateAndDeleteEvent(): void
    {
        $client = static::createClient();

        $loginResponse = $client->request('POST', '/api/login_check', [
            'json' => [
                'username' => 'admin',
                'password' => 'admin-change-me',
            ],
        ]);

        $tokenPayload = $loginResponse->toArray();
        self::assertArrayHasKey('token', $tokenPayload);
        self::assertIsString($tokenPayload['token']);

        $authorizationHeader = sprintf('Bearer %s', $tokenPayload['token']);

        $createPayload = [
            'name' => 'Symfony Live Meetup',
            'date' => '2030-05-17T19:30:00+00:00',
            'location' => 'Paris',
            'capacity' => 250,
        ];

        $createResponse = $client->request('POST', '/api/events', [
            'headers' => [
                'Authorization' => $authorizationHeader,
            ],
            'json' => $createPayload,
        ]);

        $this->assertResponseStatusCodeSame(201);
        $createdEvent = $createResponse->toArray();

        self::assertArrayHasKey('id', $createdEvent);
        self::assertArrayHasKey('createdAt', $createdEvent);
        self::assertSame($createPayload['name'], $createdEvent['name']);
        self::assertSame($createPayload['date'], $createdEvent['date']);
        self::assertSame($createPayload['location'], $createdEvent['location']);
        self::assertSame($createPayload['capacity'], $createdEvent['capacity']);

        $eventId = $createdEvent['id'];
        self::assertIsInt($eventId);

        $readResponse = $client->request('GET', sprintf('/api/events/%d', $eventId), [
            'headers' => [
                'Authorization' => $authorizationHeader,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $eventAfterCreate = $readResponse->toArray();
        self::assertSame($createPayload['name'], $eventAfterCreate['name']);
        self::assertSame($createPayload['date'], $eventAfterCreate['date']);
        self::assertSame($createPayload['location'], $eventAfterCreate['location']);
        self::assertSame($createPayload['capacity'], $eventAfterCreate['capacity']);

        $updatePayload = [
            'name' => 'Symfony Global Summit',
            'capacity' => 320,
        ];

        $client->request('PATCH', sprintf('/api/events/%d', $eventId), [
            'headers' => [
                'Authorization' => $authorizationHeader,
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => $updatePayload,
        ]);

        $this->assertResponseIsSuccessful();

        $updatedReadResponse = $client->request('GET', sprintf('/api/events/%d', $eventId), [
            'headers' => [
                'Authorization' => $authorizationHeader,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $eventAfterUpdate = $updatedReadResponse->toArray();
        self::assertSame($updatePayload['name'], $eventAfterUpdate['name']);
        self::assertSame($updatePayload['capacity'], $eventAfterUpdate['capacity']);
        self::assertSame($createPayload['date'], $eventAfterUpdate['date']);
        self::assertSame($createPayload['location'], $eventAfterUpdate['location']);

        $client->request('DELETE', sprintf('/api/events/%d', $eventId), [
            'headers' => [
                'Authorization' => $authorizationHeader,
            ],
        ]);

        $this->assertResponseStatusCodeSame(204);

        $client->request('GET', sprintf('/api/events/%d', $eventId), [
            'headers' => [
                'Authorization' => $authorizationHeader,
            ],
        ]);

        $this->assertResponseStatusCodeSame(404);
    }
}
