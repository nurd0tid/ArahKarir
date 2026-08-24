<?php

namespace App\Data\Gamification;

use App\Models\XpLedgerEntry;

final readonly class AwardedXp
{
    public function __construct(public XpLedgerEntry $entry, public bool $idempotent) {}
}
