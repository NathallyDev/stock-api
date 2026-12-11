# Estoque API

[![Testes](https://github.com/NathallyDev/estoque-api/actions/workflows/tests.yml/badge.svg)](https://github.com/NathallyDev/estoque-api/actions/workflows/tests.yml)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-8A3A1C)
![Laravel 13](https://img.shields.io/badge/Laravel-13-B55A2E)
![Licença MIT](https://img.shields.io/badge/licen%C3%A7a-MIT-6F7D3F)

**API REST de controle de estoque de materiais elétricos, feita em Laravel.** Ela cobre o cadastro de produtos, categorias e fornecedores, as entradas, saídas e ajustes de inventário, o custo médio ponderado e relatórios. A documentação OpenAPI é gerada automaticamente a partir do código.

![Documentação da API: endpoint de movimentações](art/endpoint-light.png)

## Destaques

- **O saldo nunca fica negativo.** Toda movimentação roda numa transação com trava de linha (`SELECT … FOR UPDATE`). Assim, duas saídas ao mesmo tempo não vendem a mesma peça duas vezes.
- **O histórico não se apaga.** Movimentações não podem ser editadas nem excluídas: um erro se corrige com um novo lançamento. A exclusão de produto é lógica, e o histórico continua consultável.
- **Custo médio ponderado.** Cada entrada com custo unitário recalcula o custo do produto: `(saldo × custo atual + quantidade × custo novo) ÷ saldo novo`.
- **Perfis de acesso.** A autenticação usa tokens do Laravel Sanctum. Administradores gerenciam cadastros e usuários e fazem ajustes de inventário. Operadores consultam tudo e lançam entradas e saídas.
- **Tudo em português.** As mensagens de erro e de validação saem em português, com acentos legíveis no JSON.
- **Documentação viva.** A especificação OpenAPI 3.1 é gerada pelo [Scramble](https://scramble.dedoc.co) a partir das rotas, Form Requests e Resources. A interface é o Scalar, com o mesmo tema visual do projeto.
- **34 testes automatizados** com Pest, rodando no GitHub Actions em SQLite e em MySQL.

## Rotas

Todas ficam em `/api/v1` e, com exceção do login, exigem `Authorization: Bearer {token}`.

| Método | Rota | O que faz |
|---|---|---|
| `POST` | `/auth/login` | Troca e-mail e senha por um token (5 tentativas por minuto) |
| `GET` | `/auth/me` | Usuário autenticado |
| `POST` | `/auth/logout` | Revoga o token atual |
| `GET` `POST` | `/users` | Lista e cria usuários (só administradores) |
| `GET` `POST` `PUT` `DELETE` | `/categories` | Categorias (exclusão bloqueada se houver produtos) |
| `GET` `POST` `PUT` `DELETE` | `/suppliers` | Fornecedores, com validação de CNPJ |
| `GET` `POST` `PUT` `DELETE` | `/products` | Produtos, com busca, filtros, ordenação e paginação |
| `GET` | `/products/{id}/movements` | Histórico de um produto |
| `GET` `POST` | `/stock-movements` | Movimentações (entrada, saída e ajuste) |
| `GET` | `/reports/low-stock` | Produtos com saldo no mínimo ou abaixo dele |
| `GET` | `/reports/stock-value` | Valor do estoque a custo e a venda, por categoria |

Exemplo de filtro: `GET /api/v1/products?search=disjuntor&low_stock=1&sort=-stock&per_page=10`

### Regras das movimentações

| Tipo | Quem pode | Efeito no saldo |
|---|---|---|
| `entrada` | todos | soma a quantidade; com `unit_cost`, atualiza o custo médio |
| `saida` | todos | subtrai a quantidade; responde **422** se faltar estoque |
| `ajuste` | administradores | a quantidade vira o novo saldo; `note` (motivo) é obrigatório |

Cada lançamento guarda a variação real (`delta`), o saldo depois da operação (`balance_after`), quem fez e quando.

## Como rodar

### Com PHP na máquina (SQLite)

Precisa de PHP 8.3 ou mais novo e do Composer.

```bash
git clone https://github.com/NathallyDev/estoque-api.git
cd estoque-api
composer setup       # instala, cria o .env e o banco SQLite, roda migrations e dados de demonstração
composer dev         # http://localhost:8000
```

### Com Docker (PHP-FPM, Nginx e MySQL)

```bash
docker compose up -d --build
# a API fica em http://localhost:8000
```

Na primeira subida, o container instala as dependências, gera a chave, roda as migrations e carrega os dados de demonstração.

### Usuários de demonstração

| Perfil | E-mail | Senha |
|---|---|---|
| Administradora | `admin@estoque.test` | `senha123` |
| Operador | `operador@estoque.test` | `senha123` |

Os dados de demonstração são um almoxarifado de materiais elétricos: cabos, disjuntores, contatores, CLP, sensores e iluminação, com 3 fornecedores fictícios e cerca de 50 movimentações.

### Primeira chamada

```bash
TOKEN=$(curl -s -X POST http://localhost:8000/api/v1/auth/login \
  -d email=operador@estoque.test -d password=senha123 | php -r 'echo json_decode(stream_get_contents(STDIN))->token;')

curl http://localhost:8000/api/v1/reports/low-stock -H "Authorization: Bearer $TOKEN"
```

### Documentação

- Interface interativa: http://localhost:8000/docs/api
- Especificação OpenAPI (JSON): http://localhost:8000/docs/api.json, que dá para importar no Postman ou no Insomnia

## Testes

```bash
composer test     # Pest
composer lint     # Pint (padrão de código do Laravel)
```

Os testes cobrem:

- login, limite de tentativas e logout;
- permissões por perfil;
- validações, incluindo CNPJ e SKU repetido;
- filtros e paginação;
- custo médio ponderado e bloqueio de estoque negativo;
- ajustes e imutabilidade do histórico;
- relatórios e documentação.

No CI, a mesma suíte roda em SQLite e em MySQL 8.4.

## Estrutura

```
app/
├── Enums/                 MovementType, Role, Unit
├── Http/
│   ├── Controllers/Api/V1 controllers finos, um por recurso
│   ├── Middleware/        ForceJsonResponse (sempre JSON, com acentos legíveis)
│   ├── Requests/          validação e normalização (SKU em maiúsculas, CNPJ só com dígitos)
│   └── Resources/         formato das respostas
├── Models/                Product, Category, Supplier, StockMovement, User
├── Policies/              regras de permissão por perfil
├── Rules/Cnpj.php         validação dos dígitos verificadores
└── Services/StockService  toda a regra de movimentação, numa transação
tests/Feature/             testes de ponta a ponta da API
```

## Próximos passos

- [ ] Transferência entre depósitos
- [ ] Exportar relatórios em CSV
- [ ] Notificação por e-mail quando um produto chega ao estoque mínimo
- [ ] Reserva de estoque para pedidos

---

### English

**Estoque API** is a Laravel REST API for managing an electrical-supplies inventory. It has Sanctum token auth with admin and operator roles, transactional stock movements with row locking (stock can never go negative), an append-only movement ledger, weighted average cost, and reports. OpenAPI docs are generated automatically with Scramble. The 34 Pest tests run on SQLite and MySQL in CI. To run it, use `composer setup && composer dev`, or `docker compose up -d`.

---

Feito por **Náthally Lima Arruda** · [Portfólio](https://nathallydev.github.io/Portfolio/) · [GitHub](https://github.com/NathallyDev)

Licença [MIT](LICENSE).
