<?php

namespace DynamikaSolucoesWeb\Ia\Contracts;

use DynamikaSolucoesWeb\Ia\Credencial;
use Illuminate\Database\Eloquent\Model;

interface CredenciaisDaInstituicao
{
    public function propria(Model $instituicao): ?Credencial;
}
