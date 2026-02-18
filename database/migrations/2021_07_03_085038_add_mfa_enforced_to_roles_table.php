<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->boolean('mfa_enforced')->nullable();
        });

        DB::table('roles')->update(['mfa_enforced' => false]);

        $driver = DB::getDriverName();
        $prefix = DB::getTablePrefix();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE {$prefix}roles MODIFY mfa_enforced TINYINT(1) NOT NULL");
        } elseif ($driver === 'pgsql') {
            DB::statement("ALTER TABLE {$prefix}roles ALTER COLUMN mfa_enforced SET NOT NULL");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('mfa_enforced');
        });
    }
};
