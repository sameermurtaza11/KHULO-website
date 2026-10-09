<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('type', 20)->default('custom'); // custom | sample_kit
            $t->string('category')->nullable();
            $t->string('illustration', 20)->default('mailer'); // mailer|bag|paper|pizza|sticker|card
            $t->string('short_description')->nullable();
            $t->text('description')->nullable();
            $t->string('image')->nullable();
            $t->json('gallery')->nullable();
            $t->json('specs')->nullable();      // [{label, value, tip}]
            $t->json('use_cases')->nullable();  // [string]
            $t->text('artwork_guide')->nullable();
            $t->json('qty_options')->nullable(); // [100,250,500,1000]
            $t->unsignedInteger('moq')->default(50);
            $t->string('dimension_mode', 4)->default('lwh'); // lwh | lw
            $t->boolean('allow_custom_size')->default(true);
            $t->json('custom_limits')->nullable(); // {"l":[min,max],"w":[..],"h":[..]}
            $t->boolean('allow_rush')->default(true);
            $t->decimal('from_price', 10, 2)->nullable();
            $t->string('meta_title')->nullable();
            $t->string('meta_description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('product_sizes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('label');
            $t->unsignedInteger('length');
            $t->unsignedInteger('width');
            $t->unsignedInteger('height')->nullable();
            $t->boolean('is_default')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('product_materials', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('swatch', 9)->default('#C8935A');
            $t->string('spec')->nullable();
            $t->boolean('is_default')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('base_prices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_size_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_material_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('qty_min');
            $t->decimal('price', 10, 2);
            $t->decimal('cost', 10, 2)->default(0);
            $t->timestamps();
            $t->unique(['product_size_id', 'product_material_id', 'qty_min'], 'base_price_unique');
        });

        Schema::create('print_addons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20); // none | one_colour | full_colour | inside
            $t->unsignedInteger('qty_min');
            $t->decimal('price', 10, 2)->default(0);
            $t->decimal('cost', 10, 2)->default(0);
            $t->timestamps();
            $t->unique(['product_id', 'type', 'qty_min']);
        });

        Schema::create('finish_addons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20); // none | matt | gloss
            $t->unsignedInteger('qty_min');
            $t->decimal('price', 10, 2)->default(0);
            $t->decimal('cost', 10, 2)->default(0);
            $t->timestamps();
            $t->unique(['product_id', 'type', 'qty_min']);
        });

        Schema::create('die_charges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_size_id')->nullable()->constrained()->cascadeOnDelete(); // null = custom size
            $t->decimal('amount', 10, 2)->default(0);
            $t->decimal('cost', 10, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('addons', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('description')->nullable();
            $t->decimal('price', 10, 2)->default(0);
            $t->decimal('cost', 10, 2)->default(0);
            $t->boolean('per_unit')->default(true); // price x qty vs flat
            $t->json('product_ids')->nullable();    // null = all products
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('delivery_rates', function (Blueprint $t) {
            $t->id();
            $t->string('city');
            $t->string('slug')->unique();
            $t->decimal('fee', 10, 2)->default(0);
            $t->decimal('free_over', 10, 2)->nullable();
            $t->unsignedTinyInteger('eta_min')->default(2);
            $t->unsignedTinyInteger('eta_max')->default(4);
            $t->boolean('same_day')->default(false);
            $t->string('headline')->nullable();
            $t->text('local_info')->nullable();
            $t->string('meta_title')->nullable();
            $t->string('meta_description')->nullable();
            $t->boolean('has_page')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['delivery_rates', 'addons', 'die_charges', 'finish_addons', 'print_addons', 'base_prices', 'product_materials', 'product_sizes', 'products'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
