<?php

namespace DynamikaSolucoesWeb\Ia\Console\Commands;

use DynamikaSolucoesWeb\Ia\Enums\NivelDoModelo;
use DynamikaSolucoesWeb\Ia\Support\ModeloEscolhido;
use DynamikaSolucoesWeb\Ia\Support\TesteDeConexao;
use Illuminate\Console\Command;

class TestarIa extends Command
{
    protected $signature = 'ia:testar';

    protected $description = 'Faz um pedido pequeno a cada modelo configurado para conferir chave, preço e saldo';

    public function handle(TesteDeConexao $teste): int
    {
        $certo = true;

        foreach (NivelDoModelo::cases() as $nivel) {
            $modelo = ModeloEscolhido::doNivel($nivel);
            ['ok' => $ok, 'mensagem' => $mensagem] = $teste->conferir($modelo, (int) config('ia.tempo_na_fila'));
            $certo = $certo && $ok;
            $nome = "{$nivel->value} ({$modelo->fornecedor}, " . ($modelo->nome ?: 'sem modelo') . ')';
            $ok ? $this->components->info("{$nome}: {$mensagem}") : $this->components->error("{$nome}: {$mensagem}");
        }

        if (! config('ia.ligada')) {
            $this->components->warn('A IA está desligada (IA_LIGADA). Os sistemas não vão usá-la até ligar.');
        }

        return $certo ? self::SUCCESS : self::FAILURE;
    }
}
