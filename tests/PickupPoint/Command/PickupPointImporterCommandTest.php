<?php

declare(strict_types=1);

namespace App\Tests\PickupPoint\Command;

use App\PickupPoint\Command\PickupPointImporterCommand;
use App\PickupPoint\Enum\PickupPointCarrierEnum;
use App\PickupPoint\Enum\PickupPointStatusEnum;
use App\PickupPoint\Enum\PickupPointTypeEnum;
use App\PickupPoint\Exception\PickupPointException;
use App\PickupPoint\Import\DTO\PickupPointImportDTO;
use App\PickupPoint\Import\Handlers\Balikovna\DataProvider\BalikovnaXMLStreamer;
use App\PickupPoint\Import\Handlers\Balikovna\Factory\BalikovnaPickupPointDTOFactory;
use App\PickupPoint\Import\Handlers\Balikovna\Validator\BalikovnaPickupPointXMLValidator;
use App\PickupPoint\Import\PickupPointDataProviderInterface;
use App\PickupPoint\Import\Service\ImportService;
use App\Kernel;
use App\Tests\DatabaseTestCaseHelper;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;

final class PickupPointImporterCommandTest extends KernelTestCase
{
    private EntityManager $entityManager;

    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $kernel = self::bootKernel();
        DatabaseTestCaseHelper::prepareDatabaseIfNotPrepared($kernel);

        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager->getConnection()->executeStatement('DELETE FROM pickup_points');
    }

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->executeStatement('DELETE FROM pickup_points');
        $this->entityManager->getConnection()->close();

        parent::tearDown();
    }

    public function testImportsDataFromProviderSupportingCarrier(): void
    {
        $data = [
            new PickupPointImportDTO(
                externalId: 'external-id',
                carrier: 'balikovna',
                type: PickupPointTypeEnum::Point,
                status: PickupPointStatusEnum::Available,
                city: 'Praha',
                name: 'Praha 10',
                address: 'Address',
                zipCode: '10000',
                country: 'CZ',
                latitude: '50.076442',
                longitude: '14.492777',
            ),
        ];
        $provider = new class($data) implements PickupPointDataProviderInterface {
            public int $supportsCalls = 0;
            public int $getDataCalls = 0;

            /**
             * @param iterable<PickupPointImportDTO> $data
             */
            public function __construct(
                private readonly iterable $data,
            ) {
            }

            public function supports(PickupPointCarrierEnum $carrier): bool
            {
                ++$this->supportsCalls;

                return PickupPointCarrierEnum::Balikovna === $carrier;
            }

            public function getData(): iterable
            {
                ++$this->getDataCalls;

                return $this->data;
            }
        };

        $importService = $this->createMock(ImportService::class);
        $importService
            ->expects($this->once())
            ->method('import')
            ->with($data);

        $command = new PickupPointImporterCommand([$provider], $importService, $this->createLockFactory());
        $tester = new CommandTester($command);

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertSame(1, $provider->supportsCalls);
        self::assertSame(1, $provider->getDataCalls);
    }

    public function testThrowsExceptionWhenDataProviderIsMissing(): void
    {
        $provider = new class implements PickupPointDataProviderInterface {
            public function supports(PickupPointCarrierEnum $carrier): bool
            {
                return false;
            }

            public function getData(): iterable
            {
                return [];
            }
        };

        $importService = $this->createMock(ImportService::class);
        $importService
            ->expects($this->never())
            ->method('import');

        $command = new PickupPointImporterCommand([$provider], $importService, $this->createLockFactory());
        $tester = new CommandTester($command);

        $this->expectException(PickupPointException::class);

        $tester->execute([]);
    }

    public function testImportsFixtureDataAndUpdatesChangedDataOnSecondRun(): void
    {
        $fixturePath = __DIR__.'/../Import/Handlers/Balikovna/DataProvider/fixtures/balikovny.xml';
        $changedFixturePath = tempnam(sys_get_temp_dir(), 'changed_balikovna_fixture_');

        self::assertIsString($changedFixturePath);
        self::assertTrue(copy($fixturePath, $changedFixturePath));
        self::assertNotFalse(file_put_contents(
            $changedFixturePath,
            str_replace('<OBEC>Praha</OBEC>', '<OBEC>Brno</OBEC>', (string) file_get_contents($changedFixturePath))
        ));

        $importService = self::getContainer()->get(ImportService::class);
        self::assertInstanceOf(ImportService::class, $importService);

        try {
            $firstCommand = new PickupPointImporterCommand([
                $this->createFixtureDataProvider($fixturePath),
            ], $importService, $this->createLockFactory());

            self::assertSame(Command::SUCCESS, (new CommandTester($firstCommand))->execute([]));

            $connection = $this->entityManager->getConnection();
            $rows = $connection->fetchAllAssociative('SELECT external_id, carrier, city, name, address, status FROM pickup_points ORDER BY zip_code');

            self::assertCount(2, $rows);
            self::assertSame('Praha', $rows[0]['city']);
            self::assertSame('Praha', $rows[1]['city']);

            $secondCommand = new PickupPointImporterCommand([
                $this->createFixtureDataProvider($changedFixturePath),
            ], $importService, $this->createLockFactory());

            self::assertSame(Command::SUCCESS, (new CommandTester($secondCommand))->execute([]));

            $changedRows = $connection->fetchAllAssociative('SELECT external_id, carrier, city, name, address, status FROM pickup_points ORDER BY zip_code');

            self::assertCount(2, $changedRows);
            self::assertSame($rows[0]['external_id'], $changedRows[0]['external_id']);
            self::assertSame($rows[1]['external_id'], $changedRows[1]['external_id']);
            self::assertSame('Brno', $changedRows[0]['city']);
            self::assertSame('Brno', $changedRows[1]['city']);
        } finally {
            if (is_file($changedFixturePath)) {
                unlink($changedFixturePath);
            }
        }
    }

    public function testMissingRecordIsMarkedAsTerminatedOnSecondRun(): void
    {
        $fixturePath = __DIR__.'/../Import/Handlers/Balikovna/DataProvider/fixtures/balikovny.xml';
        $singleRowFixturePath = $this->createSingleRowFixture($fixturePath);

        $importService = self::getContainer()->get(ImportService::class);
        self::assertInstanceOf(ImportService::class, $importService);

        try {
            $firstCommand = new PickupPointImporterCommand([
                $this->createFixtureDataProvider($fixturePath),
            ], $importService, $this->createLockFactory());

            self::assertSame(Command::SUCCESS, (new CommandTester($firstCommand))->execute([]));

            $connection = $this->entityManager->getConnection();
            $rows = $connection->fetchAllAssociative('SELECT external_id, status FROM pickup_points ORDER BY zip_code');

            self::assertCount(2, $rows);
            self::assertSame(PickupPointStatusEnum::Available->value, $rows[0]['status']);
            self::assertSame(PickupPointStatusEnum::Available->value, $rows[1]['status']);

            $secondCommand = new PickupPointImporterCommand([
                $this->createFixtureDataProvider($singleRowFixturePath),
            ], $importService, $this->createLockFactory());

            self::assertSame(Command::SUCCESS, (new CommandTester($secondCommand))->execute([]));

            $changedRows = $connection->fetchAllAssociative('SELECT external_id, status FROM pickup_points ORDER BY zip_code');

            self::assertCount(2, $changedRows);
            self::assertSame($rows[0]['external_id'], $changedRows[0]['external_id']);
            self::assertSame(PickupPointStatusEnum::Available->value, $changedRows[0]['status']);
            self::assertSame($rows[1]['external_id'], $changedRows[1]['external_id']);
            self::assertSame(PickupPointStatusEnum::Terminated->value, $changedRows[1]['status']);
        } finally {
            if (is_file($singleRowFixturePath)) {
                unlink($singleRowFixturePath);
            }
        }
    }

    private function createSingleRowFixture(string $fixturePath): string
    {
        $document = new \DOMDocument();

        self::assertTrue($document->load($fixturePath));

        $rows = $document->getElementsByTagName('row');

        while ($rows->length > 1) {
            $row = $rows->item($rows->length - 1);

            self::assertInstanceOf(\DOMNode::class, $row);
            self::assertInstanceOf(\DOMNode::class, $row->parentNode);

            $row->parentNode->removeChild($row);
        }

        $singleRowFixturePath = tempnam(sys_get_temp_dir(), 'single_balikovna_fixture_');

        self::assertIsString($singleRowFixturePath);
        self::assertNotFalse($document->save($singleRowFixturePath));

        return $singleRowFixturePath;
    }

    private function createFixtureDataProvider(string $fixturePath): PickupPointDataProviderInterface
    {
        return new class($fixturePath) implements PickupPointDataProviderInterface {
            public function __construct(
                private readonly string $fixturePath,
            ) {
            }

            public function supports(PickupPointCarrierEnum $carrier): bool
            {
                return PickupPointCarrierEnum::Balikovna === $carrier;
            }

            public function getData(): iterable
            {
                $streamer = new BalikovnaXMLStreamer();
                $validator = new BalikovnaPickupPointXMLValidator();
                $factory = new BalikovnaPickupPointDTOFactory();

                foreach ($streamer->streamRows($this->fixturePath) as $row) {
                    $validator->validate($row);

                    yield $factory->create($row);
                }
            }
        };
    }

    private function createLockFactory(): LockFactory
    {
        return new LockFactory(new InMemoryStore());
    }
}
