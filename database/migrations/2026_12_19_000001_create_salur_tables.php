<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->uuid('demo_session_id')->unique();
            $table->string('title');
            $table->string('location');
            $table->string('status')->default('ACTIVE');
            $table->bigInteger('cash_balance')->default(0);
            $table->bigInteger('reserved_cash')->default(0);
            $table->integer('cash_revision')->default(1);
            $table->decimal('critical_threshold', 4, 2)->default(0.40);
            $table->decimal('surplus_threshold', 4, 2)->default(1.20);
            $table->boolean('is_demo')->default(true);
            $table->timestamp('last_active_at')->nullable();
            $table->timestamps();
        });

        Schema::create('catalog_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->string('name');
            $table->string('category')->default('Kebutuhan Dasar');
            $table->string('base_unit');
            $table->boolean('is_essential')->default(true);
            $table->bigInteger('default_est_price')->nullable();
            $table->json('aliases_json')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'name']);
        });

        Schema::create('poskos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->string('name');
            $table->string('address_label')->default('Area Simulasi');
            $table->double('latitude')->nullable();
            $table->double('longitude')->nullable();
            $table->integer('headcount_kk')->default(0);
            $table->string('vulnerable_groups')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'name']);
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('posko_id')->constrained('poskos')->cascadeOnDelete();
            $table->foreignId('catalog_item_id')->constrained('catalog_items')->cascadeOnDelete();
            $table->integer('target_qty')->default(0);
            $table->integer('verified_qty')->default(0);
            $table->integer('damaged_qty')->default(0);
            $table->integer('expired_qty')->default(0);
            $table->integer('reserved_qty')->default(0);
            $table->integer('pending_verify_qty')->default(0);
            $table->bigInteger('est_unit_price')->nullable();
            $table->integer('item_revision')->default(1);
            $table->timestamp('last_verified_at')->nullable();
            $table->string('last_verified_by')->nullable();
            $table->timestamps();

            $table->unique(['posko_id', 'catalog_item_id']);
        });

        Schema::create('donation_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->foreignId('posko_id')->nullable()->constrained('poskos')->nullOnDelete();
            $table->string('donor_name')->nullable();
            $table->string('type'); // GOODS | CASH
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->bigInteger('qty_or_amount');
            $table->integer('actual_received_qty')->nullable();
            $table->integer('damaged_on_arrival_qty')->default(0);
            $table->boolean('physical_checked')->default(false);
            $table->string('status'); // PLEDGED | RECEIVED | VERIFIED | CANCELLED
            $table->text('source_text')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['campaign_id', 'status']);
        });

        Schema::create('allocation_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->string('code');
            $table->bigInteger('total_suggested_cost')->default(0);
            $table->json('trace_events_json');
            $table->string('status')->default('PENDING_HITL'); // PENDING_HITL | IN_PROGRESS | COMPLETED
            $table->string('engine_mode')->default('FALLBACK_DETERMINISTIC'); // LLM_ORCHESTRATED | FALLBACK_DETERMINISTIC
            $table->timestamps();
        });

        Schema::create('allocation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('allocation_plans')->cascadeOnDelete();
            $table->foreignId('target_posko_id')->constrained('poskos')->cascadeOnDelete();
            $table->foreignId('catalog_item_id')->constrained('catalog_items')->cascadeOnDelete();
            $table->string('allocation_type'); // REDISTRIBUTION | CASH_PURCHASE | DONOR_REDIRECT | UNFUNDED
            $table->foreignId('source_posko_id')->nullable()->constrained('poskos')->nullOnDelete();
            $table->integer('suggested_qty')->default(0);
            $table->integer('approved_qty')->nullable();
            $table->integer('executed_qty')->nullable();
            $table->bigInteger('est_unit_price_snapshot')->nullable();
            $table->bigInteger('approved_unit_price')->nullable();
            $table->bigInteger('suggested_cost')->default(0);
            $table->bigInteger('reserved_cost')->default(0);
            $table->bigInteger('actual_cost')->nullable();
            $table->boolean('is_partial')->default(false);
            $table->boolean('is_modified')->default(false);
            $table->text('rationale');
            $table->string('decision')->default('PENDING'); // PENDING | APPROVED | REJECTED | STALE | CONFLICT | EXECUTED | CANCELLED | INFO_ONLY
            $table->text('decision_note')->nullable();
            $table->timestamps();

            $table->index(['plan_id', 'decision']);
        });

        Schema::create('transparency_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->integer('version_no');
            $table->text('narrative_md');
            $table->json('snapshot_json');
            $table->string('snapshot_hash', 64)->nullable();
            $table->string('status')->default('DRAFT'); // DRAFT | PUBLISHED | SUPERSEDED
            $table->string('approved_by')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('supersedes_report_id')->nullable()->constrained('transparency_reports')->nullOnDelete();
            $table->timestamps();

            $table->unique(['campaign_id', 'version_no']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->string('actor_role');
            $table->string('actor_id');
            $table->string('action_type');
            $table->string('entity_id')->nullable();
            $table->text('summary');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['campaign_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('transparency_reports');
        Schema::dropIfExists('allocation_items');
        Schema::dropIfExists('allocation_plans');
        Schema::dropIfExists('donation_entries');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('poskos');
        Schema::dropIfExists('catalog_items');
        Schema::dropIfExists('campaigns');
    }
};
