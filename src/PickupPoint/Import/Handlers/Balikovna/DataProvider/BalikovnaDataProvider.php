<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Handlers\Balikovna\DataProvider;

use App\PickupPoint\Enum\PickupPointCarrierEnum;
use App\PickupPoint\Import\PickupPointDataProviderInterface;

class BalikovnaDataProvider implements PickupPointDataProviderInterface
{
    public function supports(PickupPointCarrierEnum $carrier): bool
    {
        return PickupPointCarrierEnum::Balikovna === $carrier;
    }

    public function getData(): array
    {
        // TODO: Implement getData() method.
    }
}
