<?php

namespace DynamikaSolucoesWeb\Ia\Support;

use DynamikaSolucoesWeb\Ia\Contracts\CredenciaisDaInstituicao;
use DynamikaSolucoesWeb\Ia\Credencial;
use Illuminate\Database\Eloquent\Model;

class SemCredencialPropria implements CredenciaisDaInstituicao
{
    public function propria(Model $instituicao): ?Credencial
    {
        return null;
    }
}
