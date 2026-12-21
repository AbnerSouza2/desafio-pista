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
use Illuminate\Validation\ValidationException;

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
        $dados = $request->validate([...$this->regras(), 'medicao_anterior_id' => ['nullable', 'integer']]);

        $this->buscarObra($request, $dados['obra_id']);

        if (isset($dados['medicao_anterior_id'])) {
            $this->validarNovaMedicao($this->buscarMedicao($request, (int) $dados['medicao_anterior_id']), $dados);
        }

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

        $this->validarTrocaDeCarga($medicao, $dados);

        if (isset($dados['temperatura'])) {
            $dados['status'] = $this->calcularStatus((float) $dados['temperatura']);
        }

        $medicao->update($dados);

        return new MedicaoResource($medicao);
    }

    public function destroy(Request $request, int $id): Response
    {
        $medicao = $this->buscarMedicao($request, $id);

        if ($medicao->novaMedicao()->exists()) {
            throw ValidationException::withMessages(['id' => 'Esta carga foi medida de novo. Exclua a medição mais recente primeiro.']);
        }

        $medicao->delete();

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

    private function validarNovaMedicao(Medicao $anterior, array $dados): void
    {
        $erros = [];

        if ($anterior->status !== 'reprovado') {
            $erros['medicao_anterior_id'] = 'Só dá para medir de novo uma carga reprovada.';
        }

        if ($anterior->novaMedicao()->exists()) {
            $erros['medicao_anterior_id'] = 'Esta medição já tem uma nova medição ligada a ela.';
        }

        if ((int) $dados['obra_id'] !== $anterior->obra_id) {
            $erros['obra_id'] = 'A obra precisa ser a mesma da medição anterior.';
        }

        if ($dados['placa'] !== $anterior->placa) {
            $erros['placa'] = 'A placa precisa ser a mesma da medição anterior.';
        }

        if ($anterior->medido_em->gt($dados['medido_em'])) {
            $erros['medido_em'] = 'A nova medição não pode ser antes da anterior.';
        }

        if ($erros) {
            throw ValidationException::withMessages($erros);
        }
    }

    private function validarTrocaDeCarga(Medicao $medicao, array $dados): void
    {
        $ligada = $medicao->medicao_anterior_id !== null || $medicao->novaMedicao()->exists();

        if (! $ligada) {
            return;
        }

        if (isset($dados['placa']) && $dados['placa'] !== $medicao->placa) {
            throw ValidationException::withMessages(['placa' => 'A placa não pode mudar em uma carga medida mais de uma vez.']);
        }

        if (isset($dados['obra_id']) && (int) $dados['obra_id'] !== $medicao->obra_id) {
            throw ValidationException::withMessages(['obra_id' => 'A obra não pode mudar em uma carga medida mais de uma vez.']);
        }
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
