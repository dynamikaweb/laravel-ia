<?php

namespace DynamikaSolucoesWeb\Ia;

use DynamikaSolucoesWeb\Ia\Enums\NivelDoModelo;
use SensitiveParameter;

final readonly class Credencial
{
    public function __construct(public string $fornecedor, public string $modelo, #[SensitiveParameter] public string $chave, public ?string $modeloAvancado = null)
    {
    }

    public function modeloDoNivel(NivelDoModelo $nivel): string
    {
        return $nivel === NivelDoModelo::AVANCADO && filled($this->modeloAvancado) ? $this->modeloAvancado : $this->modelo;
    }
}
