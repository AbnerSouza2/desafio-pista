<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicoes', function (Blueprint $table) {
            $table->foreignId('medicao_anterior_id')->nullable()->unique()->constrained('medicoes');
        });
    }

    public function down(): void
    {
        Schema::table('medicoes', function (Blueprint $table) {
            $table->dropForeign(['medicao_anterior_id']);
            $table->dropUnique(['medicao_anterior_id']);
            $table->dropColumn('medicao_anterior_id');
        });
    }
};
