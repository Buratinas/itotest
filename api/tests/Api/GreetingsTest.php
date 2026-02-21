<?php

namespace App\Tests\Api;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;

final class GreetingsTest extends ApiTestCase
{
    public function testApiPlatformGreetingsEndpointRequiresAdminRole(): void
    {
        static::createClient()->request('GET', '/api/greetings');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testDocsRouteRemainsPublic(): void
    {
        static::createClient()->request('GET', '/docs');

        $this->assertResponseIsSuccessful();
    }
}
