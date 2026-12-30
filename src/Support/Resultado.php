<?php

namespace DynamikaSolucoesWeb\Ia\Support;

use DynamikaSolucoesWeb\Ia\Models\UsoDeIa;
use DynamikaSolucoesWeb\Ia\Recursos\RespostaDeIa;

/** @internal */
final readonly class Resultado
{
    public function __construct(public RespostaDeIa $resposta, public ?UsoDeIa $uso = null)
    {
    }
}
