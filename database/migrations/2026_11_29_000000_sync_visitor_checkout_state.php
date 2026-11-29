<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Data fix: `checkout` and `out_time` must agree.
 *
 * Some visitors were saved with checkout = 1 but no out_time (the public form used to
 * accept a `checkout` field). Parts of the app read one column and parts the other, so
 * those cards showed as "available" in the live check but "in use" on submit.
 * `checkout` is now the single source of truth; this backfills out_time to match.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Checked out but no time recorded: the real time is unknown, use the last update
        DB::table('visitors')
            ->where('checkout', true)
            ->whereNull('out_time')
            ->update(['out_time' => DB::raw('COALESCE(updated_at, in_time, created_at)')]);

        // Has an out_time but still flagged as on site
        DB::table('visitors')
            ->where('checkout', false)
            ->whereNotNull('out_time')
            ->update(['checkout' => true]);

        // Same rules for accompanying guests
        DB::table('visitor_guests')
            ->where('is_checkout', true)
            ->whereNull('out_time')
            ->update(['out_time' => DB::raw('COALESCE(updated_at, in_time, created_at)')]);

        DB::table('visitor_guests')
            ->where('is_checkout', false)
            ->whereNotNull('out_time')
            ->update(['is_checkout' => true]);
    }

    public function down(): void
    {
        // Data fix only; nothing to undo safely.
    }
};
