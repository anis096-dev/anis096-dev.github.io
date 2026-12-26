<?php

declare(strict_types=1);

namespace App\Enums;

use App\Support\CategoryBadge;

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
        return CategoryBadge::classes($this->value);
    }
}
