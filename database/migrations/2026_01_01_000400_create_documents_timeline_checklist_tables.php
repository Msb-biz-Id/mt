<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('kind', 8);
            $table->string('procurement_type', 16)->default('baru');
            $table->longText('body_html');
            $table->json('variables')->nullable();
            $table->text('header_html')->nullable();
            $table->text('footer_html')->nullable();
            $table->string('paper', 8)->default('a4');
            $table->string('orientation', 12)->default('portrait');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('spks', function (Blueprint $table) {
            $table->id();
            $table->string('number', 48)->unique();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('document_templates')->nullOnDelete();
            $table->string('title');
            $table->text('scope_of_work')->nullable();
            $table->decimal('total_value', 18, 2)->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->json('term_summary')->nullable();
            $table->json('content_snapshot')->nullable();
            $table->string('status', 16)->default('draft');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('signed_vendor_at')->nullable();
            $table->timestamp('signed_msc_at')->nullable();
            $table->string('signed_vendor_path')->nullable();
            $table->string('signed_msc_path')->nullable();
            $table->string('document_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['project_id', 'status']);
        });

        Schema::create('basts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 48)->unique();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('spk_id')->nullable()->constrained('spks')->nullOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('document_templates')->nullOnDelete();
            $table->string('title');
            $table->date('welfare_period_start')->nullable();
            $table->date('welfare_period_end')->nullable();
            $table->date('handover_date')->nullable();
            $table->json('content_summary')->nullable();
            $table->json('content_snapshot')->nullable();
            $table->string('status', 16)->default('draft');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('signed_vendor_at')->nullable();
            $table->timestamp('signed_msc_at')->nullable();
            $table->string('signed_vendor_path')->nullable();
            $table->string('signed_msc_path')->nullable();
            $table->string('document_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['project_id', 'status']);
        });

        Schema::create('timelines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 12)->default('aktif');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('timeline_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('timeline_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rab_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->date('start_date');
            $table->date('end_date');
            $table->date('actual_start')->nullable();
            $table->date('actual_end')->nullable();
            $table->decimal('weight_percent', 8, 2)->default(0);
            $table->decimal('progress_percent', 5, 2)->default(0);
            $table->foreignId('depends_on_item_id')->nullable()->constrained('timeline_items')->nullOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->date('inspection_date')->nullable();
            $table->string('inspector_name')->nullable();
            $table->string('status', 12)->default('draft');
            $table->timestamps();
        });

        Schema::create('checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checklist_id')->constrained()->cascadeOnDelete();
            $table->string('section', 64);
            $table->string('no', 8)->nullable();
            $table->string('name');
            $table->string('volume')->nullable();
            $table->string('result', 12)->nullable();
            $table->text('note')->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('project_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('aspect');
            $table->text('issue');
            $table->text('action')->nullable();
            $table->string('pic')->nullable();
            $table->string('status', 12)->default('open');
            $table->date('due_date')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('project_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'project_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_user');
        Schema::dropIfExists('project_issues');
        Schema::dropIfExists('checklist_items');
        Schema::dropIfExists('checklists');
        Schema::dropIfExists('timeline_items');
        Schema::dropIfExists('timelines');
        Schema::dropIfExists('basts');
        Schema::dropIfExists('spks');
        Schema::dropIfExists('document_templates');
    }
};
