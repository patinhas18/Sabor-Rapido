# Guia de Defesa — Sistema Web do Restaurante Buvane

## 1. Apresentação em 1 minuto
> "Desenvolvemos um sistema web para o restaurante **Buvane** (Belo Horizonte) que permite aos clientes ver o menu, encomendar a partir de casa (levantamento ou delivery) e acompanhar o pedido. O restaurante gere pedidos, cozinha, entregas, pagamentos e vendas através de painéis separados por perfil: **Cliente, Administrador, Funcionário e Entregador**. Usámos HTML5, CSS3, Bootstrap 5, JavaScript, PHP com PDO e MySQL."

**Problema:** o restaurante recebe encomendas por telefone, sem registo organizado do estado, das entregas nem das vendas.
**Solução:** um sistema único onde cada pedido segue um fluxo controlado de estados, com histórico e notificações.

## 2. Arquitetura

```
Navegador (HTML + Bootstrap + JS)
      │  pedido HTTP (GET/POST)
      ▼
Página PHP (ex.: checkout.php)
   [1] Controlo de acesso ──► includes/functions.php (exigir_perfil)
   [2] Processar formulário ─► valida CSRF + dados ─► grava na BD
   [3] Carregar dados ───────► includes/db.php (PDO, consultas preparadas)
   [4] Vista HTML ───────────► includes/header.php + conteúdo + footer.php
      │
      ▼
MySQL (12 tabelas)
```

Cada página PHP segue sempre a mesma ordem, marcada com `[1] [2] [3] [4]` nos comentários: **acesso → processar POST → carregar dados → mostrar HTML**. Isto facilita a leitura e a explicação.

## 3. Mapa dos ficheiros (o que dizer de cada um)

| Ficheiro | O que faz | Conceito a explicar |
|---|---|---|
| `config/config.php` | Dados da BD, `BASE_URL`, moeda | Configuração num só sítio |
| `includes/init.php` | Inicia sessão e carrega o resto | Ponto de arranque comum |
| `includes/db.php` | Ligação PDO + `q()` | Consultas preparadas (SQL Injection) |
| `includes/functions.php` | Segurança, autenticação, carrinho, **estados dos pedidos**, upload | Lógica de negócio centralizada |
| `includes/header.php` / `footer.php` | Layout comum e menu por perfil | Reutilização de código |
| `login.php`, `registo.php`, `logout.php` | Autenticação | Sessões, `password_hash/verify` |
| `index.php`, `menu.php` | Catálogo, pesquisa, filtro, promoções | JOIN + subconsulta de promoção |
| `carrinho.php` | Carrinho na sessão | `$_SESSION`, validação de disponibilidade |
| `checkout.php` | Cria o pedido | **Transação** (tudo ou nada) |
| `cliente/*` | Histórico, acompanhamento, notificações, perfil | Cada cliente só vê o que é seu |
| `funcionario/index.php` | Painel de 3 colunas | Botões conforme permissões |
| `entregador/index.php` | Entregas atribuídas | Regra: só as suas entregas |
| `admin/*` | CRUD, pedidos, pagamentos, relatórios | Controlo total |
| `api/*.php` + `assets/js/app.js` | Atualização automática | Polling com `fetch` |
| `database/schema.sql` | Tabelas + menu real | Modelo relacional, chaves estrangeiras |

## 4. Procedimentos principais, passo a passo

### 4.1 Login (`login.php`)
1. O formulário envia email e palavra-passe por POST, com o token CSRF.
2. `csrf_check()` valida o token.
3. Procura-se o utilizador pelo email (consulta preparada).
4. `password_verify()` compara com o hash guardado (bcrypt). A palavra-passe nunca fica em texto.
5. `session_regenerate_id(true)` muda o ID da sessão (evita fixação de sessão).
6. Guarda-se só `$_SESSION['uid']`.
7. Redireciona para o painel do perfil (`home_do_perfil()`).

### 4.2 Fazer um pedido (`carrinho.php` → `checkout.php`)
1. O carrinho vive na **sessão**: `$_SESSION['carrinho'][id_prato] = quantidade`. O visitante não precisa de conta para o montar.
2. No `checkout.php`, `exigir_perfil(['cliente'])` manda para o login se for preciso, e o carrinho mantém-se.
3. O servidor **recalcula os preços na BD** (nunca confia no navegador) e revalida a disponibilidade.
4. Total = subtotal + taxa de entrega (só em delivery).
5. **Transação:** insere em `pedidos`, `itens_pedido` (com nome e preço da altura), `pagamentos` (pendente), `historico_estados` e `notificacoes`. Se algo falhar, `rollBack()` desfaz tudo.
6. Limpa o carrinho e redireciona para o acompanhamento (padrão Post/Redirect/Get).

### 4.3 Máquina de estados (`mudar_estado()` em `functions.php`)
```
recebido → confirmado → em_preparacao → pronto ─┬─► concluido            (levantamento)
   │            │              │                 └─► saiu_entrega → entregue   (delivery)
   └─► rejeitado / cancelado (em qualquer fase antes de "pronto")
```
Três validações antes de gravar: (a) a transição existe em `transicoes()`, (b) o perfil pode aplicá-la em `estados_permitidos()`, (c) o tipo de entrega é compatível. Depois, numa transação: atualiza o pedido, grava no histórico, sincroniza `entregas`, marca o pagamento em numerário como pago ao entregar e notifica o cliente.

### 4.4 Atribuir entregador (`admin/pedido.php`)
Só em pedidos delivery ainda não saídos. Faz um UPSERT em `entregas` (`pedido_id` é UNIQUE) e notifica o entregador e o cliente. Sem entregador atribuído, ninguém pode marcar "Saiu para entrega".

### 4.5 Atualização automática
`vigiar()` (JavaScript) chama `api/painel.php` ou `api/estado.php` a cada 10–15 s. A API devolve um hash do estado atual; se mudar, a página recarrega. É polling, uma solução simples sem WebSockets.

## 5. Segurança — ameaça, defesa e onde está

| Ameaça | Defesa | Onde |
|---|---|---|
| SQL Injection | Consultas preparadas (PDO, `?`) | `includes/db.php` → `q()` |
| XSS | `htmlspecialchars` em toda a saída | `e()` em `functions.php` |
| CSRF | Token por sessão em todos os POST | `csrf_field()`, `csrf_check()` |
| Palavras-passe expostas | `password_hash` (bcrypt) | `registo.php`, `login.php` |
| Fixação de sessão | `session_regenerate_id` | `login.php`, `registo.php` |
| Acesso indevido a painéis | `exigir_perfil()` em cada página | todas as páginas protegidas |
| Ver pedidos de outros | `WHERE cliente_id = ?` / `entregador_id = ?` | `cliente/*`, `entregador/*` |
| Upload malicioso | extensão + tamanho + `getimagesize`; PHP bloqueado em `uploads/` | `upload_imagem()`, `uploads/.htaccess` |
| Redirecionamento externo | `safe_next()` só aceita caminhos relativos | `functions.php` |
| Pedidos incompletos | Transações | `checkout.php`, `mudar_estado()` |

## 6. Roteiro de demonstração (≈10 min)

1. **Início** (visitante): página inicial, promoções e combos, menu, pesquisa "pizza", filtro por categoria.
2. **Carrinho:** adicionar o Combo Família e uma pizza, alterar quantidades.
3. **Finalizar:** surge o login → entrar como cliente → escolher delivery → pagamento → confirmar.
4. **Funcionário** (`funcionario@…`): o pedido aparece em "Novos" → Confirmar → Iniciar preparação → Marcar como pronto.
5. **Administrador:** abrir o pedido → atribuir entregador → mostrar o histórico de estados e o pagamento.
6. **Entregador:** vê só a sua entrega, com morada e contacto → "Saiu para entrega" → "Confirmar entrega".
7. **Cliente:** acompanhamento atualizado sozinho e notificações.
8. **Administrador:** relatório de vendas e atividades.
9. **Segurança:** tentar abrir `/admin/` como funcionário (é recusado).

Contas: `admin@`, `funcionario@`, `entregador@`, `cliente@` + `restaurante.co.mz` (palavras-passe no `DOCUMENTACAO.md`).

## 7. Perguntas prováveis e respostas

1. **Porque PHP com PDO e não MySQLi?** PDO usa consultas preparadas de forma uniforme e permite mudar de SGBD com poucas alterações.
2. **Como evitam SQL Injection?** Nunca se junta texto do utilizador ao SQL; usam-se parâmetros `?`.
3. **Como guardam as palavras-passe?** Com `password_hash` (bcrypt, com sal automático); a verificação é com `password_verify`.
4. **O que é CSRF e como se defendem?** É um site externo submeter um formulário em nome do utilizador autenticado; cada formulário leva um token secreto da sessão e o servidor recusa pedidos sem ele.
5. **Como controlam as permissões?** No servidor, em cada página, com `exigir_perfil()`; esconder botões é só estética. As ações sobre pedidos são validadas por `mudar_estado()`.
6. **Porque o carrinho está na sessão?** Evita gravar na BD pedidos que podem nunca ser finalizados e permite navegar sem conta.
7. **Para que serve a transação?** Garante que o pedido, os itens, o pagamento e o histórico ficam todos gravados, ou nenhum.
8. **Porque `itens_pedido` guarda nome e preço?** Para o histórico não mudar quando o preço ou o prato mudam (RN2).
9. **Como atualizam os painéis sem recarregar à mão?** Polling com `fetch` a cada 10–15 s; recarrega só se o hash dos pedidos mudar.
10. **Como funcionam as promoções?** Há promoções por percentagem e período (tabela `promocoes`, aplicadas em `pratos_sql()`) e combos como pratos na categoria "Promoções e Combos".
11. **E se o entregador tentar entregar um pedido de outro?** `mudar_estado()` compara `entregas.entregador_id` com o utilizador logado e recusa.
12. **O pagamento é online?** Não: regista o método e a referência e o administrador valida. A integração automática com M-Pesa/e-Mola é trabalho futuro.
13. **Porque 4 perfis numa só tabela `usuarios`?** Os dados são os mesmos; o campo `perfil` distingue e simplifica o login. As permissões são aplicadas no PHP.

## 8. Limitações e trabalho futuro
Sem pagamento automático (M-Pesa/e-Mola/bancos), sem SMS/email, sem mapa ou rastreio GPS, sem recuperação de palavra-passe por email, sem avaliações. O polling poderia ser trocado por WebSockets e as fotos reais dos pratos podem ser carregadas pelo administrador.

## 9. Conceitos para rever
Sessão e cookies · PDO e consultas preparadas · `password_hash` · XSS, CSRF e SQL Injection · Transações (ACID) · Chaves estrangeiras (`RESTRICT`, `CASCADE`, `SET NULL`) · Máquina de estados · Padrão Post/Redirect/Get · `fetch` e JSON · Bootstrap responsivo.
