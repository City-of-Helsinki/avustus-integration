<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HealthControllerTest extends WebTestCase
{
    /**
     * Uses the real database.
     */
    public function testOkWhenTheDatabaseAnswers(): void
    {
        $client = self::createClient();

        $client->request('GET', '/health');

        self::assertResponseStatusCodeSame(200);
        self::assertSame('{"status":"ok"}', $client->getResponse()->getContent());
    }

    public function testUnavailableWithoutDetailsWhenTheDatabaseFails(): void
    {
        $client = self::createClient();
        $connection = self::createStub(Connection::class);
        $connection->method('fetchOne')->willThrowException(new \RuntimeException('Access denied for user'));
        self::getContainer()->set('doctrine.dbal.default_connection', $connection);

        $client->request('GET', '/health');

        self::assertResponseStatusCodeSame(503);
        self::assertSame('{"status":"database not available"}', $client->getResponse()->getContent());
    }
}
