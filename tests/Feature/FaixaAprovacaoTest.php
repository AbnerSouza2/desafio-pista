<?php

use App\Models\Obra;
use App\Models\User;

it('aprova temperaturas dentro da faixa, incluindo os limites', function (float $temperatura, string $esperado) {
    $usuario = User::factory()->create();
    $obra = Obra::factory()->create(['empresa_id' => $usuario->empresa_id]);

    $this->actingAs($usuario)
        ->postJson('/api/medicoes', [
            'obra_id' => $obra->id,
            'placa' => 'ABC1D23',
            'temperatura' => $temperatura,
            'medido_em' => '2026-12-01 08:00',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', $esperado);
})->with([
    'logo abaixo do mínimo' => [149.9, 'reprovado'],
    'exatamente o mínimo'   => [150.0, 'aprovado'],
    'exatamente o máximo'   => [170.0, 'aprovado'],
    'logo acima do máximo'  => [170.1, 'reprovado'],
]);