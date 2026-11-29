<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

final class StaticExport
{
    public const HEADER = 'X-Laravel-Export';

    /**
     * `spatie/laravel-export` tags every internal request it renders with this
     * header. Public pages can use it to swap Livewire islands for markup that
     * works without a PHP backend.
     */
    public static function active(?Request $request = null): bool
    {
        $request ??= request();

        return $request->headers->get(self::HEADER) === 'true';
    }
}
