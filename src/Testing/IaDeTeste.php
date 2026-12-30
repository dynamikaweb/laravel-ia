<?php

namespace DynamikaSolucoesWeb\Ia\Testing;

use Closure;
use DynamikaSolucoesWeb\Ia\Support\AgenteDoRecurso;
use DynamikaSolucoesWeb\Ia\Support\ClienteDeIa;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\Step;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\StructuredAgentResponse;
use PHPUnit\Framework\Assert;
use RuntimeException;
use Throwable;

class IaDeTeste extends ClienteDeIa
{
    /** @var list<array{recurso: string, instrucoes: string, mensagem: string, fornecedor: string, modelo: string, chave: string, segundos: int}> */
    public array $enviados = [];

    /** @param array<string, array|Throwable|Closure> $respostas */
    private function __construct(private readonly array $respostas)
    {
    }

    /** @param array<string, array|Throwable|Closure> $respostas */
    public static function responder(array $respostas): self
    {
        $ia = new self($respostas);
        app()->instance(ClienteDeIa::class, $ia);

        return $ia;
    }

    public function chamar(AgenteDoRecurso $agente, string $fornecedor, string $chave, string $modelo, int $segundos): StructuredAgentResponse
    {
        $nome = $agente->recurso->nome();
        $this->enviados[] = ['recurso' => $nome, 'instrucoes' => $agente->instructions(), 'mensagem' => $agente->mensagem, 'fornecedor' => $fornecedor, 'modelo' => $modelo, 'chave' => $chave, 'segundos' => $segundos];
        $resposta = $this->respostas[$nome] ?? throw new RuntimeException("Sem resposta de teste para o recurso {$nome}.");

        if ($resposta instanceof Closure) {
            $resposta = $resposta($agente->mensagem, $modelo);
        }

        if ($resposta instanceof Throwable) {
            throw $resposta;
        }

        $uso = new TextUsage(100, 20);
        $meta = new Meta($fornecedor, $modelo);
        $texto = json_encode($resposta, JSON_THROW_ON_ERROR);

        return (new StructuredAgentResponse('teste', $resposta, $texto, $uso, $meta))
            ->withSteps(collect([new Step($texto, [], [], FinishReason::Stop, $uso, $meta, '', [])]));
    }

    public function nadaEnviado(): void
    {
        Assert::assertSame([], $this->enviados, 'Algo foi enviado à IA.');
    }

    public function naoEnviou(string $texto): void
    {
        foreach ($this->enviados as $enviado) {
            Assert::assertStringNotContainsString($texto, $enviado['instrucoes'] . $enviado['mensagem']);
        }
    }
}
