<?php

namespace App\PickupPoint\Import;

use App\PickupPoint\Enum\PickupPointCarrierEnum;
use App\PickupPoint\Import\DTO\PickupPointImportDTO;

interface PickupPointDataProviderInterface
{
    public function supports(PickupPointCarrierEnum $carrier): bool;

    /**
     * @return iterable<PickupPointImportDTO>
     */
    public function getData(): iterable;
}
