<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Handlers\Balikovna\DataProvider;

use App\PickupPoint\Enum\PickupPointCarrierEnum;
use App\PickupPoint\Import\DTO\PickupPointImportDTO;
use App\PickupPoint\Import\Handlers\Balikovna\Client\BalikovnaClient;
use App\PickupPoint\Import\Handlers\Balikovna\Exception\BalikovnaException;
use App\PickupPoint\Import\Handlers\Balikovna\Factory\BalikovnaPickupPointDTOFactory;
use App\PickupPoint\Import\Handlers\Balikovna\Validator\BalikovnaPickupPointXMLValidator;
use App\PickupPoint\Import\PickupPointDataProviderInterface;

class BalikovnaDataProvider implements PickupPointDataProviderInterface
{
    public function __construct(
        private readonly BalikovnaClient $client,
        private readonly BalikovnaXMLStreamer $xmlStreamer,
        private readonly BalikovnaPickupPointXMLValidator $pickupPointXMLValidator,
        private readonly BalikovnaPickupPointDTOFactory $pickupPointDTOFactory,
    ) {
    }

    public function supports(PickupPointCarrierEnum $carrier): bool
    {
        return PickupPointCarrierEnum::Balikovna === $carrier;
    }

    /**
     * @return iterable<PickupPointImportDTO>
     *
     * @throws BalikovnaException
     */
    public function getData(): iterable
    {
        $dataFilePath = $this->client->download();

        try {
            $rowCount = 0;
            $externalIds = [];

            foreach ($this->xmlStreamer->streamRows($dataFilePath) as $row) {
                ++$rowCount;
                $this->pickupPointXMLValidator->validate($row);
                $pickupPoint = $this->pickupPointDTOFactory->create($row);

                if (isset($externalIds[$pickupPoint->externalId])) {
                    throw BalikovnaException::byDuplicateExternalId($pickupPoint->externalId);
                }

                $externalIds[$pickupPoint->externalId] = true;

                yield $pickupPoint;
            }

            if (0 === $rowCount) {
                throw BalikovnaException::byEmptyFeed($dataFilePath);
            }
        } finally {
            if (is_file($dataFilePath)) {
                unlink($dataFilePath);
            }
        }
    }
}
