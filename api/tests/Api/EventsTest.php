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

    public function testDocsRouteRemainsPublic(): void
    {
        static::createClient()->request('GET', '/docs');

        $this->assertResponseIsSuccessful();
    }
}
