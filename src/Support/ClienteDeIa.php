<?php

namespace DynamikaSolucoesWeb\Ia\Support;

use Laravel\Ai\Ai;
use Laravel\Ai\Responses\StructuredAgentResponse;
use SensitiveParameter;

/** @internal */
class ClienteDeIa
{
    public function chamar(AgenteDoRecurso $agente, string $fornecedor, #[SensitiveParameter] string $chave, string $modelo, int $segundos): StructuredAgentResponse
    {
        return $agente->prompt(
            $agente->mensagem,
            provider: [Ai::build(['driver' => $fornecedor, 'key' => $chave, 'models' => ['text' => ['default' => $modelo]]] + ($fornecedor === 'openai' ? ['store' => false] : []))],
            timeout: $segundos,
        );
    }
}
