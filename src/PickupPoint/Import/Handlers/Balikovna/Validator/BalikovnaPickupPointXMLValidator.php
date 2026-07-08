<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Handlers\Balikovna\Validator;

final class BalikovnaPickupPointXMLValidator
{
    public function validate(\SimpleXMLElement $pickupPoint): void
    {
        $this->assertNumeric((string) $pickupPoint->PSC, 'PSC');
        $this->assertNotBlank((string) $pickupPoint->NAZEV, 'NAZEV');
        $this->assertNotBlank((string) $pickupPoint->ADRESA, 'ADRESA');
        $this->assertFloat((string) $pickupPoint->SOUR_X_WGS84, 'SOUR_X_WGS84');
        $this->assertFloat((string) $pickupPoint->SOUR_Y_WGS84, 'SOUR_Y_WGS84');
        $this->assertNotBlank((string) $pickupPoint->OBEC, 'OBEC');
    }

    private function assertNumeric(string $value, string $field): void
    {
        if (!ctype_digit($value)) {
            throw new \InvalidArgumentException(sprintf('Balikovna XML field "%s" must be numeric.', $field));
        }
    }

    private function assertNotBlank(string $value, string $field): void
    {
        if ('' === trim($value)) {
            throw new \InvalidArgumentException(sprintf('Balikovna XML field "%s" must not be empty.', $field));
        }
    }

    private function assertFloat(string $value, string $field): void
    {
        if (false === filter_var($value, FILTER_VALIDATE_FLOAT)) {
            throw new \InvalidArgumentException(sprintf('Balikovna XML field "%s" must be a float.', $field));
        }
    }
}
