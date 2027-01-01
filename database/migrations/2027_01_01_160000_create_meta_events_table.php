<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Events waiting to go to Meta's Conversions API, and a short history of those that went.
        Schema::create('meta_events', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('event_id', 64); // the same as in the browser, so that Meta counts the event once
            $table->json('payload')->nullable(); // emptied once the event is sent
            $table->string('status', 10)->default('pending')->index(); // pending, sent or failed
            $table->string('error', 500)->nullable();
            $table->timestamp('created_at')->nullable()->index();
            $table->timestamp('sent_at')->nullable();
            $table->unique(['name', 'event_id']);
        });

        // Who ordered online, for the Purchase event when the invoice is paid, which can be days later.
        Schema::table('invoices', function (Blueprint $table) {
            $table->json('meta_visitor')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('meta_visitor');
        });
        Schema::dropIfExists('meta_events');
    }
};
