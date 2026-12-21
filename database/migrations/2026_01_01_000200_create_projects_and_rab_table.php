<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 24)->default('subkontraktor');
            $table->string('pic_name')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('npwp', 32)->nullable();
            $table->string('category')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->string('procurement_type', 16);
            $table->string('title');
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('agent_name')->nullable();
            $table->string('location')->nullable();
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->string('scope_area')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('rab_total', 18, 2)->default(0);
            $table->decimal('hpp_total', 18, 2)->default(0);
            $table->decimal('fee_percent', 5, 2)->default(3);
            $table->decimal('margin_percent', 5, 2)->default(3);
            $table->string('status', 16)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['outlet_id', 'procurement_type']);
            $table->index('status');
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 24)->default('vendor');
            $table->string('title');
            $table->decimal('total_value', 18, 2)->default(0);
            $table->decimal('fee_percent', 5, 2)->default(0);
            $table->string('status', 16)->default('draft');
            $table->date('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('contract_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->string('name');
            $table->decimal('percent', 5, 2);
            $table->decimal('amount', 18, 2);
            $table->timestamps();
        });

        Schema::create('rab_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16)->default('rab');
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_approved')->default(false);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('total_value', 18, 2)->default(0);
            $table->decimal('fee_percent', 5, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['project_id', 'kind']);
        });

        Schema::create('rab_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rab_version_id')->constrained()->cascadeOnDelete();
            $table->string('code', 4);
            $table->string('name');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('rab_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rab_category_id')->constrained()->cascadeOnDelete();
            $table->string('no', 8)->nullable();
            $table->string('name');
            $table->string('spec')->nullable();
            $table->decimal('volume', 14, 2)->default(0);
            $table->string('unit', 24)->nullable();
            $table->decimal('unit_price', 18, 2)->default(0);
            $table->decimal('total_price', 18, 2)->default(0);
            $table->decimal('weight_percent', 8, 4)->default(0);
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('hpp_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('no', 8)->nullable();
            $table->string('name');
            $table->string('spec')->nullable();
            $table->decimal('qty', 14, 2)->default(0);
            $table->string('unit', 24)->nullable();
            $table->decimal('unit_cost', 18, 2)->default(0);
            $table->decimal('total_cost', 18, 2)->default(0);
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('progress_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rab_item_id')->constrained()->cascadeOnDelete();
            $table->decimal('percent', 5, 2)->default(0);
            $table->string('note')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reported_at')->nullable();
            $table->timestamps();
            $table->index(['rab_item_id', 'reported_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_entries');
        Schema::dropIfExists('hpp_items');
        Schema::dropIfExists('rab_items');
        Schema::dropIfExists('rab_categories');
        Schema::dropIfExists('rab_versions');
        Schema::dropIfExists('contract_terms');
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('vendors');
    }
};
