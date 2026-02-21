<?php

declare(strict_types=1);

namespace App\Tests\Api;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;

final class EventsTest extends ApiTestCase
{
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
}
