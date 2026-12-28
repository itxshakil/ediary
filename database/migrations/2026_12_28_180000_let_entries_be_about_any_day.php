<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A MySQL timestamp starts in 1970, and an earlier day was saved as 0000-00-00. A datetime holds any
 * day. The times already there stay as the app reads them.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->change(fn (Blueprint $table) => $table->dateTime('created_at')->nullable()->change());
    }

    /**
     * Days before 1970 are lost on the way back.
     */
    public function down(): void
    {
        $this->change(fn (Blueprint $table) => $table->timestamp('created_at')->nullable()->change());
    }

    private function change(Closure $change): void
    {
        // SQLite has one type for both.
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('diaries', $change);
        }
    }
};
