<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
                $table->foreignId('term_id')->nullable()->constrained('contract_terms')->nullOnDelete();
                $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
                $table->date('date');
                $table->decimal('amount', 18, 2);
                $table->string('direction', 8)->default('out');
                $table->string('reference', 64)->nullable();
                $table->string('note')->nullable();
                $table->timestamps();
                $table->index(['contract_id', 'date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
