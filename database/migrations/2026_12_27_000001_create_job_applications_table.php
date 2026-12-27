<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('company_name');
            $table->text('company_summary')->nullable();
            $table->string('job_title');
            $table->longText('job_description');
            $table->string('selected_template', 64)->default('ats-classic');
            $table->json('generated_cv_data')->nullable();
            $table->longText('cover_letter')->nullable();
            $table->string('status', 32)->default('saved');
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');
    }
};
