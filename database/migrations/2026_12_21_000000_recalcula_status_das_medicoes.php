<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('medicoes')->whereBetween('temperatura', [150, 170])->update(['status' => 'aprovado']);
        DB::table('medicoes')->whereNotBetween('temperatura', [150, 170])->update(['status' => 'reprovado']);
    }

    public function down(): void {}
};
