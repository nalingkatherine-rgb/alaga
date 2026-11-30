<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });
        Schema::create('items', function (Blueprint $t) {
            $t->id();
            $t->string('item_code')->unique();
            $t->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name');
            $t->string('brand')->nullable();
            $t->string('unit', 60);
            $t->unsignedInteger('low_stock_threshold')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['name', 'is_active']);
        });
        Schema::create('batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $t->foreignId('bhs_station_id')->constrained('bhs_stations')->cascadeOnDelete();
            $t->string('batch_number')->nullable();
            $t->date('expiry_date')->nullable();
            $t->date('date_received');
            $t->string('source')->nullable();
            $t->unsignedInteger('quantity_received');
            $t->unsignedInteger('quantity_remaining');
            $t->timestamps();
            $t->index(['bhs_station_id', 'expiry_date']);
        });
        Schema::create('stock_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained('batches')->nullOnDelete();
            $t->foreignId('bhs_station_id')->constrained('bhs_stations')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            // 'adjustment' added to the paper's receipt/issue so expired or damaged
            // stock removal can be recorded with a reason (Section 4.2.1, Module 2).
            $t->enum('transaction_type', ['receipt', 'issue', 'adjustment']);
            $t->unsignedInteger('quantity');
            $t->date('transaction_date');
            $t->string('source')->nullable();
            $t->string('approved_by')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['bhs_station_id', 'transaction_date']);
        });
        Schema::create('assets', function (Blueprint $t) {
            $t->id();
            $t->string('asset_code')->unique();
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('asset_category')->nullable();
            $t->foreignId('bhs_station_id')->constrained('bhs_stations')->cascadeOnDelete();
            $t->string('location')->nullable();
            $t->string('custodian')->nullable();
            $t->enum('condition', ['good', 'fair', 'needs_repair', 'unserviceable'])->default('good');
            $t->enum('status', ['active', 'under_repair', 'retired'])->default('active');
            $t->timestamps();
            $t->index(['bhs_station_id', 'status']);
        });
        Schema::create('asset_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $t->string('from_location')->nullable();
            $t->string('to_location')->nullable();
            $t->string('from_custodian')->nullable();
            $t->string('to_custodian')->nullable();
            $t->string('old_condition')->nullable();
            $t->string('new_condition')->nullable();
            $t->foreignId('moved_by')->constrained('users')->restrictOnDelete();
            $t->timestamp('moved_at');
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key')->unique();
            $t->text('setting_value');
            $t->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['system_settings', 'asset_movements', 'assets', 'stock_transactions', 'batches', 'items', 'categories'] as $n) {
            Schema::dropIfExists($n);
        }
    }
};
