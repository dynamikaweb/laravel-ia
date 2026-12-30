<?php

namespace DynamikaSolucoesWeb\Ia\Avaliacao;

use Closure;
use DynamikaSolucoesWeb\Ia\Recursos\RecursoDeIa;
use DynamikaSolucoesWeb\Ia\Recursos\RespostaDeIa;

final readonly class CasoDeAvaliacao
{
    /** @param Closure(RespostaDeIa): bool $acertou */
    public function __construct(public string $nome, public RecursoDeIa $recurso, public Closure $acertou)
    {
    }
}
