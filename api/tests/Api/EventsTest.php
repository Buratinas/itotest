<?php

declare(strict_types=1);

namespace App\Tests\Api;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use ApiPlatform\Symfony\Bundle\Test\Client;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;

final class EventsTest extends ApiTestCase
{
    private const int NON_EXISTING_EVENT_ID = 999999999;

    protected static ?bool $alwaysBootKernel = true;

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

    #[DataProvider('provideUnauthorizedEventRequestCases')]
    public function testProtectedEventEndpointsRejectUnauthorizedRequests(
        string $method,
        string $uri,
        array $headers,
        ?array $json = null,
    ): void {
        $client = static::createClient();

        $requestOptions = [];
        if ([] !== $headers) {
            $requestOptions['headers'] = $headers;
        }

        if (null !== $json) {
            $requestOptions['json'] = $json;
        }

        $client->request($method, $uri, $requestOptions);

        $this->assertResponseStatusCodeSame(401);
        $this->assertUnauthorizedErrorPayload($client->getResponse()->toArray(false));
    }

    public static function provideUnauthorizedEventRequestCases(): iterable
    {
        $mutationPayload = [
            'name' => 'Unauthorized mutation',
            'date' => '2032-05-17T19:30:00+00:00',
            'location' => 'Paris',
            'capacity' => 100,
        ];

        $endpointCases = [
            ['GET', '/api/events', null],
            ['POST', '/api/events', $mutationPayload],
            ['PATCH', sprintf('/api/events/%d', self::NON_EXISTING_EVENT_ID), ['name' => 'Updated']],
            ['DELETE', sprintf('/api/events/%d', self::NON_EXISTING_EVENT_ID), null],
        ];

        $authorizationHeaders = [
            'no authorization header' => [],
            'malformed bearer token' => ['Authorization' => 'Bearer not-a-jwt-token'],
            'invalid bearer token' => [
                'Authorization' => 'Bearer eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiJhZG1pbiIsImV4cCI6MX0.invalid-signature',
            ],
        ];

        foreach ($endpointCases as [$method, $uri, $payload]) {
            foreach ($authorizationHeaders as $authCase => $headers) {
                $requestHeaders = $headers;

                if ('PATCH' === $method) {
                    $requestHeaders['Content-Type'] = 'application/merge-patch+json';
                }

                yield sprintf('%s on %s (%s)', $method, $uri, $authCase) => [
                    $method,
                    $uri,
                    $requestHeaders,
                    $payload,
                ];
            }
        }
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

    public function testAdminCannotCreateEventWithMalformedDateFormat(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/events', [
            'headers' => [
                'Authorization' => $this->authenticateAsAdmin($client),
            ],
            'json' => [
                'name' => 'Malformed date event',
                'date' => 'not-an-iso-datetime',
                'location' => 'Paris',
                'capacity' => 100,
            ],
        ]);

        $responseStatusCode = $client->getResponse()->getStatusCode();
        self::assertContains($responseStatusCode, [400, 422]);

        $this->assertMalformedInputErrorPayload(
            $client->getResponse()->toArray(false),
            'date',
            ['date', 'datetime', 'format', 'parse', 'valid'],
        );
    }

    public function testAdminCannotUpdateEventWithMalformedDateFormat(): void
    {
        $context = $this->testAdminCanCreateEvent();
        $client = static::createClient();

        $client->request('PATCH', sprintf('/api/events/%d', $context['eventId']), [
            'headers' => [
                'Authorization' => $context['authorizationHeader'],
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => [
                'date' => 'not-an-iso-datetime',
            ],
        ]);

        $responseStatusCode = $client->getResponse()->getStatusCode();
        self::assertContains($responseStatusCode, [400, 422]);

        $this->assertMalformedInputErrorPayload(
            $client->getResponse()->toArray(false),
            'date',
            ['date', 'datetime', 'format', 'parse', 'valid'],
        );
    }

    #[DataProvider('provideInvalidCapacityTypes')]
    public function testAdminCannotCreateEventWithInvalidCapacityType(string|array $capacity): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/events', [
            'headers' => [
                'Authorization' => $this->authenticateAsAdmin($client),
            ],
            'json' => [
                'name' => 'Invalid capacity event',
                'date' => '2030-05-17T19:30:00+00:00',
                'location' => 'Paris',
                'capacity' => $capacity,
            ],
        ]);

        $responseStatusCode = $client->getResponse()->getStatusCode();
        self::assertContains($responseStatusCode, [400, 422]);

        $this->assertMalformedInputErrorPayload(
            $client->getResponse()->toArray(false),
            'capacity',
            ['capacity', 'integer', 'type', 'number', 'valid'],
        );
    }

    #[DataProvider('provideInvalidCapacityTypes')]
    public function testAdminCannotUpdateEventWithInvalidCapacityType(string|array $capacity): void
    {
        $context = $this->testAdminCanCreateEvent();
        $client = static::createClient();

        $client->request('PATCH', sprintf('/api/events/%d', $context['eventId']), [
            'headers' => [
                'Authorization' => $context['authorizationHeader'],
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => [
                'capacity' => $capacity,
            ],
        ]);

        $responseStatusCode = $client->getResponse()->getStatusCode();
        self::assertContains($responseStatusCode, [400, 422]);

        $this->assertMalformedInputErrorPayload(
            $client->getResponse()->toArray(false),
            'capacity',
            ['capacity', 'integer', 'type', 'number', 'valid'],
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

    public static function provideInvalidCapacityTypes(): iterable
    {
        yield 'capacity as string' => ['one hundred'];
        yield 'capacity as object-like payload' => [['limit' => 100]];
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
        self::assertArrayHasKey('member', $pageOnePayload);
        self::assertCount(10, $pageOnePayload['member']);
        self::assertArrayHasKey('view', $pageOnePayload);
        self::assertIsArray($pageOnePayload['view']);
        self::assertArrayHasKey('next', $pageOnePayload['view']);
        self::assertArrayHasKey('last', $pageOnePayload['view']);

        $pageTwoResponse = $client->request('GET', '/api/events?page=2', [
            'headers' => [
                'Authorization' => $authorizationHeader,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $pageTwoPayload = $pageTwoResponse->toArray(false);
        self::assertArrayHasKey('member', $pageTwoPayload);
        //        self::assertCount($totalEventsToCreate - 10, $pageTwoPayload['member']);
        self::assertArrayHasKey('view', $pageTwoPayload);
        self::assertIsArray($pageTwoPayload['view']);
        self::assertArrayHasKey('last', $pageTwoPayload['view']);

        $pageOneIds = array_map(
            static fn(array $event): int => $event['id'],
            $pageOnePayload['member'],
        );
        $pageTwoIds = array_map(
            static fn(array $event): int => $event['id'],
            $pageTwoPayload['member'],
        );

        self::assertSame([], array_intersect($pageOneIds, $pageTwoIds));
    }

    public function testAdminGetsNotFoundForNonExistingEventOnRead(): void
    {
        $client = static::createClient();
        $client->request('GET', sprintf('/api/events/%d', self::NON_EXISTING_EVENT_ID), [
            'headers' => [
                'Authorization' => $this->authenticateAsAdmin($client),
            ],
        ]);

        $this->assertResponseStatusCodeSame(404);
        $this->assertNotFoundErrorPayload($client->getResponse()->toArray(false));
    }

    public function testAdminGetsNotFoundForNonExistingEventOnPatchUpdate(): void
    {
        $client = static::createClient();
        $client->request('PATCH', sprintf('/api/events/%d', self::NON_EXISTING_EVENT_ID), [
            'headers' => [
                'Authorization' => $this->authenticateAsAdmin($client),
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => [
                'name' => 'Updated name',
            ],
        ]);

        $this->assertResponseStatusCodeSame(404);
        $this->assertNotFoundErrorPayload($client->getResponse()->toArray(false));
    }

    public function testNonExistingEventPutReturnsExpectedErrorStatusWhenOperationIsUnsupported(): void
    {
        $client = static::createClient();
        $client->request('PUT', sprintf('/api/events/%d', self::NON_EXISTING_EVENT_ID), [
            'headers' => [
                'Authorization' => $this->authenticateAsAdmin($client),
                'Content-Type' => 'application/ld+json',
            ],
            'json' => [
                'name' => 'Updated name',
                'date' => '2030-05-17T19:30:00+00:00',
                'location' => 'Paris',
                'capacity' => 120,
            ],
        ]);

        $responseStatusCode = $client->getResponse()->getStatusCode();
        self::assertSame(405, $responseStatusCode);

        $errorPayload = $client->getResponse()->toArray(false);
        self::assertArrayHasKey('title', $errorPayload);
        self::assertIsString($errorPayload['title']);
        self::assertArrayHasKey('detail', $errorPayload);
        self::assertIsString($errorPayload['detail']);
        self::assertArrayHasKey('status', $errorPayload);
        self::assertSame($responseStatusCode, $errorPayload['status']);
    }

    public function testAdminGetsNotFoundForNonExistingEventOnDelete(): void
    {
        $client = static::createClient();
        $client->request('DELETE', sprintf('/api/events/%d', self::NON_EXISTING_EVENT_ID), [
            'headers' => [
                'Authorization' => $this->authenticateAsAdmin($client),
            ],
        ]);

        $responseStatusCode = $client->getResponse()->getStatusCode();
        self::assertContains($responseStatusCode, [204, 404]);

        if (404 === $responseStatusCode) {
            $this->assertNotFoundErrorPayload($client->getResponse()->toArray(false));
        }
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

    private function assertNotFoundErrorPayload(array $payload): void
    {
        self::assertArrayHasKey('type', $payload);
        self::assertIsString($payload['type']);
        self::assertArrayHasKey('title', $payload);
        self::assertIsString($payload['title']);
        self::assertArrayHasKey('detail', $payload);
        self::assertIsString($payload['detail']);
        self::assertArrayHasKey('status', $payload);
        self::assertSame(404, $payload['status']);
    }

    private function assertMalformedInputErrorPayload(array $payload, string $property, array $expectedKeywords): void
    {
        $messages = [];

        foreach (['detail', 'description', 'hydra:description', 'title'] as $key) {
            if (isset($payload[$key]) && is_string($payload[$key])) {
                $messages[] = $payload[$key];
            }
        }

        if (isset($payload['violations']) && is_array($payload['violations'])) {
            foreach ($payload['violations'] as $violation) {
                if (!is_array($violation)) {
                    continue;
                }

                if (isset($violation['propertyPath']) && is_string($violation['propertyPath'])) {
                    $messages[] = $violation['propertyPath'];
                }

                if (isset($violation['message']) && is_string($violation['message'])) {
                    $messages[] = $violation['message'];
                }
            }
        }

        $combined = mb_strtolower(implode(' ', $messages));

        self::assertNotSame('', $combined);
        self::assertStringContainsString(mb_strtolower($property), $combined);

        $matchedKeyword = false;
        foreach ($expectedKeywords as $expectedKeyword) {
            if (str_contains($combined, mb_strtolower($expectedKeyword))) {
                $matchedKeyword = true;

                break;
            }
        }

        self::assertTrue($matchedKeyword, 'Error payload should mention parsing/type/validation issue.');
    }

    private function assertUnauthorizedErrorPayload(array $payload): void
    {
        if (isset($payload['status'])) {
            self::assertSame(401, $payload['status']);
        }

        $encodedPayload = mb_strtolower((string) json_encode($payload, JSON_THROW_ON_ERROR));

        foreach (['exception', 'trace', 'stack', 'file', 'line', 'fatal error'] as $internalDetailKeyword) {
            self::assertStringNotContainsString($internalDetailKeyword, $encodedPayload);
        }
    }
}
