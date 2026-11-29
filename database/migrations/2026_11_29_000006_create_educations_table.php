<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('educations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('profile_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('degree');
            $table->string('institution');
            $table->unsignedSmallInteger('start_year');
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->text('coursework')->nullable();
            $table->string('type', 24)->default('degree');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['type', 'end_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('educations');
    }
};
