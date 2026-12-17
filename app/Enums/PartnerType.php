<?php

namespace App\Enums;

enum PartnerType: string
{
    case Supplier = 'supplier';
    case Recipient = 'recipient';
    case Both = 'both';
}
