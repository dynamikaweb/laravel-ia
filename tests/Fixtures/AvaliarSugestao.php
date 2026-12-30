<?php

namespace DynamikaSolucoesWeb\Ia\Tests\Fixtures;

use DynamikaSolucoesWeb\Ia\Avaliacao\AvaliacaoDeIa;
use DynamikaSolucoesWeb\Ia\Avaliacao\CasoDeAvaliacao;
use DynamikaSolucoesWeb\Ia\Recursos\RespostaDeIa;

class AvaliarSugestao extends AvaliacaoDeIa
{
    private const array SERVICOS = ['poda' => 'Poda de árvore', 'iptu' => 'Segunda via do IPTU'];

    public function casos(): iterable
    {
        foreach (['Caiu uma árvore' => 'poda', 'Perdi o carnê' => 'iptu'] as $frase => $esperado) {
            yield new CasoDeAvaliacao($frase, new SugerirServico($frase, self::SERVICOS), fn (RespostaDeIa $r) => in_array($esperado, $r['servicos'], true));
        }
    }
}
