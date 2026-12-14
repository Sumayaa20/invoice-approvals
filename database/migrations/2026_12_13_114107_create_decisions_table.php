<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_version_id')->constrained();
            $table->foreignId('user_id')->constrained();
            // Stores  type of action taken on invoice version.
            $table->string('action');
            $table->text('reason')->nullable(); // required when returning
            $table->timestamp('created_at')->useCurrent();

            // Prevents duplicate actions per version.
            $table->unique(['invoice_version_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('decisions');
    }
};
