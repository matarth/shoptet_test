<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Service;

use App\PickupPoint\Enum\PickupPointStatusEnum;
use App\PickupPoint\Import\DTO\PickupPointImportDTO;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

class ImportService
{
    public const BATCH_SIZE = 500;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param iterable<PickupPointImportDTO> $pickupPoints
     */
    public function import(iterable $pickupPoints): void
    {
        $this->createTemporaryTable();
        $batch = [];

        foreach ($pickupPoints as $pickupPoint) {
            $batch[] = $pickupPoint;

            if (self::BATCH_SIZE === count($batch)) {
                $this->insertBatch($batch);
                $batch = [];
            }
        }

        if ([] !== $batch) {
            $this->insertBatch($batch);
        }

        $this->entityManager->wrapInTransaction(function (): void {
            $this->upsertFromTemporaryTable();
            $this->terminateMissingRecords();
        });
    }

    private function createTemporaryTable(): void
    {
        $connection = $this->getConnection();

        $connection->executeStatement('DROP TEMPORARY TABLE IF EXISTS tmp_pickup_points');
        $connection->executeStatement('CREATE TEMPORARY TABLE tmp_pickup_points LIKE pickup_points');
        $connection->executeStatement('ALTER TABLE tmp_pickup_points DROP COLUMN id');
        $connection->executeStatement('ALTER TABLE tmp_pickup_points DROP COLUMN created_at');
    }

    /**
     * @param list<PickupPointImportDTO> $pickupPoints
     */
    private function insertBatch(array $pickupPoints): void
    {
        $values = [];
        $parameters = [];

        foreach ($pickupPoints as $index => $pickupPoint) {
            $values[] = sprintf(
                '(:external_id_%1$d, :carrier_%1$d, :type_%1$d, :status_%1$d, :city_%1$d, :name_%1$d, :address_%1$d, :zip_code_%1$d, :country_%1$d, :latitude_%1$d, :longitude_%1$d, :opening_hours_%1$d)',
                $index
            );

            $parameters += [
                'external_id_'.$index => $pickupPoint->externalId,
                'carrier_'.$index => $pickupPoint->carrier,
                'type_'.$index => $pickupPoint->type->value,
                'status_'.$index => $pickupPoint->status->value,
                'city_'.$index => $pickupPoint->city,
                'name_'.$index => $pickupPoint->name,
                'address_'.$index => $pickupPoint->address,
                'zip_code_'.$index => $pickupPoint->zipCode,
                'country_'.$index => $pickupPoint->country,
                'latitude_'.$index => $pickupPoint->latitude,
                'longitude_'.$index => $pickupPoint->longitude,
                'opening_hours_'.$index => $pickupPoint->openingHours,
            ];
        }

        $this->getConnection()->executeStatement(sprintf(
            'INSERT INTO tmp_pickup_points (external_id, carrier, type, status, city, name, address, zip_code, country, latitude, longitude, opening_hours) VALUES %s',
            implode(', ', $values)
        ), $parameters);
    }

    private function upsertFromTemporaryTable(): void
    {
        $this->getConnection()->executeStatement(<<<'SQL'
            INSERT INTO pickup_points (
                external_id,
                carrier,
                type,
                status,
                city,
                name,
                address,
                zip_code,
                country,
                latitude,
                longitude,
                opening_hours,
                created_at
            )
            SELECT
                external_id,
                carrier,
                type,
                status,
                city,
                name,
                address,
                zip_code,
                country,
                latitude,
                longitude,
                opening_hours,
                NOW()
            FROM tmp_pickup_points
            ON DUPLICATE KEY UPDATE
                type = VALUES(type),
                status = VALUES(status),
                city = VALUES(city),
                name = VALUES(name),
                address = VALUES(address),
                zip_code = VALUES(zip_code),
                country = VALUES(country),
                latitude = VALUES(latitude),
                longitude = VALUES(longitude),
                opening_hours = VALUES(opening_hours)
            SQL);
    }

    private function terminateMissingRecords(): void
    {
        $this->getConnection()->executeStatement(<<<'SQL'
            UPDATE pickup_points p
            LEFT JOIN tmp_pickup_points t
                ON t.external_id = p.external_id
                AND t.carrier = p.carrier
                AND t.country = p.country
            SET p.status = :status
            WHERE t.external_id IS NULL
                AND p.carrier IN (SELECT DISTINCT carrier FROM tmp_pickup_points)
            SQL, [
            'status' => PickupPointStatusEnum::Terminated->value,
        ]);
    }

    private function getConnection(): Connection
    {
        return $this->entityManager->getConnection();
    }
}
