# Changelog

## 0.4.0

- **Muda nomes:** o nível `CAPAZ` passa a ser `AVANCADO`. Troque `NivelDoModelo::CAPAZ` por `NivelDoModelo::AVANCADO`, `ia.modelos.capaz` por `ia.modelos.avancado`, `IA_MODELO_CAPAZ` por `IA_MODELO_AVANCADO` e `modeloCapaz` por `modeloAvancado`. Sem a troca na configuração, os recursos desse nível ficam sem modelo.

## 0.3.0

- A chave própria aceita um segundo modelo, para os recursos de nível `CAPAZ`: `new Credencial($fornecedor, $modelo, $chave, $modeloCapaz)`. Sem ele, o primeiro atende aos dois níveis, como antes.

## 0.2.1

- Teto mudado no meio do mês volta a avisar: em 80% e no novo valor.

## 0.2.0

- Chave, fornecedor e modelo próprios de cada instituição, pelo contrato `CredenciaisDaInstituicao`. O gasto com chave própria não conta no teto geral.
- `IaService::testar`, para conferir uma chave antes de salvar.
- Na OpenAI, as respostas não ficam guardadas (`store` desligado).
- O teste de conexão diz o motivo da recusa: chave sem workspace, chave inválida, conta sem crédito ou, nos outros casos, a mensagem do fornecedor.
- `opcoes_do_fornecedor`, para mandar opções próprias de cada fornecedor, como o nível de raciocínio.
- **Exige a coluna `chave_propria`** (booleano, padrão falso) em `ia_usos`.

## 0.1.0

- Recursos com formato fixo de resposta, sobre o `laravel/ai`.
- Travas: chave geral, política por instituição, sigilo obrigatório na chamada, tamanho e teto mensal com reserva de saldo.
- Retirada de CPF, RG, CNPJ, e-mail, telefone, CEP e nomes informados, com devolução na resposta.
- Registro de uso e custo sem o texto, e aviso em 80% e no teto.
- Comandos `ia:testar`, que confere a configuração, e `ia:avaliar`, que compara modelos.
- `IaDeTeste`, para os testes dos sistemas.
