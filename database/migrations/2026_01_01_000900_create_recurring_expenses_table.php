<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('recurring_expenses')) {
            Schema::create('recurring_expenses', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('cash_account_id')->nullable()->constrained()->nullOnDelete();
                $table->decimal('amount', 18, 2);
                $table->string('frequency', 12)->default('monthly');
                $table->unsignedTinyInteger('day_of_month')->default(1);
                $table->date('next_run_date');
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_expenses');
    }
};
