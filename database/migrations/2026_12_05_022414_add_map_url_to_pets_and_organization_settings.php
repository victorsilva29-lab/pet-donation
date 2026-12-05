<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table): void {
            $table->text('map_url')->nullable();
        });

        Schema::table('organization_settings', function (Blueprint $table): void {
            $table->text('map_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table): void {
            $table->dropColumn('map_url');
        });

        Schema::table('organization_settings', function (Blueprint $table): void {
            $table->dropColumn('map_url');
        });
    }
};
