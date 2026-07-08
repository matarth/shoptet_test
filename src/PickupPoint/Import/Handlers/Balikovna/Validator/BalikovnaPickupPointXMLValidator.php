<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Handlers\Balikovna\Validator;

use App\PickupPoint\Import\Handlers\Balikovna\Exception\BalikovnaException;

class BalikovnaPickupPointXMLValidator
{
    public function validate(\SimpleXMLElement $pickupPoint): void
    {
        $this->assertNumeric((string) $pickupPoint->PSC, 'PSC');
        $this->assertNotBlank((string) $pickupPoint->NAZEV, 'NAZEV');
        $this->assertNotBlank((string) $pickupPoint->ADRESA, 'ADRESA');
        $this->assertFloatInRange((string) $pickupPoint->SOUR_X_WGS84, 'SOUR_X_WGS84', -180, 180);
        $this->assertFloatInRange((string) $pickupPoint->SOUR_Y_WGS84, 'SOUR_Y_WGS84', -90, 90);
        $this->assertNotBlank((string) $pickupPoint->OBEC, 'OBEC');
        $this->assertKnownType((string) $pickupPoint->TYP);
    }

    private function assertNumeric(string $value, string $field): void
    {
        if (!ctype_digit($value)) {
            throw BalikovnaException::byInvalidXmlField($field, 'numeric');
        }
    }

    private function assertNotBlank(string $value, string $field): void
    {
        if ('' === trim($value)) {
            throw BalikovnaException::byInvalidXmlField($field, 'not empty');
        }
    }

    private function assertFloat(string $value, string $field): void
    {
        if (false === filter_var($value, FILTER_VALIDATE_FLOAT)) {
            throw BalikovnaException::byInvalidXmlField($field, 'a float');
        }
    }

    private function assertFloatInRange(string $value, string $field, float $min, float $max): void
    {
        $this->assertFloat($value, $field);

        $floatValue = (float) $value;

        if ($floatValue < $min || $floatValue > $max) {
            throw BalikovnaException::byInvalidXmlField($field, sprintf('between %s and %s', $min, $max));
        }
    }

    private function assertKnownType(string $value): void
    {
        $this->assertNotBlank($value, 'TYP');

        $normalizedValue = strtolower($value);

        if (
            !str_contains($normalizedValue, 'box')
            && !str_contains($normalizedValue, 'posta')
            && !str_contains($normalizedValue, 'partner')
        ) {
            throw BalikovnaException::byInvalidXmlField('TYP', 'a known Balikovna pickup point type');
        }
    }
}
