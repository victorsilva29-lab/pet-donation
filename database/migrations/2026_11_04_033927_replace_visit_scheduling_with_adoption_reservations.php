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
            $table->dateTime('reserved_at')->nullable();
            $table->dateTime('reservation_expires_at')->nullable();
            $table->string('pickup_location', 500)->nullable();
            $table->index(['status', 'reservation_expires_at']);
            $table->dropColumn(['suggested_visit_at', 'visit_scheduled_at', 'visit_location', 'visited_at']);
        });
        DB::table('adoptions')->whereIn('status', ['under_review', 'visit_scheduled', 'visit_completed'])->update(['status' => 'pending']);
    }

    public function down(): void
    {
        throw new RuntimeException('A remoção dos dados de agendamento não pode ser desfeita. Restaure o backup anterior se precisar recuperar esses dados.');
    }
};
