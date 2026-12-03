<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pets', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('species', 50);
            $table->string('age', 50);
            $table->string('size', 20);
            $table->string('sex', 30);
            $table->text('description');
            $table->string('status')->default('available');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('pets'); }
};
