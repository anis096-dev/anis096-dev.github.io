<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('educations') || ! Schema::hasColumn('educations', 'start_year')) {
            return;
        }

        Schema::table('educations', function (Blueprint $table): void {
            $table->string('period_label')->nullable()->after('institution');
            $table->text('details')->nullable()->after('type');
        });

        DB::table('educations')->orderBy('id')->each(function (object $education): void {
            $start = (int) $education->start_year;
            $end = $education->end_year ? (int) $education->end_year : null;

            DB::table('educations')->where('id', $education->id)->update([
                'period_label' => $end ? "{$start} – {$end}" : (string) $start,
                'details' => $education->coursework,
            ]);
        });

        Schema::table('educations', function (Blueprint $table): void {
            $table->dropIndex(['type', 'end_year']);
            $table->dropColumn(['start_year', 'end_year', 'coursework']);
            $table->index(['type', 'sort_order']);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('educations') || ! Schema::hasColumn('educations', 'period_label')) {
            return;
        }

        Schema::table('educations', function (Blueprint $table): void {
            $table->unsignedSmallInteger('start_year')->default(0)->after('institution');
            $table->unsignedSmallInteger('end_year')->nullable()->after('start_year');
            $table->text('coursework')->nullable()->after('end_year');
        });

        DB::table('educations')->orderBy('id')->each(function (object $education): void {
            preg_match_all('/\d{4}/', (string) ($education->period_label ?? ''), $matches);
            $years = $matches[0] ?? [];

            DB::table('educations')->where('id', $education->id)->update([
                'start_year' => isset($years[0]) ? (int) $years[0] : 0,
                'end_year' => isset($years[1]) ? (int) $years[1] : null,
                'coursework' => $education->details,
            ]);
        });

        Schema::table('educations', function (Blueprint $table): void {
            $table->dropIndex(['type', 'sort_order']);
            $table->dropColumn(['period_label', 'details']);
            $table->index(['type', 'end_year']);
        });
    }
};
