<?php

use App\Models\Medicao;
use App\Models\Obra;
use App\Models\User;

beforeEach(function () {
    $this->usuario = User::factory()->create();
    $this->obra = Obra::factory()->create(['empresa_id' => $this->usuario->empresa_id]);
    $this->medicao = Medicao::factory()->create(['obra_id' => $this->obra->id, 'user_id' => $this->usuario->id]);
    $this->actingAs($this->usuario);
});

function dadosDaMedicao(int $obraId, array $dados = []): array
{
    return [
        'obra_id' => $obraId,
        'placa' => 'ABC1D23',
        'temperatura' => 160,
        'medido_em' => '2026-12-01 08:00',
        ...$dados,
    ];
}

it('responde 422 quando a alteração tem dado inválido', function (array $dados, string $campo) {
    $this->putJson("/api/medicoes/{$this->medicao->id}", $dados)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($campo);
})->with([
    'data em texto' => [['medido_em' => 'abc'], 'medido_em'],
    'placa vazia' => [['placa' => null], 'placa'],
    'temperatura vazia' => [['temperatura' => null], 'temperatura'],
    'obra em texto' => [['obra_id' => 'abc'], 'obra_id'],
]);

it('responde 404 ao mudar para uma obra que não existe', function () {
    $this->putJson("/api/medicoes/{$this->medicao->id}", ['obra_id' => 999])->assertNotFound();
});
