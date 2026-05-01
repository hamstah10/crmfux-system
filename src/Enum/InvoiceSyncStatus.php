<?php

namespace App\Enum;

enum InvoiceSyncStatus: string
{
    case NotSynced = 'not_synced';
    case Pending   = 'pending';
    case Synced    = 'synced';
    case Failed    = 'failed';

    public function label(): string
    {
        return match($this) {
            self::NotSynced => 'Nicht synchronisiert',
            self::Pending   => 'Ausstehend',
            self::Synced    => 'Synchronisiert',
            self::Failed    => 'Fehlgeschlagen',
        };
    }

}
