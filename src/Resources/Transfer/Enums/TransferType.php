<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Transfer\Enums;

enum TransferType: string
{
    case Standard = 'standard';
    case ThirdParty = 'third_party';
    case Charge = 'charge';
}
