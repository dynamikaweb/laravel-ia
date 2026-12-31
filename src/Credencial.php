<?php

namespace DynamikaSolucoesWeb\Ia;

use DynamikaSolucoesWeb\Ia\Enums\NivelDoModelo;
use SensitiveParameter;

final readonly class Credencial
{
    public function __construct(public string $fornecedor, public string $modelo, #[SensitiveParameter] public string $chave, public ?string $modeloCapaz = null)
    {
    }

    public function modeloDoNivel(NivelDoModelo $nivel): string
    {
        return $nivel === NivelDoModelo::CAPAZ && filled($this->modeloCapaz) ? $this->modeloCapaz : $this->modelo;
    }
}
