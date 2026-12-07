<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->foreignId('primary_service_category_id')
                ->nullable()
                ->constrained('service_categories')
                ->nullOnDelete();
            // A vitrine agora aceita serviços de diversas categorias.
            $table->text('public_services')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('primary_service_category_id');
            // Mantemos a coluna TEXT no rollback para não truncar serviços salvos.
        });
    }
};
