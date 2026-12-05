<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table): void {
            $table->string('address_street', 180)->nullable();
            $table->string('address_number', 30)->nullable();
            $table->string('address_neighborhood', 120)->nullable();
            $table->string('address_complement', 120)->nullable();
            $table->string('address_postal_code', 9)->nullable();
        });

        Schema::table('organization_settings', function (Blueprint $table): void {
            $table->string('address_street', 180)->nullable();
            $table->string('address_number', 30)->nullable();
            $table->string('address_neighborhood', 120)->nullable();
            $table->string('address_complement', 120)->nullable();
            $table->string('address_city', 120)->nullable();
            $table->string('address_state', 2)->nullable();
            $table->string('address_postal_code', 9)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table): void {
            $table->dropColumn(['address_street', 'address_number', 'address_neighborhood', 'address_complement', 'address_postal_code']);
        });

        Schema::table('organization_settings', function (Blueprint $table): void {
            $table->dropColumn(['address_street', 'address_number', 'address_neighborhood', 'address_complement', 'address_city', 'address_state', 'address_postal_code']);
        });
    }
};
