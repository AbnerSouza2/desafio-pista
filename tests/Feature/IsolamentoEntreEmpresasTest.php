<?php

use App\Models\Medicao;
use App\Models\Obra;
use App\Models\User;

beforeEach(function () {
    $this->usuario = User::factory()->create();
    $this->obra = Obra::factory()->create(['empresa_id' => $this->usuario->empresa_id]);
    $this->obraDeOutraEmpresa = Obra::factory()->create();
    $this->medicaoDeOutraEmpresa = Medicao::factory()->create(['obra_id' => $this->obraDeOutraEmpresa->id]);
});

it('não mostra medição de outra empresa', function () {
    $this->actingAs($this->usuario)
        ->getJson("/api/medicoes/{$this->medicaoDeOutraEmpresa->id}")
        ->assertNotFound();
});

it('não altera medição de outra empresa', function () {
    $this->actingAs($this->usuario)
        ->putJson("/api/medicoes/{$this->medicaoDeOutraEmpresa->id}", ['observacao' => 'Alterada'])
        ->assertNotFound();

    expect($this->medicaoDeOutraEmpresa->fresh()->observacao)->toBeNull();
});

it('não exclui medição de outra empresa', function () {
    $this->actingAs($this->usuario)
        ->deleteJson("/api/medicoes/{$this->medicaoDeOutraEmpresa->id}")
        ->assertNotFound();

    expect($this->medicaoDeOutraEmpresa->fresh())->not->toBeNull();
});

it('continua mostrando, alterando e excluindo medição da própria empresa', function () {
    $medicao = Medicao::factory()->create(['obra_id' => $this->obra->id, 'user_id' => $this->usuario->id]);

    $this->actingAs($this->usuario);

    $this->getJson("/api/medicoes/{$medicao->id}")->assertOk();
    $this->putJson("/api/medicoes/{$medicao->id}", ['observacao' => 'Fundo da caçamba'])
        ->assertOk()
        ->assertJsonPath('data.observacao', 'Fundo da caçamba');
    $this->deleteJson("/api/medicoes/{$medicao->id}")->assertNoContent();
});

it('não cria medição na obra de outra empresa', function () {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', [
            'obra_id' => $this->obraDeOutraEmpresa->id,
            'placa' => 'ABC1D23',
            'temperatura' => 160,
            'medido_em' => '2026-12-01 08:00',
        ])
        ->assertNotFound();

    expect(Medicao::count())->toBe(1);
});

it('não move medição para a obra de outra empresa', function () {
    $medicao = Medicao::factory()->create(['obra_id' => $this->obra->id, 'user_id' => $this->usuario->id]);

    $this->actingAs($this->usuario)
        ->putJson("/api/medicoes/{$medicao->id}", ['obra_id' => $this->obraDeOutraEmpresa->id])
        ->assertNotFound();

    expect($medicao->fresh()->obra_id)->toBe($this->obra->id);
});
