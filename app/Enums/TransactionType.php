<?php

namespace App\Enums;

enum TransactionType: string
{
    case Opening = 'opening';
    case In = 'in';
    case Out = 'out';
    case Adjustment = 'adjustment';
    case Reversal = 'reversal';
}
