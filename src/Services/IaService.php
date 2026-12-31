<?php

namespace DynamikaSolucoesWeb\Ia\Services;

use DynamikaSolucoesWeb\Ia\Contracts\CredenciaisDaInstituicao;
use DynamikaSolucoesWeb\Ia\Contracts\PoliticaDaIa;
use DynamikaSolucoesWeb\Ia\Credencial;
use DynamikaSolucoesWeb\Ia\Enums\Sigilo;
use DynamikaSolucoesWeb\Ia\Enums\SituacaoDaResposta;
use DynamikaSolucoesWeb\Ia\Recursos\RecursoDeIa;
use DynamikaSolucoesWeb\Ia\Recursos\RespostaDeIa;
use DynamikaSolucoesWeb\Ia\Support\Execucao;
use DynamikaSolucoesWeb\Ia\Support\FalhaDaChamada;
use DynamikaSolucoesWeb\Ia\Support\ModeloEscolhido;
use DynamikaSolucoesWeb\Ia\Support\Saldo;
use DynamikaSolucoesWeb\Ia\Support\TesteDeConexao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

class IaService
{
    public function __construct(private PoliticaDaIa $politica, private Saldo $saldo, private Execucao $execucao, private CredenciaisDaInstituicao $credenciais, private TesteDeConexao $teste)
    {
    }

    public function disponivel(string $recurso, ?Model $instituicao): bool
    {
        return $this->ligada($recurso, $instituicao) && ! $this->saldo->semSaldo(1, $instituicao, $this->propria($instituicao) !== null);
    }

    public function gastoDoMesEmDolares(?Model $instituicao = null): float
    {
        return $this->saldo->gasto($instituicao, $this->propria($instituicao) !== null) / 1_000_000;
    }

    /** @return array{ok: bool, mensagem: string} */
    public function testar(Credencial $credencial, ?Model $instituicao = null): array
    {
        return $this->teste->conferir(ModeloEscolhido::daCredencial($credencial), (int) config('ia.tempo_na_tela'), $instituicao, $instituicao !== null, false);
    }

    public function pedir(RecursoDeIa $recurso, ?Model $instituicao, Sigilo $sigilo, ?Model $quem = null, bool $naFila = false): RespostaDeIa
    {
        try {
            return $this->atender($recurso, $instituicao, $sigilo, $quem, $naFila);
        } catch (Throwable $e) {
            $this->registrarFalha($recurso, $e);

            return new RespostaDeIa(SituacaoDaResposta::FALHOU);
        }
    }

    private function atender(RecursoDeIa $recurso, ?Model $instituicao, Sigilo $sigilo, ?Model $quem, bool $naFila): RespostaDeIa
    {
        if ($sigilo === Sigilo::SIGILOSO) {
            return new RespostaDeIa(SituacaoDaResposta::SIGILOSA);
        }

        if (! $this->ligada($recurso->nome(), $instituicao)) {
            return new RespostaDeIa(SituacaoDaResposta::DESLIGADA);
        }

        $propria = $this->propria($instituicao);
        $modelo = $propria ? ModeloEscolhido::daCredencial($propria, $recurso->nivel()) : ModeloEscolhido::doNivel($recurso->nivel());

        if ($falta = $modelo->falta()) {
            Log::error('IA ligada, mas mal configurada.', ['recurso' => $recurso->nome(), 'falta' => $falta]);

            return new RespostaDeIa(SituacaoDaResposta::FALHOU);
        }

        return $this->execucao->executar($recurso, $sigilo, $modelo, (int) config($naFila ? 'ia.tempo_na_fila' : 'ia.tempo_na_tela'), $recurso->nome(), $instituicao, $quem, $propria !== null)->resposta;
    }

    private function propria(?Model $instituicao): ?Credencial
    {
        return $instituicao ? $this->credenciais->propria($instituicao) : null;
    }

    private function ligada(string $recurso, ?Model $instituicao): bool
    {
        return config('ia.ligada') && $this->politica->liberada($recurso, $instituicao);
    }

    private function registrarFalha(RecursoDeIa $recurso, Throwable $e): void
    {
        Log::warning('Falha na IA.', ['recurso' => $recurso->nome()] + FalhaDaChamada::paraOLog($e));
    }
}
