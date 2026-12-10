<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            if (! Schema::hasColumn('report_cards', 'class_name_snapshot')) {
                $table->string('class_name_snapshot')->nullable()->after('class_id');
            }
            if (! Schema::hasColumn('report_cards', 'age_at_report')) {
                $table->unsignedTinyInteger('age_at_report')->nullable();
            }
            if (! Schema::hasColumn('report_cards', 'age_as_of')) {
                $table->date('age_as_of')->nullable();
            }
        });

        DB::table('report_cards as cards')
            ->join('users', 'users.id', '=', 'cards.student_id')
            ->leftJoin('terms', 'terms.id', '=', 'cards.term_id')
            ->select('cards.id as report_card_id', 'users.date_of_birth', 'terms.end_date')
            ->orderBy('cards.id')
            ->chunk(200, function ($cards): void {
                foreach ($cards as $card) {
                    if (! $card->date_of_birth || ! $card->end_date) {
                        continue;
                    }

                    $birthDate = Carbon::parse($card->date_of_birth);
                    $asOfDate = Carbon::parse($card->end_date);
                    if ($asOfDate->lt($birthDate)) {
                        continue;
                    }

                    $age = $asOfDate->year - $birthDate->year;
                    if ($asOfDate->format('md') < $birthDate->format('md')) {
                        $age--;
                    }

                    // Ignore malformed legacy dates instead of aborting the
                    // entire migration when they produce an impossible age.
                    if ($age < 0 || $age > 120) {
                        continue;
                    }

                    DB::table('report_cards')
                        ->where('id', $card->report_card_id)
                        ->update([
                            'age_at_report' => max(0, $age),
                            'age_as_of' => $asOfDate->toDateString(),
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            foreach (['class_name_snapshot', 'age_at_report', 'age_as_of'] as $column) {
                if (Schema::hasColumn('report_cards', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
