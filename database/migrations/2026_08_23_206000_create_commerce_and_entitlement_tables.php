<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('features', function (Blueprint $table) {
            $table->id();
            $table->string('key', 120)->unique();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->string('value_type', 20)->default('boolean');
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 60)->unique();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->text('short_description')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft');
            $table->string('duration_type', 20);
            $table->unsignedInteger('duration_value')->nullable();
            $table->timestampTz('fixed_end_at')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
            $table->index(['status', 'display_order']);
        });

        Schema::create('plan_prices', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->char('currency', 3)->default('IDR');
            $table->unsignedBigInteger('amount_minor');
            $table->unsignedBigInteger('original_amount_minor')->nullable();
            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['plan_id', 'status', 'currency', 'starts_at', 'ends_at'], 'plan_prices_resolution_index');
        });

        Schema::create('plan_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained('features')->restrictOnDelete();
            $table->jsonb('value')->default(DB::raw("'true'::jsonb"));
            $table->string('public_label', 180)->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->unique(['plan_id', 'feature_id']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 30)->default('pending');
            $table->char('currency', 3);
            $table->unsignedBigInteger('subtotal_minor');
            $table->unsignedBigInteger('discount_minor')->default(0);
            $table->unsignedBigInteger('total_minor');
            $table->jsonb('plan_snapshot');
            $table->string('idempotency_key', 100)->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['user_id', 'status', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('item_type', 40);
            $table->unsignedBigInteger('item_id')->nullable();
            $table->string('name_snapshot', 180);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_amount_minor');
            $table->unsignedBigInteger('total_amount_minor');
            $table->jsonb('metadata')->nullable();
            $table->timestamps();
            $table->index(['item_type', 'item_id']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->string('provider', 40);
            $table->string('provider_payment_id', 160)->nullable();
            $table->string('status', 30)->default('pending');
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('checkout_reference', 200)->nullable();
            $table->jsonb('provider_metadata')->nullable();
            $table->timestampTz('authorized_at')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->timestampTz('failed_at')->nullable();
            $table->unsignedBigInteger('refunded_minor')->default(0);
            $table->timestamps();
            $table->unique(['provider', 'provider_payment_id']);
            $table->index(['order_id', 'status']);
        });

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40);
            $table->string('provider_event_id', 180);
            $table->string('status', 20)->default('received');
            $table->char('payload_hash', 64);
            $table->jsonb('safe_metadata')->nullable();
            $table->timestampTz('received_at');
            $table->timestampTz('processed_at')->nullable();
            $table->string('error_code', 80)->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_event_id']);
            $table->index(['status', 'received_at']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('plan_id')->constrained('plans')->restrictOnDelete();
            $table->foreignId('source_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at')->nullable();
            $table->timestampTz('activated_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            $table->string('revocation_reason', 500)->nullable();
            $table->unsignedInteger('entitlement_snapshot_version')->default(1);
            $table->timestamps();
            $table->unique('source_order_id');
            $table->index(['user_id', 'status', 'ends_at']);
        });

        Schema::create('subscription_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->string('feature_key', 120);
            $table->jsonb('value')->default(DB::raw("'true'::jsonb"));
            $table->foreignId('source_plan_feature_id')->nullable()->constrained('plan_features')->nullOnDelete();
            $table->unsignedInteger('snapshot_version')->default(1);
            $table->timestamps();
            $table->unique(['subscription_id', 'feature_key']);
            $table->index('feature_key');
        });

        Schema::create('entitlement_grants', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('feature_key', 120);
            $table->jsonb('value')->default(DB::raw("'true'::jsonb"));
            $table->string('status', 20)->default('active');
            $table->string('source', 40);
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at')->nullable();
            $table->text('reason');
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status', 'starts_at', 'ends_at'], 'entitlement_grants_resolution_index');
            $table->index(['feature_key', 'status']);
        });

        Schema::create('commerce_audit_events', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->string('entity_type', 80);
            $table->ulid('entity_public_id');
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->ulid('request_id')->nullable();
            $table->timestampTz('created_at');
            $table->index(['entity_type', 'entity_public_id', 'created_at'], 'commerce_audit_entity_index');
            $table->index(['actor_user_id', 'created_at']);
            $table->index(['action', 'created_at']);
        });

        DB::statement("ALTER TABLE features ADD CONSTRAINT features_value_type_check CHECK (value_type IN ('boolean','integer','string','json'))");
        DB::statement("ALTER TABLE features ADD CONSTRAINT features_status_check CHECK (status IN ('active','inactive'))");
        DB::statement("ALTER TABLE plans ADD CONSTRAINT plans_status_check CHECK (status IN ('draft','active','archived'))");
        DB::statement("ALTER TABLE plans ADD CONSTRAINT plans_duration_check CHECK ((duration_type IN ('days','months') AND duration_value IS NOT NULL AND fixed_end_at IS NULL) OR (duration_type = 'fixed_end' AND duration_value IS NULL AND fixed_end_at IS NOT NULL))");
        DB::statement("ALTER TABLE plan_prices ADD CONSTRAINT plan_prices_status_check CHECK (status IN ('draft','active','retired'))");
        DB::statement('ALTER TABLE plan_prices ADD CONSTRAINT plan_prices_amount_check CHECK (amount_minor >= 0 AND (original_amount_minor IS NULL OR original_amount_minor >= amount_minor) AND (ends_at IS NULL OR starts_at IS NULL OR ends_at > starts_at))');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN ('pending','paid','failed','expired','cancelled','refunded','partially_refunded'))");
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_amount_check CHECK (subtotal_minor >= 0 AND discount_minor >= 0 AND total_minor >= 0 AND total_minor = subtotal_minor - discount_minor)');
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_amount_check CHECK (quantity > 0 AND unit_amount_minor >= 0 AND total_amount_minor = unit_amount_minor * quantity)');
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_status_check CHECK (status IN ('pending','authorized','paid','failed','expired','cancelled','refunded','partially_refunded'))");
        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_amount_check CHECK (amount_minor >= 0 AND refunded_minor >= 0 AND refunded_minor <= amount_minor)');
        DB::statement("ALTER TABLE payment_webhook_events ADD CONSTRAINT payment_webhook_events_status_check CHECK (status IN ('received','processed','ignored','failed'))");
        DB::statement("ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_status_check CHECK (status IN ('active','cancelled','expired','revoked'))");
        DB::statement('ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_period_check CHECK (ends_at IS NULL OR ends_at > starts_at)');
        DB::statement("ALTER TABLE entitlement_grants ADD CONSTRAINT entitlement_grants_status_check CHECK (status IN ('active','revoked','expired'))");
        DB::statement('ALTER TABLE entitlement_grants ADD CONSTRAINT entitlement_grants_period_check CHECK (ends_at IS NULL OR ends_at > starts_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('commerce_audit_events');
        Schema::dropIfExists('entitlement_grants');
        Schema::dropIfExists('subscription_entitlements');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('plan_features');
        Schema::dropIfExists('plan_prices');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('features');
    }
};
