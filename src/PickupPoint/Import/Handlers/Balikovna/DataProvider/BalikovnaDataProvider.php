<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Handlers\Balikovna\DataProvider;

use App\PickupPoint\Enum\PickupPointCarrierEnum;
use App\PickupPoint\Import\DTO\PickupPointImportDTO;
use App\PickupPoint\Import\Handlers\Balikovna\Client\BalikovnaClient;
use App\PickupPoint\Import\Handlers\Balikovna\Exception\BalikovnaClientException;
use App\PickupPoint\Import\Handlers\Balikovna\Factory\BalikovnaPickupPointDTOFactory;
use App\PickupPoint\Import\Handlers\Balikovna\Validator\BalikovnaPickupPointXMLValidator;
use App\PickupPoint\Import\PickupPointDataProviderInterface;

class BalikovnaDataProvider implements PickupPointDataProviderInterface
{
    public function __construct(
        public readonly BalikovnaClient $client,
        public readonly BalikovnaXMLStreamer $xmlStreamer,
        public readonly BalikovnaPickupPointXMLValidator $pickupPointXMLValidator,
        public readonly BalikovnaPickupPointDTOFactory $pickupPointDTOFactory,
    ) {
    }

    public function supports(PickupPointCarrierEnum $carrier): bool
    {
        return PickupPointCarrierEnum::Balikovna === $carrier;
    }

    /**
     * @return PickupPointImportDTO[]
     *
     * @throws BalikovnaClientException
     */
    public function getData(): array
    {
        $dataFilePath = $this->client->download();

        try {
            $data = [];

            foreach ($this->xmlStreamer->streamRows($dataFilePath) as $row) {
                $this->pickupPointXMLValidator->validate($row);
                $data[] = $this->pickupPointDTOFactory->create($row);
            }

            return $data;
        } finally {
            unlink($dataFilePath);
        }
    }
}
