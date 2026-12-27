<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('price_once', 12, 2)->nullable()->after('price_yearly'); // recharge amount of a Bulk SMS package
            $table->decimal('sms_rate', 14, 4)->nullable(); // taka per SMS
            $table->boolean('sms_masking')->default(false);
            $table->string('sms_validity', 60)->nullable(); // shown to clients only, the balance does not expire
        });
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->string('sms_pack', 12)->nullable(); // masking | non-masking: the client gets the line's rate when paid
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn('sms_pack');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['price_once', 'sms_rate', 'sms_masking', 'sms_validity']);
        });
    }
};
