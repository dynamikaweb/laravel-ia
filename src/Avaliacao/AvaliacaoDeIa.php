<?php

namespace DynamikaSolucoesWeb\Ia\Avaliacao;

use DynamikaSolucoesWeb\Ia\Enums\Sigilo;

abstract class AvaliacaoDeIa
{
    /** @return iterable<CasoDeAvaliacao> */
    abstract public function casos(): iterable;

    public function meta(): float
    {
        return 0.9;
    }

    public function sigilo(): Sigilo
    {
        return Sigilo::PESSOAL;
    }
}
