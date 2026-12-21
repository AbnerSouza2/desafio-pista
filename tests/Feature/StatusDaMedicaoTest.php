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
