<?php

use App\Models\Medicao;
use App\Models\Obra;
use App\Models\User;

it('mostra quantas medições a obra tem e quantas passaram', function () {
    $usuario = User::factory()->create();
    $obra = Obra::factory()->create(['empresa_id' => $usuario->empresa_id]);

    Medicao::factory()->count(3)->create(['obra_id' => $obra->id, 'user_id' => $usuario->id]);
    Medicao::factory()->create(['obra_id' => $obra->id, 'user_id' => $usuario->id, 'temperatura' => 140, 'status' => 'reprovado']);

    $this->actingAs($usuario)
        ->getJson("/api/obras/{$obra->id}/resumo")
        ->assertOk()
        ->assertJsonPath('total', 4)
        ->assertJsonPath('aprovadas', 3)
        ->assertJsonPath('reprovadas', 1);
});

it('mostra tudo zerado quando a obra não tem medição', function () {
    $usuario = User::factory()->create();
    $obra = Obra::factory()->create(['empresa_id' => $usuario->empresa_id]);

    $this->actingAs($usuario)
        ->getJson("/api/obras/{$obra->id}/resumo")
        ->assertOk()
        ->assertJsonPath('total', 0)
        ->assertJsonPath('aprovadas', 0)
        ->assertJsonPath('reprovadas', 0)
        ->assertJsonPath('percentual_aprovado', 0)
        ->assertJsonPath('temperatura_media', 0);
});

it('calcula a temperatura média com todas as medições', function () {
    $usuario = User::factory()->create();
    $obra = Obra::factory()->create(['empresa_id' => $usuario->empresa_id]);

    Medicao::factory()->create(['obra_id' => $obra->id, 'user_id' => $usuario->id, 'temperatura' => 160, 'status' => 'aprovado']);
    Medicao::factory()->create(['obra_id' => $obra->id, 'user_id' => $usuario->id, 'temperatura' => 141, 'status' => 'reprovado']);

    $this->actingAs($usuario)
        ->getJson("/api/obras/{$obra->id}/resumo")
        ->assertOk()
        ->assertJsonPath('percentual_aprovado', 50)
        ->assertJsonPath('temperatura_media', 150.5);
});
