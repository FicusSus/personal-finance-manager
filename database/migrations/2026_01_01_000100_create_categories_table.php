<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('type', 10);
            $table->char('color', 7);
            $table->string('icon', 40);
            $table->timestamps();

            // Target of the composite foreign key on transactions.
            $table->unique(['id', 'user_id', 'type']);
        });

        DB::statement("ALTER TABLE categories ADD CONSTRAINT categories_type_check CHECK (type IN ('income', 'expense'))");
        DB::statement('CREATE UNIQUE INDEX categories_user_type_name_unique ON categories (user_id, type, lower(name))');
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
