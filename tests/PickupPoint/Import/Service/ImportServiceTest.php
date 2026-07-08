<?php

declare(strict_types=1);

namespace App\Tests\PickupPoint\Import\Service;

use App\PickupPoint\Enum\PickupPointStatusEnum;
use App\PickupPoint\Enum\PickupPointTypeEnum;
use App\PickupPoint\Import\DTO\PickupPointImportDTO;
use App\PickupPoint\Import\Service\ImportService;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class ImportServiceTest extends TestCase
{
    public function testCreatesTemporaryTableAndFlushesDtosInBatches(): void
    {
        $connection = $this->createMock(Connection::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $statements = [];

        $entityManager
            ->expects($this->exactly(5))
            ->method('getConnection')
            ->willReturn($connection);

        $entityManager
            ->expects($this->once())
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $callback): mixed => $callback());

        $connection
            ->expects($this->exactly(8))
            ->method('executeStatement')
            ->willReturnCallback(static function (string $sql, array $params = []) use (&$statements): int {
                $statements[] = [$sql, $params];

                return 1;
            });

        $service = new ImportService($entityManager);

        $service->import($this->createPickupPoints(ImportService::BATCH_SIZE + 1));

        self::assertSame('DROP TEMPORARY TABLE IF EXISTS tmp_pickup_points', $statements[0][0]);
        self::assertSame([], $statements[0][1]);

        self::assertSame('CREATE TEMPORARY TABLE tmp_pickup_points LIKE pickup_points', $statements[1][0]);
        self::assertSame([], $statements[1][1]);

        self::assertSame('ALTER TABLE tmp_pickup_points DROP COLUMN id', $statements[2][0]);
        self::assertSame([], $statements[2][1]);

        self::assertSame('ALTER TABLE tmp_pickup_points DROP COLUMN created_at', $statements[3][0]);
        self::assertSame([], $statements[3][1]);

        self::assertStringContainsString('INSERT INTO tmp_pickup_points', $statements[4][0]);
        self::assertSame('external-id-1', $statements[4][1]['external_id_0']);
        self::assertSame('external-id-'.ImportService::BATCH_SIZE, $statements[4][1]['external_id_'.(ImportService::BATCH_SIZE - 1)]);

        self::assertStringContainsString('INSERT INTO tmp_pickup_points', $statements[5][0]);
        self::assertSame('external-id-'.(ImportService::BATCH_SIZE + 1), $statements[5][1]['external_id_0']);
        self::assertArrayNotHasKey('external_id_1', $statements[5][1]);

        self::assertStringContainsString('INSERT INTO pickup_points', $statements[6][0]);
        self::assertStringContainsString('SELECT', $statements[6][0]);
        self::assertStringContainsString('FROM tmp_pickup_points', $statements[6][0]);
        self::assertStringContainsString('ON DUPLICATE KEY UPDATE', $statements[6][0]);
        self::assertSame([], $statements[6][1]);

        self::assertStringContainsString('UPDATE pickup_points p', $statements[7][0]);
        self::assertStringContainsString('LEFT JOIN tmp_pickup_points t', $statements[7][0]);
        self::assertStringContainsString('p.carrier IN (SELECT DISTINCT carrier FROM tmp_pickup_points)', $statements[7][0]);
        self::assertSame(['status' => PickupPointStatusEnum::Terminated->value], $statements[7][1]);
    }

    /**
     * @return iterable<PickupPointImportDTO>
     */
    private function createPickupPoints(int $count): iterable
    {
        for ($i = 1; $i <= $count; ++$i) {
            yield new PickupPointImportDTO(
                externalId: 'external-id-'.$i,
                carrier: 'balikovna',
                type: PickupPointTypeEnum::Point,
                status: PickupPointStatusEnum::Available,
                city: 'Praha',
                name: 'Praha '.$i,
                address: 'Address '.$i,
                zipCode: '10000',
                country: 'CZ',
                latitude: '50.076442',
                longitude: '14.492777',
            );
        }
    }
}
