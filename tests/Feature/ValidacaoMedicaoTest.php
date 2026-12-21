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

it('recusa temperatura inválida', function (mixed $temperatura) {
    $this->postJson('/api/medicoes', dadosDaMedicao($this->obra->id, ['temperatura' => $temperatura]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('temperatura');

    $this->putJson("/api/medicoes/{$this->medicao->id}", ['temperatura' => $temperatura])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('temperatura');

    expect(Medicao::count())->toBe(1)
        ->and($this->medicao->fresh()->temperatura)->toBe(160.0);
})->with([
    'texto' => 'abc',
    'negativa' => -0.1,
    'acima de 300' => 300.1,
    'duas casas decimais' => 160.55,
]);

it('aceita os limites da temperatura', function (int|float $temperatura) {
    $this->postJson('/api/medicoes', dadosDaMedicao($this->obra->id, ['temperatura' => $temperatura]))
        ->assertCreated();
})->with([0, 300, 160.5]);

it('recusa data no futuro', function () {
    $amanha = now()->addDay()->format('Y-m-d H:i');

    $this->postJson('/api/medicoes', dadosDaMedicao($this->obra->id, ['medido_em' => $amanha]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('medido_em');

    $this->putJson("/api/medicoes/{$this->medicao->id}", ['medido_em' => $amanha])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('medido_em');

    expect(Medicao::count())->toBe(1);
});

it('aceita a data e hora de agora', function () {
    $this->postJson('/api/medicoes', dadosDaMedicao($this->obra->id, ['medido_em' => now()->format('Y-m-d H:i')]))
        ->assertCreated();
});

it('recusa placa fora do formato', function (string $placa) {
    $this->postJson('/api/medicoes', dadosDaMedicao($this->obra->id, ['placa' => $placa]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('placa');

    $this->putJson("/api/medicoes/{$this->medicao->id}", ['placa' => $placa])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('placa');

    expect(Medicao::count())->toBe(1);
})->with(['ABC-1234', '123', 'ABCD123', 'ABC12345', 'abc1d23']);

it('aceita os dois formatos de placa', function (string $placa) {
    $this->postJson('/api/medicoes', dadosDaMedicao($this->obra->id, ['placa' => $placa]))
        ->assertCreated();
})->with(['ABC1D23', 'ABC1234']);
