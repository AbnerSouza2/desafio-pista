<?php

namespace App\Http\Controllers;

use App\Http\Resources\MedicaoResource;
use App\Models\Medicao;
use App\Models\Obra;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class MedicaoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $consulta = $this->medicoesDaEmpresa($request)->orderByDesc('medido_em');

        if ($request->filled('obra_id')) {
            $consulta->where('obra_id', $request->input('obra_id'));
        }

        if ($request->filled('status')) {
            $consulta->where('status', $request->input('status'));
        }

        return MedicaoResource::collection($consulta->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $dados = $request->validate($this->regras());

        $this->buscarObra($request, $dados['obra_id']);

        $temperatura = (float) $dados['temperatura'];

        $dados['temperatura'] = $temperatura;
        $dados['status'] = $this->calcularStatus($temperatura);
        $dados['user_id'] = $request->user()->id;

        $medicao = Medicao::create($dados);

        return (new MedicaoResource($medicao))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $id): MedicaoResource
    {
        return new MedicaoResource($this->buscarMedicao($request, $id));
    }

    public function update(Request $request, int $id): MedicaoResource
    {
        $medicao = $this->buscarMedicao($request, $id);

        $dados = $request->validate(array_map(fn (array $regras) => ['sometimes', ...$regras], $this->regras()));

        if (isset($dados['obra_id'])) {
            $this->buscarObra($request, $dados['obra_id']);
        }

        if (isset($dados['temperatura'])) {
            $dados['status'] = $this->calcularStatus((float) $dados['temperatura']);
        }

        $medicao->update($dados);

        return new MedicaoResource($medicao);
    }

    public function destroy(Request $request, int $id): Response
    {
        $this->buscarMedicao($request, $id)->delete();

        return response()->noContent();
    }

    private function regras(): array
    {
        return [
            'obra_id' => ['required', 'integer'],
            'placa' => ['required', 'string', 'regex:/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/'],
            'temperatura' => ['required', 'numeric', 'between:0,300', 'decimal:0,1'],
            'medido_em' => ['required', 'date', 'before_or_equal:now'],
            'observacao' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function calcularStatus(float $temperatura): string
    {
        return $temperatura >= 150 && $temperatura <= 170 ? 'aprovado' : 'reprovado';
    }

    private function medicoesDaEmpresa(Request $request): Builder
    {
        $obras = Obra::where('empresa_id', $request->user()->empresa_id)->pluck('id');

        return Medicao::whereIn('obra_id', $obras);
    }

    private function buscarMedicao(Request $request, int $id): Medicao
    {
        return $this->medicoesDaEmpresa($request)->findOrFail($id);
    }

    private function buscarObra(Request $request, mixed $id): Obra
    {
        return Obra::where('empresa_id', $request->user()->empresa_id)->findOrFail($id);
    }
}
