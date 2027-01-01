<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('free_items', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index(); // service or download
            $table->string('title', 150);
            $table->string('description', 500)->nullable();
            $table->string('file')->nullable(); // path on the "local" disk, for a download
            $table->string('file_name')->nullable(); // the name that visitors save it under
            $table->unsignedBigInteger('file_size')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('free_items');
    }
};
