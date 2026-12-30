<?php

namespace DynamikaSolucoesWeb\Ia;

use SensitiveParameter;

final readonly class Credencial
{
    public function __construct(public string $fornecedor, public string $modelo, #[SensitiveParameter] public string $chave)
    {
    }
}
