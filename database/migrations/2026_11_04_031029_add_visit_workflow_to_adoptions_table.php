<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('adoptions', function (Blueprint $table): void {
            $table->dateTime('visit_scheduled_at')->nullable();
            $table->string('visit_location', 500)->nullable();
            $table->dateTime('visited_at')->nullable();
            $table->dateTime('terms_signed_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->dateTime('finalized_at')->nullable();
        });
        DB::table('adoptions')->whereIn('status', ['approved', 'rejected'])->update(['finalized_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('adoptions', function (Blueprint $table): void {
            $table->dropColumn(['visit_scheduled_at', 'visit_location', 'visited_at', 'terms_signed_at', 'delivered_at', 'finalized_at']);
        });
    }
};
