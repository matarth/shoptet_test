<?php

declare(strict_types=1);

namespace App\Tests;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class TestCase extends WebTestCase
{
    protected static KernelBrowser $client;

    protected static EntityManager $entityManager;

    protected ?string $token = null;

    public function setUp(): void
    {
        parent::setUp();

        self::$client = static::createClient();
        self::$entityManager = self::getContainer()->get(EntityManagerInterface::class);
        DatabaseTestCaseHelper::prepareDatabaseIfNotPrepared(self::$client->getKernel());
        self::startTransactions();
    }

    public function tearDown(): void
    {
        self::rollBackTransactions();

        parent::tearDown();
    }

    public function getEntityManager(): EntityManager
    {
        return self::$entityManager;
    }

    private static function startTransactions(): void
    {
        foreach (self::getConnections() as $connection) {
            if (!$connection->isTransactionActive()) {
                $connection->beginTransaction();
            }
        }
    }

    private static function rollBackTransactions(): void
    {
        foreach (self::getConnections() as $connection) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
                $connection->close();
            }
        }
    }

    /**
     * @return array<string, Connection>
     */
    private static function getConnections(): array
    {
        /** @var array<string, Connection> $connection */
        $connection = self::getContainer()->get('doctrine')->getConnections();

        return $connection;
    }
}
