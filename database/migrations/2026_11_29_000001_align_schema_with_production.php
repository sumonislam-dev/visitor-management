<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bring the migrations in line with the live database and the code:
 * - users.role_id is numeric (it references roles.id); the original migration made it a string
 * - visitor_guests.email is optional on the kiosk form, so the column must allow NULL
 * - new employees are active by default
 *
 * Safe to run on a database that already has these definitions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->change();
        });

        Schema::table('visitor_guests', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->tinyInteger('status')->default(1)->change();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->tinyInteger('status')->default(null)->change();
        });
    }
};
