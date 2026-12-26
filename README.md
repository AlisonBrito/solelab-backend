# SoleLab: API

API REST da **SoleLab**, uma loja fictícia de sneakers criada como projeto de portfólio. Cuida do catálogo, das contas, dos pedidos, do estoque e do pagamento em modo de teste com o Mercado Pago.

- **Site:** https://solelab-frontend.vercel.app
- **API:** https://solelab-api.onrender.com/api/products
- **Repositório do site:** [solelab-frontend](https://github.com/AlisonBrito/solelab-frontend), com os prints, a história do projeto e o passo a passo da compra de teste

> A hospedagem gratuita desliga a API após 15 minutos sem visitas. O primeiro acesso pode levar cerca de 1 minuto.

## Tecnologias

- **PHP 8.5** e **Laravel 13**, com Eloquent
- **Laravel Sanctum** para autenticação por token
- **PostgreSQL** (Neon) em produção e **SQLite** no desenvolvimento
- **Mercado Pago** (Checkout Pro), em modo de teste
- **Pest** para os testes automatizados
- **Docker** com Apache, publicado no **Render**

## Como o pagamento funciona

```mermaid
sequenceDiagram
    participant C as Cliente (site)
    participant A as API
    participant M as Mercado Pago
    C->>A: Cria o pedido (variantes e quantidades)
    A->>A: Calcula o total e reserva o estoque
    A-->>C: Pedido pendente
    C->>A: Pede o link de pagamento
    A->>M: Cria a cobrança com o valor do banco
    M-->>A: Link do checkout
    A-->>C: Link do checkout
    C->>M: Paga
    M->>A: Webhook assinado
    A->>M: Consulta a cobrança
    A->>A: Confere pedido e valor, marca como pago
```

## Decisões técnicas

- **O preço nunca vem do frontend.** O checkout recebe só o ID da variante e a quantidade. O servidor busca o preço e calcula o total.
- **Estoque sem venda dupla.** O estoque é conferido e descontado em um único `UPDATE ... WHERE stock >= quantidade`. Se duas pessoas disputam o último par, só uma consegue.
- **Tudo ou nada.** O pedido é criado em uma transação: se um item falhar, nada é gravado.
- **Só o webhook validado confirma o pagamento.** A API confere a assinatura HMAC, consulta a cobrança no Mercado Pago e compara pedido, moeda e valor. A página de retorno nunca muda o status.
- **Avisos repetidos não têm efeito**, porque o pedido só muda de status se ainda estiver pendente.
- **Pedidos não pagos são cancelados** por um comando agendado, que devolve os itens ao estoque. Se um pagamento chegar depois do cancelamento, a API pede o estorno.
- **Cada cliente só vê os próprios pedidos.**
- **Tentativas de login limitadas** a 5 por minuto para cada conta e origem, para dificultar a descoberta de senhas.
- **CORS restrito** ao endereço do site.

## Rotas

| Método | Rota | Login | Descrição |
|---|---|---|---|
| GET | `/api/products` | | Lista com busca, filtros, ordenação e paginação |
| GET | `/api/products/{id}` | | Produto com tamanhos, cores e estoque |
| GET | `/api/categories` | | Categorias |
| GET | `/api/filters` | | Opções disponíveis para os filtros |
| POST | `/api/register` | | Cadastro |
| POST | `/api/login` | | Login |
| POST | `/api/logout` | sim | Encerra a sessão |
| GET | `/api/user` | sim | Usuário logado |
| GET | `/api/orders` | sim | Pedidos do usuário |
| POST | `/api/orders` | sim | Cria um pedido |
| GET | `/api/orders/{id}` | sim | Detalhes de um pedido |
| POST | `/api/orders/{id}/payment` | sim | Link de pagamento |
| POST | `/api/webhooks/mercadopago` | assinatura | Aviso de pagamento |

Parâmetros de `/api/products`: `q`, `brand`, `size`, `color`, `min_price`, `max_price`, `sort` (`relevance`, `price_asc`, `price_desc`, `newest`), `page` e `per_page`. Marca, tamanho e cor aceitam vários valores separados por vírgula.

Envie o cabeçalho `Accept: application/json` em todas as requisições.

## Como rodar

Você precisa de PHP 8.4 ou superior (com a extensão do SQLite), Composer e Node.js.

```bash
git clone https://github.com/AlisonBrito/solelab-backend.git
cd solelab-backend
composer install
npm install
```

Copie o `.env.example` para um arquivo chamado `.env` e crie o arquivo vazio `database/database.sqlite`. Depois:

```bash
php artisan key:generate
php artisan migrate --seed
composer run dev
```

A API abre em `http://127.0.0.1:8000`, com o catálogo e o usuário `alison@teste.com` / `senha12345`.

Para testar o pagamento, preencha no `.env` o `MERCADOPAGO_ACCESS_TOKEN` e o `MERCADOPAGO_WEBHOOK_SECRET` de uma aplicação de teste do Mercado Pago. O webhook precisa de um endereço HTTPS público, como o de um túnel.

## Testes

```bash
php artisan test
```

Cobrem a disputa pelo estoque, o limite de tentativas de login, a criação do pagamento, a assinatura e as regras do webhook, o cancelamento automático, a busca, o CORS e as mensagens em português.

## Limitações conhecidas

- O cancelamento automático só roda com a API acordada.
- A busca não ignora acentos: `tenis` não encontra `tênis`.
- Os tokens de login não expiram sozinhos.
- Não há painel administrativo: o catálogo é criado por um seeder.

## Autor

**Alison Brito**: [github.com/AlisonBrito](https://github.com/AlisonBrito)
