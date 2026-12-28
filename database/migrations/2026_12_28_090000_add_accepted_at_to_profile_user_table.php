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
        Schema::table('profile_user', static function (Blueprint $table): void {
            $table->timestamp('accepted_at')->nullable()->after('profile_id');
        });

        // People who already follow could already open followers-only entries, so they stay followers.
        DB::table('profile_user')->update(['accepted_at' => now()]);
    }

    public function down(): void
    {
        // Without the column every row is a follower, so requests nobody accepted have to go.
        DB::table('profile_user')->whereNull('accepted_at')->delete();

        Schema::table('profile_user', static function (Blueprint $table): void {
            $table->dropColumn('accepted_at');
        });
    }
};
