<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained();
            $table->unsignedInteger('version_number');     // 1, 2, 3...
            $table->string('supplier');
            $table->text('description');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price_sen');  // RM5.50 is stored as 550
            $table->unsignedBigInteger('total_sen');       // calculated on the server
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            // There can never be two "v2" rows for the same invoice
            $table->unique(['invoice_id', 'version_number']);
        });

        // Allows only one active version for each invoice.
        DB::statement("
            CREATE UNIQUE INDEX invoice_versions_one_open_per_invoice
            ON invoice_versions (invoice_id)
            WHERE status IN ('draft', 'awaiting_team_lead', 'awaiting_finance')
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_versions');
    }
};
