<?php

declare(strict_types=1);

namespace App\PickupPoint\Exception;

use App\PickupPoint\Enum\PickupPointCarrierEnum;

final class PickupPointException extends \RuntimeException
{
    public static function byMissingDataProvider(PickupPointCarrierEnum $carrier): self
    {
        return new self(sprintf('Missing pickup point data provider for carrier "%s".', $carrier->value));
    }
}
