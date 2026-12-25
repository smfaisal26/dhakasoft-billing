<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('sms_role', 10)->default('client'); // client | reseller
            $table->foreignId('sms_parent_id')->nullable()->constrained('users')->nullOnDelete(); // the reseller who owns this account
            $table->unsignedBigInteger('sms_balance')->default(0); // SMS credits
            $table->boolean('sms_active')->default(true);
            $table->string('sms_api_key_hash', 64)->nullable()->unique();
            $table->string('sms_api_key_hint', 10)->nullable();
        });

        Schema::create('sms_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('driver', 20); // bulksmsbd | alpha | custom | test
            $table->text('config')->nullable(); // encrypted JSON
            $table->string('default_sender', 20)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('active')->default(true);
            $table->string('paused_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('sms_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('audience', 10)->default('client'); // client | reseller
            $table->unsignedInteger('credits');
            $table->decimal('price', 12, 2);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('sms_sender_ids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gateway_id')->nullable()->constrained('sms_gateways')->nullOnDelete();
            $table->string('sender', 20);
            $table->string('purpose', 500)->nullable();
            $table->string('status', 10)->default('pending'); // pending | approved | rejected
            $table->string('admin_note')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'sender']);
        });

        Schema::create('sms_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamps();
        });

        Schema::create('sms_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('sms_groups')->cascadeOnDelete();
            $table->string('name', 100)->nullable();
            $table->string('phone', 15);
            $table->timestamps();
            $table->unique(['group_id', 'phone']);
        });

        Schema::create('sms_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('sms_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gateway_id')->nullable()->constrained('sms_gateways')->nullOnDelete();
            $table->string('token', 64)->nullable(); // stops a double click from sending twice
            $table->string('name', 100);
            $table->string('sender', 20)->nullable();
            $table->string('type', 15)->default('transactional'); // transactional | promotional
            $table->string('source', 5)->default('web'); // web | api
            $table->text('message');
            $table->string('status', 10)->default('pending'); // pending | sending | completed | cancelled
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('credits')->default(0);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'token']);
            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('sms_campaigns')->cascadeOnDelete();
            $table->string('phone', 15);
            $table->text('body');
            $table->unsignedSmallInteger('parts');
            $table->unsignedSmallInteger('credits');
            $table->string('status', 10)->default('queued'); // queued | sending | sent | failed | unknown | cancelled
            $table->string('reference', 100)->nullable();
            $table->string('error')->nullable();
            $table->timestamp('attempted_at')->nullable();
            $table->index(['campaign_id', 'status']);
            $table->index(['status', 'attempted_at']);
        });

        Schema::create('sms_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 15); // purchase | send | refund | transfer | adjust
            $table->bigInteger('credits'); // negative when credits leave the account
            $table->unsignedBigInteger('balance_after');
            $table->string('description');
            $table->foreignId('campaign_id')->nullable()->constrained('sms_campaigns')->nullOnDelete();
            $table->foreignId('invoice_item_id')->nullable()->unique()->constrained('invoice_items')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sms_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete(); // null = blocked for everyone
            $table->string('phone', 15)->index();
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->foreignId('sms_package_id')->nullable()->constrained('sms_packages')->nullOnDelete();
            $table->unsignedInteger('sms_credits')->nullable(); // credits promised at the time of the order
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sms_package_id');
            $table->dropColumn('sms_credits');
        });
        foreach (['sms_blocks', 'sms_transactions', 'sms_messages', 'sms_campaigns', 'sms_templates', 'sms_contacts', 'sms_groups', 'sms_sender_ids', 'sms_packages', 'sms_gateways'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sms_parent_id');
            $table->dropUnique(['sms_api_key_hash']);
            $table->dropColumn(['sms_role', 'sms_balance', 'sms_active', 'sms_api_key_hash', 'sms_api_key_hint']);
        });
    }
};
