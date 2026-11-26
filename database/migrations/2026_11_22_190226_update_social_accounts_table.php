<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\JoinClause;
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
        $duplicateIds = DB::table('social_accounts as duplicate')
            ->join('social_accounts as original', fn(JoinClause $join): JoinClause => $join
                ->on('duplicate.provider_name', '=', 'original.provider_name')
                ->on('duplicate.provider_user_id', '=', 'original.provider_user_id')
                ->on('duplicate.id', '>', 'original.id'))
            ->distinct()
            ->pluck('duplicate.id');

        DB::table('social_accounts')->whereIn('id', $duplicateIds)->delete();

        Schema::table('social_accounts', function (Blueprint $table): void {
            $table->unique(['provider_name', 'provider_user_id']);
            $table->string('email')->nullable()->after('provider_user_id');
            $table->timestamp('last_used_at')->nullable()->after('email');
            $table->dropColumn(['refresh_token', 'token_expires_at']);
        });
    }
};
