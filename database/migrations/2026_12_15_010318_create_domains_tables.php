<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tld_prices', function (Blueprint $table) {
            $table->id();
            $table->string('tld')->unique(); // e.g. "com", "com.bd"
            $table->decimal('register_price', 12, 2);
            $table->decimal('renew_price', 12, 2);
            $table->decimal('transfer_price', 12, 2)->nullable();
            $table->boolean('auto_register')->default(true); // false = admin registers by hand (e.g. .bd)
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('domain')->index();
            $table->string('status')->default('pending'); // pending | active | expired | cancelled | failed
            $table->unsignedSmallInteger('years')->default(1);
            $table->decimal('recurring_amount', 12, 2);
            $table->date('registration_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->boolean('auto_renew')->default(true);
            $table->boolean('auto_register')->default(true);
            $table->json('nameservers')->nullable();
            $table->string('registrar')->nullable();
            $table->string('registrar_order_id')->nullable();
            $table->text('registrar_log')->nullable();
            $table->timestamps();
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->foreignId('domain_id')->nullable()->after('service_id')->constrained()->nullOnDelete();
            $table->string('domain_action')->nullable()->after('domain_id'); // register | renew
            $table->unsignedSmallInteger('domain_years')->nullable()->after('domain_action');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('domain_id');
            $table->dropColumn(['domain_action', 'domain_years']);
        });
        Schema::dropIfExists('domains');
        Schema::dropIfExists('tld_prices');
    }
};
