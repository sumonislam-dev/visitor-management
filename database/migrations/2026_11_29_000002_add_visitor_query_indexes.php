<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the queries the app runs on every page and kiosk submit:
 * - card availability check  (visitor_card_id + checkout flag, on visitors and guests)
 * - pending list / "on site" count, ordered by check-in time (checkout + in_time)
 * - dashboard counts, date filters and the default visitor list sort (in_time)
 * - kiosk phone autofill, newest first (phone + created_at)
 *
 * Skips any index that already exists, so it is safe to re-run.
 */
return new class extends Migration
{
    private array $indexes = [
        'visitors' => [
            'visitors_in_time_index'               => ['in_time'],
            'visitors_checkout_in_time_index'      => ['checkout', 'in_time'],
            'visitors_card_checkout_index'         => ['visitor_card_id', 'checkout'],
            'visitors_phone_created_at_index'      => ['phone', 'created_at'],
        ],
        'visitor_guests' => [
            'visitor_guests_card_checkout_index'   => ['visitor_card_id', 'is_checkout'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($table, $indexes) {
                foreach ($indexes as $name => $columns) {
                    if (! Schema::hasIndex($table, $name)) {
                        $blueprint->index($columns, $name);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($table, $indexes) {
                foreach (array_keys($indexes) as $name) {
                    if (Schema::hasIndex($table, $name)) {
                        $blueprint->dropIndex($name);
                    }
                }
            });
        }
    }
};
