<?php

namespace App\Tests\Smoke;

use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

#[CoversNothing]
class HttpSmokeTest extends WebTestCase
{
    public function testLoginPageResponds(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');

        $this->assertResponseIsSuccessful();
    }

    public function testUnknownRouteReturns404(): void
    {
        $client = static::createClient();
        $client->request('GET', '/definitely-not-existing-route');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testWebsiteLeadSubmitRejectsGetMethod(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/leads/submit');

        $this->assertResponseStatusCodeSame(405);
    }
}

