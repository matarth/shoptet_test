<?php

declare(strict_types=1);

namespace App\PickupPoint\Enum;

use App\Common\Enum\BackedEnum;

enum PickupPointTypeEnum: string implements BackedEnum
{
    case Box = 'box';
    case Point = 'point';
}
