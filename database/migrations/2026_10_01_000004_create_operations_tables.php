<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone', 20)->unique();
            $t->string('email')->nullable()->index();
            $t->string('city')->nullable();
            $t->json('tags')->nullable();
            $t->string('credit_status', 20)->default('none'); // none | approved | blocked
            $t->text('notes')->nullable();
            $t->string('referral_code', 12)->nullable()->unique();
            $t->foreignId('referred_by_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('customer_addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('label')->nullable();
            $t->string('city');
            $t->text('address');
            $t->timestamps();
        });

        Schema::create('login_codes', function (Blueprint $t) {
            $t->id();
            $t->string('identifier')->index();
            $t->string('code_hash');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('contact_name')->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('email')->nullable();
            $t->string('city')->nullable();
            $t->string('specialties')->nullable();
            $t->unsignedTinyInteger('lead_time_days')->default(5);
            $t->text('quality_notes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code', 32)->unique();
            $t->string('type', 10)->default('fixed'); // fixed | percent
            $t->decimal('value', 10, 2);
            $t->decimal('min_order', 10, 2)->default(0);
            $t->unsignedInteger('max_uses')->default(1);
            $t->unsignedInteger('used_count')->default(0);
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('expires_at')->nullable();
            $t->string('source', 20)->default('manual'); // manual | sample_kit | referral
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('quotes', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 20)->unique();
            $t->string('token', 48)->unique();
            $t->string('source', 20)->default('configurator'); // configurator | rfq | admin
            $t->string('status', 20)->default('draft'); // draft|new|quoted|accepted|lost|expired
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name')->nullable();
            $t->string('phone', 20)->nullable();
            $t->string('email')->nullable();
            $t->string('city')->nullable();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('product_label')->nullable();
            $t->json('config')->nullable();
            $t->json('pricing')->nullable();
            $t->unsignedInteger('quantity')->nullable();
            $t->date('deadline')->nullable();
            $t->string('budget')->nullable();
            $t->text('notes')->nullable();
            $t->string('artwork_path')->nullable();
            $t->string('artwork_name')->nullable();
            $t->decimal('quoted_total', 12, 2)->nullable();
            $t->json('quote_lines')->nullable(); // [{description, qty, unit, total}]
            $t->text('admin_notes')->nullable();
            $t->date('valid_until')->nullable();
            $t->timestamp('accepted_at')->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->json('utm')->nullable();
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 20)->unique();
            $t->string('token', 48)->unique();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 20)->default('received')->index();
            $t->string('name');
            $t->string('phone', 20)->index();
            $t->string('email')->nullable();
            $t->string('city');
            $t->text('address');
            $t->text('notes')->nullable();
            $t->string('payment_method', 20);
            $t->decimal('items_total', 12, 2)->default(0);
            $t->decimal('die_total', 12, 2)->default(0);
            $t->decimal('addons_total', 12, 2)->default(0);
            $t->decimal('delivery_fee', 12, 2)->default(0);
            $t->decimal('discount_total', 12, 2)->default(0);
            $t->decimal('tax_total', 12, 2)->default(0);
            $t->decimal('total', 12, 2)->default(0);
            $t->unsignedTinyInteger('advance_percent')->default(0);
            $t->decimal('advance_required', 12, 2)->default(0);
            $t->decimal('paid_total', 12, 2)->default(0);
            $t->decimal('cost_total', 12, 2)->default(0);
            $t->string('coupon_code', 32)->nullable();
            $t->string('referral_code', 12)->nullable();
            $t->boolean('is_rush')->default(false);
            $t->boolean('has_custom_print')->default(true);
            $t->date('expected_ship_date')->nullable();
            $t->string('courier')->nullable();
            $t->string('tracking_no')->nullable();
            $t->string('tracking_url')->nullable();
            $t->timestamp('dispatched_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamp('reorder_reminded_at')->nullable();
            $t->text('internal_notes')->nullable();
            $t->json('utm')->nullable();
            $t->string('locale', 5)->default('en');
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('product_name');
            $t->json('config');
            $t->unsignedInteger('qty');
            $t->decimal('unit_price', 10, 2);
            $t->decimal('line_total', 12, 2);
            $t->decimal('die_charge', 12, 2)->default(0);
            $t->decimal('addons_total', 12, 2)->default(0);
            $t->decimal('cost_total', 12, 2)->default(0);
            $t->string('artwork_mode', 12)->default('later'); // upload | later
            $t->boolean('is_printed')->default(true);
            $t->boolean('is_sample_kit')->default(false);
            $t->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('status', 20);
            $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10)->default('advance'); // advance | balance | cod
            $t->string('method', 20);
            $t->decimal('amount', 12, 2);
            $t->string('txn_id')->nullable();
            $t->string('screenshot_path')->nullable();
            $t->string('status', 10)->default('pending'); // pending | verified | rejected
            $t->text('notes')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });

        Schema::create('artworks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('kind', 10)->default('customer'); // customer | proof
            $t->unsignedSmallInteger('version')->default(1);
            $t->string('path');
            $t->string('original_name');
            $t->string('mime', 100);
            $t->unsignedBigInteger('size');
            $t->string('status', 20)->default('pending'); // pending|approved|changes_requested|superseded
            $t->text('comment')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('proof_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('artwork_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 20); // sent | approved | changes_requested
            $t->text('comment')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 20)->unique();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $t->decimal('cost', 12, 2)->default(0);
            $t->string('status', 20)->default('draft'); // draft|sent|in_production|received|cancelled
            $t->date('expected_date')->nullable();
            $t->timestamp('received_at')->nullable();
            $t->text('notes')->nullable();
            $t->text('quality_notes')->nullable();
            $t->timestamps();
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->date('spent_on');
            $t->string('category', 40);
            $t->string('description')->nullable();
            $t->decimal('amount', 12, 2);
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedTinyInteger('rating');
            $t->string('title')->nullable();
            $t->text('body')->nullable();
            $t->string('name');
            $t->string('status', 10)->default('pending'); // pending | approved | rejected
            $t->timestamps();
        });

        Schema::create('message_templates', function (Blueprint $t) {
            $t->id();
            $t->string('key', 40)->unique();
            $t->string('name');
            $t->string('subject')->nullable();
            $t->text('email_body')->nullable();
            $t->text('whatsapp_body')->nullable();
            $t->boolean('auto_send')->default(true);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('notification_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
            $t->string('channel', 12); // email | whatsapp
            $t->string('template_key', 40)->nullable();
            $t->string('recipient')->nullable();
            $t->string('subject')->nullable();
            $t->text('body');
            $t->string('status', 12)->default('queued'); // queued | sent | failed | link
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('event', 20);
            $t->string('auditable_type');
            $t->unsignedBigInteger('auditable_id')->nullable();
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['auditable_type', 'auditable_id']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'notification_logs', 'message_templates', 'reviews', 'expenses', 'purchase_orders', 'proof_events', 'artworks', 'payments', 'order_status_histories', 'order_items', 'orders', 'quotes', 'coupons', 'suppliers', 'login_codes', 'customer_addresses', 'customers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
