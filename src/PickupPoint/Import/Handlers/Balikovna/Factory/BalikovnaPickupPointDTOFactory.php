<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Handlers\Balikovna\Factory;

use App\PickupPoint\Import\DTO\PickupPointImportDTO;

class BalikovnaPickupPointDTOFactory
{
    public function create(\SimpleXMLElement $element): PickupPointImportDTO
    {
        dd($element);
    }
}
