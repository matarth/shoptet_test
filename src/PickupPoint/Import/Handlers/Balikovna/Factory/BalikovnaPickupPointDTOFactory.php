<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Handlers\Balikovna\Factory;

use App\PickupPoint\Enum\PickupPointCarrierEnum;
use App\PickupPoint\Enum\PickupPointStatusEnum;
use App\PickupPoint\Enum\PickupPointTypeEnum;
use App\PickupPoint\Import\DTO\PickupPointImportDTO;
use App\PickupPoint\Import\Handlers\Balikovna\Exception\BalikovnaException;

class BalikovnaPickupPointDTOFactory
{
    public function create(\SimpleXMLElement $element): PickupPointImportDTO
    {
        return new PickupPointImportDTO(
            externalId: $this->createExternalId($element),
            carrier: PickupPointCarrierEnum::Balikovna->value,
            type: $this->createType((string) $element->TYP),
            status: PickupPointStatusEnum::Available,
            city: (string) $element->OBEC,
            name: (string) $element->NAZEV,
            address: (string) $element->ADRESA,
            zipCode: (string) $element->PSC,
            country: 'CZ',
            latitude: (string) $element->SOUR_Y_WGS84,
            longitude: (string) $element->SOUR_X_WGS84,
        );
    }

    private function createExternalId(\SimpleXMLElement $element): string
    {
        return hash('sha256', implode('|', [
            (string) $element->PSC,
            (string) $element->NAZEV,
            (string) $element->ADRESA,
            (string) $element->SOUR_X_WGS84,
            (string) $element->SOUR_Y_WGS84,
        ]));
    }

    private function createType(string $type): PickupPointTypeEnum
    {
        $normalizedType = strtolower($type);

        if (str_contains($normalizedType, 'box')) {
            return PickupPointTypeEnum::Box;
        }

        if (str_contains($normalizedType, 'posta') || str_contains($normalizedType, 'partner')) {
            return PickupPointTypeEnum::Point;
        }

        throw BalikovnaException::byInvalidXmlField('TYP', 'a known Balikovna pickup point type');
    }
}
