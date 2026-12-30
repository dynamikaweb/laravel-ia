<?php

namespace DynamikaSolucoesWeb\Ia\Tests;

use DynamikaSolucoesWeb\Ia\Support\DadosPessoais;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DadosPessoaisTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function dados(): array
    {
        return [
            'cpf com pontos' => ['CPF 529.982.247-25.', 'CPF [CPF 1].'],
            'cpf sem pontos' => ['documento 52998224725 anexo', 'documento [CPF 1] anexo'],
            'cpf com dígito errado e rótulo' => ['CPF: 12345678901', 'CPF: [CPF 1]'],
            'cpf pontuado com dígito errado' => ['meu número é 123.456.789-01', 'meu número é [CPF 1]'],
            'cnpj' => ['empresa 11.222.333/0001-81', 'empresa [CNPJ 1]'],
            'cnpj sem pontos' => ['empresa 11222333000181', 'empresa [CNPJ 1]'],
            'cnpj com letras' => ['empresa 12.ABC.345/01DE-35', 'empresa [CNPJ 1]'],
            'cnpj com letras sem pontos' => ['empresa 12ABC34501DE35', 'empresa [CNPJ 1]'],
            'rg' => ['RG nº 1.234.567-8 SSP', 'RG nº [RG 1] SSP'],
            'identidade' => ['carteira de identidade 1234567890', 'carteira de identidade [RG 1]'],
            'e-mail' => ['escreva para ana.souza@exemplo.com.br.', 'escreva para [E-MAIL 1].'],
            'celular' => ['ligue (51) 99999-1234', 'ligue [TELEFONE 1]'],
            'celular sem pontos' => ['ligue 51999991234', 'ligue [TELEFONE 1]'],
            'celular com país' => ['ligue +55 51 99999-1234', 'ligue [TELEFONE 1]'],
            'celular sem ddd' => ['ligue 99999-1234', 'ligue [TELEFONE 1]'],
            'fixo' => ['ligue (51) 3333-1234', 'ligue [TELEFONE 1]'],
            'cep' => ['CEP 95900-000', 'CEP [CEP 1]'],
            'cep com ponto' => ['95.900-000 Lajeado', '[CEP 1] Lajeado'],
            'cep sem traço' => ['CEP: 95900000', 'CEP: [CEP 1]'],
        ];
    }

    #[DataProvider('dados')]
    public function test_troca_por_marca_e_devolve(string $texto, string $esperado): void
    {
        $dados = new DadosPessoais;

        $this->assertSame($esperado, $dados->retirar($texto));
        $this->assertSame($texto, $dados->devolver($esperado));
    }

    /** @return array<string, array{string}> */
    public static function comuns(): array
    {
        return [
            'protocolo' => ['Protocolo 2026/000123 de 30/12/2026'],
            'lei' => ['Lei 14.534/2023, art. 1º, e Lei 9.784/1999'],
            'valor' => ['valor de R$ 1.234.567,89 e 15 dias'],
            'anos' => ['exercícios 2024-2025 e das 08:00 às 17:30'],
            'metragem' => ['terreno de 12 x 30 m, 360 m²'],
        ];
    }

    #[DataProvider('comuns')]
    public function test_numero_comum_fica(string $texto): void
    {
        $this->assertSame($texto, (new DadosPessoais)->retirar($texto));
    }

    public function test_nome_conhecido_sai_com_ou_sem_acento_e_em_maiusculas(): void
    {
        $dados = new DadosPessoais(['nome' => ['José da Silva', null, ' ']]);

        $this->assertSame('[NOME 1] pediu. [NOME 2] assinou. [NOME 3] recebeu. José ficou.', $dados->retirar('José da Silva pediu. JOSE DA SILVA assinou. Jose  da Silva recebeu. José ficou.'));
    }

    public function test_o_mesmo_dado_tem_a_mesma_marca_em_todos_os_campos_inclusive_nas_chaves(): void
    {
        $dados = new DadosPessoais;
        $original = ['a' => 'CPF 529.982.247-25', 'b' => ['ana@exemplo.com', 'de 529.982.247-25'], 'bia@exemplo.com' => 3];
        $limpo = $dados->retirar($original);

        $this->assertSame(['a' => 'CPF [CPF 1]', 'b' => ['[E-MAIL 1]', 'de [CPF 1]'], '[E-MAIL 2]' => 3], $limpo);
        $this->assertSame($original, $dados->devolver($limpo));
    }
}
