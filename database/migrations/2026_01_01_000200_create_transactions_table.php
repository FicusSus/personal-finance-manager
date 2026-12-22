<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('type', 10);
            $table->bigInteger('amount_cents');
            $table->string('description')->nullable();
            $table->date('occurred_on');
            $table->timestamps();

            $table->index(['user_id', 'occurred_on', 'id']);
            $table->index(['category_id', 'occurred_on']);
        });

        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_type_check CHECK (type IN ('income', 'expense'))");
        DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_amount_check CHECK (amount_cents > 0)');

        // The composite key makes it impossible to store a transaction whose category
        // belongs to another user or has a different type. Deleting a category keeps
        // its transactions and only clears category_id.
        DB::statement(<<<'SQL'
            ALTER TABLE transactions
            ADD CONSTRAINT transactions_category_foreign
            FOREIGN KEY (category_id, user_id, type)
            REFERENCES categories (id, user_id, type)
            ON DELETE SET NULL (category_id)
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
