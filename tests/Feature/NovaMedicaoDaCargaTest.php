<?php

use App\Models\Medicao;
use App\Models\Obra;
use App\Models\User;

beforeEach(function () {
    $this->usuario = User::factory()->create();
    $this->obra = Obra::factory()->create(['empresa_id' => $this->usuario->empresa_id]);
    $this->primeira = Medicao::factory()->create([
        'obra_id' => $this->obra->id,
        'user_id' => $this->usuario->id,
        'temperatura' => 145,
        'status' => 'reprovado',
        'medido_em' => '2026-12-01 08:00',
    ]);
    $this->actingAs($this->usuario);
});

function novaMedicao(Medicao $anterior, array $dados = []): array
{
    return [
        'obra_id' => $anterior->obra_id,
        'placa' => $anterior->placa,
        'temperatura' => 155,
        'medido_em' => '2026-12-01 08:10',
        'medicao_anterior_id' => $anterior->id,
        ...$dados,
    ];
}

it('liga a nova medição à anterior', function () {
    $this->postJson('/api/medicoes', novaMedicao($this->primeira))
        ->assertCreated()
        ->assertJsonPath('data.medicao_anterior_id', $this->primeira->id)
        ->assertJsonPath('data.status', 'aprovado');

    expect($this->primeira->fresh()->status)->toBe('reprovado');
});

it('conta uma carga só no resumo e usa a última medição', function () {
    $this->postJson('/api/medicoes', novaMedicao($this->primeira))->assertCreated();

    $this->getJson("/api/obras/{$this->obra->id}/resumo")
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('aprovadas', 1)
        ->assertJsonPath('reprovadas', 0)
        ->assertJsonPath('percentual_aprovado', 100)
        ->assertJsonPath('temperatura_media', 150);
});

it('permite uma terceira medição quando a segunda também foi reprovada', function () {
    $segunda = $this->postJson('/api/medicoes', novaMedicao($this->primeira, ['temperatura' => 148]))->json('data.id');

    $this->postJson('/api/medicoes', novaMedicao($this->primeira, [
        'medicao_anterior_id' => $segunda,
        'medido_em' => '2026-12-01 08:20',
    ]))->assertCreated();

    $this->getJson("/api/obras/{$this->obra->id}/resumo")
        ->assertJsonPath('total', 1)
        ->assertJsonPath('aprovadas', 1);
});

it('recusa nova medição que não combina com a anterior', function (array $dados, string $campo) {
    $this->postJson('/api/medicoes', novaMedicao($this->primeira, $dados))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($campo);

    expect(Medicao::count())->toBe(1);
})->with([
    'placa diferente' => [['placa' => 'XYZ1D23'], 'placa'],
    'data antes da anterior' => [['medido_em' => '2026-12-01 07:50'], 'medido_em'],
    'anterior em texto' => [['medicao_anterior_id' => 'abc'], 'medicao_anterior_id'],
]);

it('recusa nova medição em outra obra da empresa', function () {
    $outraObra = Obra::factory()->create(['empresa_id' => $this->usuario->empresa_id]);

    $this->postJson('/api/medicoes', novaMedicao($this->primeira, ['obra_id' => $outraObra->id]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('obra_id');
});

it('recusa medir de novo uma carga aprovada', function () {
    $aprovada = Medicao::factory()->create([
        'obra_id' => $this->obra->id,
        'user_id' => $this->usuario->id,
        'medido_em' => '2026-12-01 08:00',
    ]);

    $this->postJson('/api/medicoes', novaMedicao($aprovada))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('medicao_anterior_id');
});

it('recusa uma segunda ligação com a mesma medição', function () {
    $this->postJson('/api/medicoes', novaMedicao($this->primeira))->assertCreated();

    $this->postJson('/api/medicoes', novaMedicao($this->primeira))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('medicao_anterior_id');
});

it('responde 404 quando a anterior é de outra empresa ou não existe', function () {
    $deOutraEmpresa = Medicao::factory()->create(['temperatura' => 145, 'status' => 'reprovado']);

    $this->postJson('/api/medicoes', novaMedicao($this->primeira, ['medicao_anterior_id' => $deOutraEmpresa->id]))->assertNotFound();
    $this->postJson('/api/medicoes', novaMedicao($this->primeira, ['medicao_anterior_id' => 999]))->assertNotFound();
});

it('não exclui nem troca a placa ou a obra de uma medição que já foi medida de novo', function () {
    $this->postJson('/api/medicoes', novaMedicao($this->primeira))->assertCreated();
    $outraObra = Obra::factory()->create(['empresa_id' => $this->usuario->empresa_id]);

    $this->deleteJson("/api/medicoes/{$this->primeira->id}")->assertUnprocessable();
    $this->putJson("/api/medicoes/{$this->primeira->id}", ['placa' => 'XYZ1D23'])->assertUnprocessable();
    $this->putJson("/api/medicoes/{$this->primeira->id}", ['obra_id' => $outraObra->id])->assertUnprocessable();
    $this->putJson("/api/medicoes/{$this->primeira->id}", ['observacao' => 'Fundo da caçamba'])->assertOk();
});

it('não troca a placa nem a ligação da nova medição', function () {
    $nova = $this->postJson('/api/medicoes', novaMedicao($this->primeira))->json('data.id');

    $this->putJson("/api/medicoes/{$nova}", ['placa' => 'XYZ1D23'])->assertUnprocessable();
    $this->putJson("/api/medicoes/{$nova}", ['medicao_anterior_id' => null])->assertOk();

    expect(Medicao::find($nova)->medicao_anterior_id)->toBe($this->primeira->id);
});

it('volta a valer a medição anterior quando a última é excluída', function () {
    $nova = $this->postJson('/api/medicoes', novaMedicao($this->primeira))->json('data.id');

    $this->deleteJson("/api/medicoes/{$nova}")->assertNoContent();

    $this->getJson("/api/obras/{$this->obra->id}/resumo")
        ->assertJsonPath('total', 1)
        ->assertJsonPath('reprovadas', 1);
});
