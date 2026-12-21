<?php

use App\Models\Medicao;

it('recalcula o status das medições antigas pela faixa de aprovação', function (float $temperatura, string $gravado, string $esperado) {
    $medicao = Medicao::factory()->create(['temperatura' => $temperatura, 'status' => $gravado]);

    $migration = require database_path('migrations/2026_12_21_000000_recalcula_status_das_medicoes.php');
    $migration->up();

    expect($medicao->fresh()->status)->toBe($esperado);
})->with([
    'mínimo gravado errado' => [150.0, 'reprovado', 'aprovado'],
    'máximo gravado errado' => [170.0, 'reprovado', 'aprovado'],
    'abaixo da faixa continua reprovada' => [149.9, 'reprovado', 'reprovado'],
    'acima da faixa continua reprovada' => [170.1, 'reprovado', 'reprovado'],
]);
