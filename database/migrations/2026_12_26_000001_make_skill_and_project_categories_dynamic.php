<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->string('category', 100)->change();
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->string('category', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->string('category', 48)->change();
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->string('category', 32)->nullable(false)->change();
        });
    }
};
