<?php

declare(strict_types=1);

namespace App\PickupPoint\Enum;

use App\Common\Enum\BackedEnum;

enum PickupPointCarrierEnum: string implements BackedEnum
{
    case Balikovna = 'balikovna';
}
