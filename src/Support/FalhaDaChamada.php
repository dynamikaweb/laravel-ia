<?php

namespace DynamikaSolucoesWeb\Ia\Support;

use Illuminate\Http\Client\RequestException;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Throwable;

/** @internal */
class FalhaDaChamada
{
    private const string NEM_CONECTOU = '/cURL error (?:5|6|7|35|60)\b/';

    public static function semCobranca(Throwable $e): bool
    {
        return match (true) {
            $e instanceof RequestException, $e instanceof RateLimitedException, $e instanceof ProviderOverloadedException, $e instanceof InsufficientCreditsException => true,
            $e instanceof ProviderConnectionException => (bool) preg_match(self::NEM_CONECTOU, (string) $e->getPrevious()?->getMessage()),
            default => false,
        };
    }

    public static function naoAdiantaRepetir(Throwable $e): bool
    {
        return $e instanceof InsufficientCreditsException || in_array(self::status($e), [401, 403, 404], true);
    }

    public static function explicacao(Throwable $e): string
    {
        $status = self::status($e);

        return match (true) {
            $e instanceof InsufficientCreditsException => 'o fornecedor diz que acabou o crédito da conta.',
            $status === 401, $status === 403 => 'o fornecedor recusou a chave.',
            $status === 404 => 'o fornecedor não conhece esse modelo.',
            $e instanceof RateLimitedException => 'o fornecedor pediu para esperar (limite de pedidos).',
            $e instanceof ProviderOverloadedException => 'o fornecedor está sobrecarregado ou fora do ar.',
            $e instanceof ProviderConnectionException => 'não deu para conectar, ou a resposta demorou demais.',
            $status !== null => "o fornecedor respondeu com o erro {$status}.",
            default => 'erro inesperado: ' . $e::class . '.',
        };
    }

    /** @return array{erro: class-string, status: ?int} */
    public static function paraOLog(Throwable $e): array
    {
        return ['erro' => $e::class, 'status' => self::status($e)];
    }

    private static function status(Throwable $e): ?int
    {
        $origem = $e instanceof RequestException ? $e : $e->getPrevious();

        return $origem instanceof RequestException ? $origem->response?->status() : null;
    }
}
