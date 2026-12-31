<?php

namespace DynamikaSolucoesWeb\Ia\Support;

use DynamikaSolucoesWeb\Ia\Credencial;
use DynamikaSolucoesWeb\Ia\Enums\NivelDoModelo;
use SensitiveParameter;

/** @internal */
final readonly class ModeloEscolhido
{
    public ?Preco $preco;

    public function __construct(public string $fornecedor, public string $nome, #[SensitiveParameter] public string $chave)
    {
        $this->preco = Preco::doModelo($nome);
    }

    public static function doNivel(NivelDoModelo $nivel): self
    {
        return new self((string) config('ia.fornecedor'), (string) config("ia.modelos.{$nivel->value}"), (string) config('ia.chave'));
    }

    public static function daCredencial(Credencial $credencial, NivelDoModelo $nivel = NivelDoModelo::ECONOMICO): self
    {
        return new self($credencial->fornecedor, $credencial->modeloDoNivel($nivel), $credencial->chave);
    }

    public static function doTexto(string $texto): self
    {
        [$fornecedor, $nome] = str_contains($texto, ':') ? explode(':', $texto, 2) : [(string) config('ia.fornecedor'), $texto];

        return new self($fornecedor, $nome, (string) ($fornecedor === config('ia.fornecedor') ? config('ia.chave') : config('ia.chaves_para_avaliar')[$fornecedor] ?? ''));
    }

    public function falta(): ?string
    {
        return match (true) {
            $this->nome === '' => 'o nome do modelo',
            $this->chave === '' => "a chave do fornecedor {$this->fornecedor}",
            $this->preco === null => "o preço do modelo {$this->nome}",
            default => null,
        };
    }
}
