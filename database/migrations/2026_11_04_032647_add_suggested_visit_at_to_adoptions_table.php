<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('adoptions', function (Blueprint $table): void {
            $table->dateTime('suggested_visit_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('adoptions', function (Blueprint $table): void {
            $table->dropColumn('suggested_visit_at');
        });
    }
};
