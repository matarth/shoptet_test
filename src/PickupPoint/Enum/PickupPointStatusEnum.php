<?php

declare(strict_types=1);

namespace App\PickupPoint\Enum;

use App\Common\Enum\BackedEnum;

enum PickupPointStatusEnum: string implements BackedEnum
{
    case Available = 'available';
    case TemporarilyUnavailable = 'temporarily_unavailable';
    case Closed = 'closed';
    case Terminated = 'terminated';
}
