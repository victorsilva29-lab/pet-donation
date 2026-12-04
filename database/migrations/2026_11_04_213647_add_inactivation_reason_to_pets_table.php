<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Aplica as alterações do banco de dados.
     */
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->text('inactivation_reason')->nullable();
        });
    }

    /**
     * Desfaz as alterações do banco de dados.
     */
    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn('inactivation_reason');
        });
    }
};
