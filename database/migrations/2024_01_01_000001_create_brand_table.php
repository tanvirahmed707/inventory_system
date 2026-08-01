<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('name', 50);
            $table->dateTime('entry_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand');
    }
};
