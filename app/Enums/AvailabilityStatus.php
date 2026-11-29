<?php

declare(strict_types=1);

namespace App\Enums;

enum AvailabilityStatus: string
{
    case OpenToWork = 'open_to_work';
    case OpenToOpportunities = 'open_to_opportunities';
    case NotAvailable = 'not_available';

    public function label(): string
    {
        return match ($this) {
            self::OpenToWork => 'Open to work',
            self::OpenToOpportunities => 'Open to opportunities',
            self::NotAvailable => 'Not available',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::OpenToWork => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-400/30',
            self::OpenToOpportunities => 'bg-teal-50 text-teal-700 ring-teal-600/20 dark:bg-teal-500/10 dark:text-teal-300 dark:ring-teal-400/30',
            self::NotAvailable => 'bg-zinc-100 text-zinc-600 ring-zinc-500/20 dark:bg-zinc-800 dark:text-zinc-300 dark:ring-zinc-500/30',
        };
    }
}
