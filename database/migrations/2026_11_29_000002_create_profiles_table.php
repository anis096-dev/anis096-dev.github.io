<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('full_name');
            $table->string('headline');
            $table->text('bio');
            $table->string('location');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('github_url')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('availability_status', 32)->default('open_to_work');
            $table->string('resume_pdf_path')->nullable();
            $table->timestamps();

            $table->index('availability_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
