<?php

declare(strict_types=1);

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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('password')->nullable()->change();
            $table->timestamp('password_verified_at')->nullable()->after('password');
        });

        // Users without links registered with a password
        DB::table('users')
            ->whereNotIn('id', DB::table('social_accounts')->select('user_id'))
            ->update(['password_verified_at' => DB::raw('created_at')]);
    }
};
