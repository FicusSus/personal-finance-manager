<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('month')->comment('First day of the budgeted month');
            $table->bigInteger('limit_cents');
            $table->smallInteger('alert_threshold')->default(80)->comment('Usage percentage that triggers a warning');
            $table->timestamps();

            $table->unique(['user_id', 'month']);
        });

        Schema::create('budget_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('limit_cents');
            $table->timestamps();

            $table->unique(['budget_id', 'category_id']);
        });

        DB::statement('ALTER TABLE budgets ADD CONSTRAINT budgets_month_check CHECK (EXTRACT(DAY FROM month) = 1)');
        DB::statement('ALTER TABLE budgets ADD CONSTRAINT budgets_limit_check CHECK (limit_cents > 0)');
        DB::statement('ALTER TABLE budgets ADD CONSTRAINT budgets_threshold_check CHECK (alert_threshold BETWEEN 1 AND 100)');
        DB::statement('ALTER TABLE budget_limits ADD CONSTRAINT budget_limits_limit_check CHECK (limit_cents > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_limits');
        Schema::dropIfExists('budgets');
    }
};
