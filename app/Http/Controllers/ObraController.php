<?php

namespace App\Http\Controllers;

use App\Models\Obra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ObraController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $obras = Obra::where('empresa_id', $request->user()->empresa_id)
            ->orderBy('nome')
            ->get(['id', 'nome']);

        return response()->json(['data' => $obras]);
    }

    public function resumo(Request $request, int $id): JsonResponse
    {
        $obra = Obra::where('empresa_id', $request->user()->empresa_id)->findOrFail($id);

        $total = $obra->medicoes()->doesntHave('novaMedicao')->count();
        $aprovadas = $obra->medicoes()->doesntHave('novaMedicao')->where('status', 'aprovado')->count();
        $reprovadas = $total - $aprovadas;

        return response()->json([
            'obra' => ['id' => $obra->id, 'nome' => $obra->nome],
            'total' => $total,
            'aprovadas' => $aprovadas,
            'reprovadas' => $reprovadas,
            'percentual_aprovado' => $total > 0 ? round($aprovadas / $total * 100, 1) : 0,
            'temperatura_media' => round((float) $obra->medicoes()->avg('temperatura'), 1),
        ]);
    }
}
