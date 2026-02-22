<?php

declare(strict_types=1);

namespace App\Tests\Api;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;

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

    #[DataProvider('provideInvalidEventPayloads')]
    public function testAdminCannotCreateEventWithSingleInvalidField(array $payload, string $expectedPropertyPath): void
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

        $createResponse = $client->request('POST', '/api/events', [
            'headers' => [
                'Authorization' => sprintf('Bearer %s', $tokenPayload['token']),
            ],
            'json' => $payload,
        ]);

        $this->assertResponseStatusCodeSame(422);

        $responsePayload = $createResponse->toArray(false);
        self::assertArrayHasKey('violations', $responsePayload);
        self::assertIsArray($responsePayload['violations']);
        self::assertNotEmpty($responsePayload['violations']);

        $violatedPropertyPaths = array_column($responsePayload['violations'], 'propertyPath');
        self::assertContains($expectedPropertyPath, $violatedPropertyPaths);
    }

    public function testAdminCannotCreateEventWithMultipleInvalidFields(): void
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

        $invalidPayload = [
            'name' => '',
            'location' => '',
            'capacity' => 0,
        ];

        $createResponse = $client->request('POST', '/api/events', [
            'headers' => [
                'Authorization' => sprintf('Bearer %s', $tokenPayload['token']),
            ],
            'json' => $invalidPayload,
        ]);

        $this->assertResponseStatusCodeSame(422);

        $responsePayload = $createResponse->toArray(false);
        self::assertArrayHasKey('violations', $responsePayload);
        self::assertIsArray($responsePayload['violations']);
        self::assertNotEmpty($responsePayload['violations']);

        $violatedPropertyPaths = array_column($responsePayload['violations'], 'propertyPath');
        $expectedViolatedProperties = ['name', 'date', 'location', 'capacity'];

        foreach ($expectedViolatedProperties as $expectedViolatedProperty) {
            self::assertContains($expectedViolatedProperty, $violatedPropertyPaths);
        }

        self::assertGreaterThanOrEqual(
            count($expectedViolatedProperties),
            count($responsePayload['violations']),
        );
    }

    public static function provideInvalidEventPayloads(): iterable
    {
        $validPayload = [
            'name' => 'Symfony Live Meetup',
            'date' => '2030-05-17T19:30:00+00:00',
            'location' => 'Paris',
            'capacity' => 250,
        ];

        yield 'blank name' => [
            [
                ...$validPayload,
                'name' => '',
            ],
            'name',
        ];

        $missingDatePayload = $validPayload;
        unset($missingDatePayload['date']);
        yield 'missing date' => [
            $missingDatePayload,
            'date',
        ];

        yield 'blank location' => [
            [
                ...$validPayload,
                'location' => '',
            ],
            'location',
        ];

        yield 'non-positive capacity' => [
            [
                ...$validPayload,
                'capacity' => 0,
            ],
            'capacity',
        ];

        yield 'name too long' => [
            [
                ...$validPayload,
                'name' => str_repeat('n', 256),
            ],
            'name',
        ];

        yield 'location too long' => [
            [
                ...$validPayload,
                'location' => str_repeat('l', 256),
            ],
            'location',
        ];
    }

    public function testAdminCanCreateEvent(): array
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

        return [
            'authorizationHeader' => $authorizationHeader,
            'eventId' => $eventId,
            'createPayload' => $createPayload,
        ];
    }

    #[Depends('testAdminCanCreateEvent')]
    public function testAdminCanReadCreatedEvent(array $context): array
    {
        $client = static::createClient();

        $readResponse = $client->request('GET', sprintf('/api/events/%d', $context['eventId']), [
            'headers' => [
                'Authorization' => $context['authorizationHeader'],
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $eventAfterCreate = $readResponse->toArray();
        self::assertSame($context['createPayload']['name'], $eventAfterCreate['name']);
        self::assertSame($context['createPayload']['date'], $eventAfterCreate['date']);
        self::assertSame($context['createPayload']['location'], $eventAfterCreate['location']);
        self::assertSame($context['createPayload']['capacity'], $eventAfterCreate['capacity']);

        return $context;
    }

    #[Depends('testAdminCanReadCreatedEvent')]
    public function testAdminCanUpdateCreatedEvent(array $context): array
    {
        $client = static::createClient();

        $readResponse = $client->request('GET', sprintf('/api/events/%d', $context['eventId']), [
            'headers' => [
                'Authorization' => $context['authorizationHeader'],
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $eventAfterCreate = $readResponse->toArray();
        self::assertSame($context['createPayload']['name'], $eventAfterCreate['name']);
        self::assertSame($context['createPayload']['date'], $eventAfterCreate['date']);
        self::assertSame($context['createPayload']['location'], $eventAfterCreate['location']);
        self::assertSame($context['createPayload']['capacity'], $eventAfterCreate['capacity']);

        $updatePayload = [
            'name' => 'Symfony Global Summit',
            'capacity' => 320,
        ];

        $client->request('PATCH', sprintf('/api/events/%d', $context['eventId']), [
            'headers' => [
                'Authorization' => $context['authorizationHeader'],
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => $updatePayload,
        ]);

        $this->assertResponseIsSuccessful();

        $updatedReadResponse = $client->request('GET', sprintf('/api/events/%d', $context['eventId']), [
            'headers' => [
                'Authorization' => $context['authorizationHeader'],
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $eventAfterUpdate = $updatedReadResponse->toArray();
        self::assertSame($updatePayload['name'], $eventAfterUpdate['name']);
        self::assertSame($updatePayload['capacity'], $eventAfterUpdate['capacity']);
        self::assertSame($context['createPayload']['date'], $eventAfterUpdate['date']);
        self::assertSame($context['createPayload']['location'], $eventAfterUpdate['location']);

        return $context;
    }

    #[Depends('testAdminCanReadCreatedEvent')]
    public function testAdminCanDeleteUpdatedEvent(array $context): void
    {
        $client = static::createClient();

        $client->request('DELETE', sprintf('/api/events/%d', $context['eventId']), [
            'headers' => [
                'Authorization' => $context['authorizationHeader'],
            ],
        ]);

        $this->assertResponseStatusCodeSame(204);

        $client->request('GET', sprintf('/api/events/%d', $context['eventId']), [
            'headers' => [
                'Authorization' => $context['authorizationHeader'],
            ],
        ]);

        $this->assertResponseStatusCodeSame(404);
    }

    public function testEventsCollectionPaginationAcrossMultiplePages(): void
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

        $totalEventsToCreate = 12;

        for ($index = 0; $index < $totalEventsToCreate; ++$index) {
            $createResponse = $client->request('POST', '/api/events', [
                'headers' => [
                    'Authorization' => $authorizationHeader,
                ],
                'json' => [
                    'name' => sprintf('Paginated event %d', $index + 1),
                    'date' => sprintf('2031-01-%02dT12:00:00+00:00', ($index % 28) + 1),
                    'location' => sprintf('Location %d', $index + 1),
                    'capacity' => 100 + $index,
                ],
            ]);

            $this->assertResponseStatusCodeSame(201);
            $createdEvent = $createResponse->toArray();
            self::assertArrayHasKey('id', $createdEvent);
            self::assertIsInt($createdEvent['id']);
        }

        $pageOneResponse = $client->request('GET', '/api/events?page=1', [
            'headers' => [
                'Authorization' => $authorizationHeader,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $pageOnePayload = $pageOneResponse->toArray(false);
        self::assertArrayHasKey('hydra:member', $pageOnePayload);
        self::assertCount(10, $pageOnePayload['hydra:member']);
        self::assertArrayHasKey('hydra:view', $pageOnePayload);
        self::assertIsArray($pageOnePayload['hydra:view']);
        self::assertArrayHasKey('hydra:next', $pageOnePayload['hydra:view']);
        self::assertArrayHasKey('hydra:last', $pageOnePayload['hydra:view']);

        $pageTwoResponse = $client->request('GET', '/api/events?page=2', [
            'headers' => [
                'Authorization' => $authorizationHeader,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $pageTwoPayload = $pageTwoResponse->toArray(false);
        self::assertArrayHasKey('hydra:member', $pageTwoPayload);
        self::assertCount($totalEventsToCreate - 10, $pageTwoPayload['hydra:member']);
        self::assertArrayHasKey('hydra:view', $pageTwoPayload);
        self::assertIsArray($pageTwoPayload['hydra:view']);
        self::assertArrayHasKey('hydra:last', $pageTwoPayload['hydra:view']);

        $pageOneIds = array_map(
            static fn (array $event): int => $event['id'],
            $pageOnePayload['hydra:member'],
        );
        $pageTwoIds = array_map(
            static fn (array $event): int => $event['id'],
            $pageTwoPayload['hydra:member'],
        );

        self::assertSame([], array_intersect($pageOneIds, $pageTwoIds));
    }
}
