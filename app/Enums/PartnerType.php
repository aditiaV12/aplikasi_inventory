<?php

namespace App\Enums;

enum PartnerType: string
{
    case Supplier = 'supplier';
    case Recipient = 'recipient';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Supplier => 'Supplier',
            self::Recipient => 'Pelanggan',
            self::Both => 'Supplier & Pelanggan',
        };
    }
}
