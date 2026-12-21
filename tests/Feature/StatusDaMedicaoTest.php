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

it('ignora o status enviado na alteração', function () {
    $this->medicao->update(['temperatura' => 149.9, 'status' => 'reprovado']);

    $this->putJson("/api/medicoes/{$this->medicao->id}", ['status' => 'aprovado']);

    expect($this->medicao->fresh()->status)->toBe('reprovado');
});

it('não troca quem registrou a medição', function () {
    $outraPessoa = User::factory()->create();

    $this->putJson("/api/medicoes/{$this->medicao->id}", ['user_id' => $outraPessoa->id]);

    expect($this->medicao->fresh()->user_id)->toBe($this->usuario->id);
});
