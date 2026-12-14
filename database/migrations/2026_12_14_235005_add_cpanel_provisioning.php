<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('hostname');
            $table->unsignedInteger('port')->default(2087);
            $table->string('username')->default('root');
            $table->text('api_token');
            $table->boolean('verify_ssl')->default(true);
            $table->string('nameserver1')->nullable();
            $table->string('nameserver2')->nullable();
            $table->unsignedInteger('max_accounts')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('module')->default('none')->after('type');
            $table->foreignId('server_id')->nullable()->after('module')->constrained()->nullOnDelete();
            $table->string('package_name')->nullable()->after('server_id');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->foreignId('server_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->string('username')->nullable()->after('domain');
            $table->text('password')->nullable()->after('username');
            $table->text('provision_log')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropConstrainedForeignId('server_id');
            $table->dropColumn(['username', 'password', 'provision_log']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('server_id');
            $table->dropColumn(['module', 'package_name']);
        });
        Schema::dropIfExists('servers');
    }
};
