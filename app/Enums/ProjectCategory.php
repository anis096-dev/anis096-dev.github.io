<?php

declare(strict_types=1);

namespace App\Enums;

enum ProjectCategory: string
{
    case HealthIt = 'Health IT';
    case ECommerce = 'E-Commerce';
    case CmsAndSaas = 'CMS & SaaS';

    public function label(): string
    {
        return $this->value;
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::HealthIt => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-400/30',
            self::ECommerce => 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-400/30',
            self::CmsAndSaas => 'bg-violet-50 text-violet-700 ring-violet-600/20 dark:bg-violet-500/10 dark:text-violet-300 dark:ring-violet-400/30',
        };
    }
}
