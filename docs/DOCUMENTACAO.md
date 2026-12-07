# Sistema Web de Gestão de Pedidos e Entregas de um Restaurante

**Restaurante:** Buvane — Restaurante & Bar · Belo Horizonte, Rua das Hortênsias (paragem Palhota) · Tel. 845 177 958 / 843 015 233
**Slogan:** "Bom comer, boa música, boas memórias!" · Serviços: restaurante, bar, espaço para eventos, Wi-Fi, ambiente agradável.

**Descrição:** plataforma web para consulta de menus, realização de encomendas, gestão de pedidos, controlo da preparação das refeições e gestão de entregas ao domicílio.

**Tecnologias:** HTML5, CSS3, Bootstrap 5, JavaScript (Fetch API), PHP (sem recursos exclusivos do PHP 8; funciona a partir do PHP 5.6/7.x) com PDO, MySQL/MariaDB, XAMPP.

---

## 1. Objetivos

**Objetivo geral:** facilitar a realização de pedidos de comida online, permitindo ao cliente consultar pratos e promoções, encomendar, pagar e acompanhar o estado da encomenda; e ao restaurante gerir pedidos, preparação, entregas e vendas.

**Objetivos específicos**
1. Disponibilizar um menu online com categorias, pesquisa, imagens, preços e promoções.
2. Permitir encomendas com levantamento no restaurante ou delivery.
3. Controlar cada pedido através de estados definidos, com histórico e notificações.
4. Separar responsabilidades em quatro perfis, com permissões verificadas no servidor.
5. Disponibilizar relatórios de vendas e histórico de atividades.

## 2. Âmbito

**Inclui:** catálogo, carrinho, registo/autenticação, pedidos, pagamentos (registo e validação manual), entregas, notificações no painel, relatórios.
**Não inclui (trabalho futuro):** integração automática com M-Pesa/e-Mola/bancos, mapas e rastreio GPS, notificações por SMS/email, aplicação móvel.

## 3. Perfis de utilizador

| Perfil | Função |
|---|---|
| **Cliente** | Consulta o menu, encomenda, paga, acompanha pedidos |
| **Administrador** | Controlo total: pratos, categorias, promoções, utilizadores, pedidos, pagamentos, entregadores, relatórios, definições |
| **Funcionário** | Gere a preparação dos pedidos (acesso limitado) |
| **Entregador** | Vê e conclui apenas as entregas que lhe foram atribuídas |

### 3.1 Matriz de permissões (corrigida)

| Funcionalidade | Visitante | Cliente | Administrador | Funcionário | Entregador |
|---|---|---|---|---|---|
| Consultar menu / promoções | Sim | Sim | Sim | Não¹ | Não¹ |
| Fazer pedidos | Não | Sim | Não | Não | Não |
| Criar conta | Sim | – | Sim² | Não | Não |
| Acompanhar pedidos | Não | Só os seus | Todos | Todos (ativos) | Só atribuídos |
| Confirmar / preparar pedidos | Não | Não | Sim | Sim | Não |
| Concluir levantamento | Não | Não | Sim | Sim | Não |
| Atribuir entregador | Não | Não | Sim | Não | Não |
| Saiu para entrega / Entregue | Não | Não | Sim | Não | Sim (as suas) |
| Cancelar pedido | Não | Só se "recebido" | Sim | Não (só rejeitar) | Não |
| Gerir pratos, categorias, promoções | Não | Não | Sim | Não | Não |
| Gerir utilizadores (funcionários, entregadores) | Não | Não | Sim | Não | Não |
| Gerir pagamentos | Não | Indica referência | Sim | Não | Não |
| Relatórios, atividades, definições | Não | Não | Sim | Não | Não |

¹ Perfis internos usam o seu painel; não fazem pedidos.
² O administrador cria contas internas (funcionário, entregador, administrador).

## 4. Fluxo de funcionamento

1. O cliente entra no site (início, categorias, promoções, mais pedidos). **Não precisa de conta** para navegar nem para montar o carrinho.
2. Adiciona pratos ao carrinho e altera quantidades.
3. Ao finalizar, é pedido que inicie sessão ou crie conta (o carrinho é mantido).
4. Escolhe **levantamento** ou **delivery** (morada obrigatória; taxa de entrega acrescentada).
5. Escolhe o pagamento: numerário (na entrega/levantamento), transferência bancária ou pagamento móvel. Nos dois últimos vê os dados de pagamento e pode indicar a referência.
6. O pedido aparece nos painéis do funcionário e do administrador (atualização automática a cada 10–15 s).
7. O funcionário confirma → "Em preparação" → "Pronto".
8. O cliente é notificado em cada mudança de estado.
9. Levantamento: o funcionário conclui quando o cliente levanta. Delivery: o administrador atribui um entregador; este marca "Saiu para entrega" e "Entregue".

## 4.1 Dados reais carregados (menu do Buvane)

O `schema.sql` já traz o menu real, com 10 categorias e 60 pratos, preços em MT: **Sandes** (8), **Pratos Principais** (10), **Grelhados por Kg** (8), **Petiscos** (9), **Combos de Porções** para 2 e 4 pessoas (4), **Pizzas** (10, de Margarita 500 a Mariscos 900), **Doses Extras** (5), **Extras de Pizza** (3) e **Promoções e Combos** (3).

| Promoção (cartazes) | Preço | Como está no sistema |
|---|---|---|
| Combo Família: 2 pizzas diferentes + 1 frango inteiro (sáb. e dom.) | 1 500 MT | Prato na categoria "Promoções e Combos" |
| Combo Especial: pizza da casa + pizza tradicional + lasanha 400 g (sáb. e dom.) | 1 500 MT | Prato na categoria "Promoções e Combos" |
| Hambúrguer completo + azinhas | 650 MT | Prato na categoria "Promoções e Combos" |
| Domingo é dia de pizza: paga uma, leva duas | — | Aviso na página inicial (Definições → "Aviso de promoção") |

Por preencher pelo administrador: **bebidas** (o menu não indica preços), **taxa de entrega** (valor de exemplo: 100 MT), **dados bancários** e **número M-Pesa/e-Mola**. Os cartazes e o menu em imagem aparecem na página inicial (`assets/img/`).

## 5. Estados e transições dos pedidos

| Estado | Significado | Quem pode avançar | Próximos estados |
|---|---|---|---|
| Pedido recebido | O sistema registou a encomenda | Funcionário, Administrador, Cliente (cancelar) | Confirmado, Rejeitado, Cancelado |
| Pedido confirmado | O restaurante aceitou | Funcionário, Administrador | Em preparação, Cancelado |
| Em preparação | A cozinha está a preparar | Funcionário, Administrador | Pronto, Cancelado |
| Pronto | Refeição pronta | Funcionário/Administrador (levantamento); Entregador/Administrador (delivery) | Concluído (levantamento) ou Saiu para entrega (delivery) |
| Saiu para entrega | Entregador a caminho | Entregador, Administrador | Entregue |
| Entregue | Delivery concluído | – | (final) |
| Concluído | Levantamento concluído | – | (final) |
| Cancelado / Rejeitado | Pedido não realizado | – | (final) |

*Correção ao documento original:* os estados "Levantamento/Concluído" e "Delivery/Saiu para entrega/Entregue" apareciam desformatados; passam a ser dois ramos a partir de "Pronto", conforme o tipo de entrega.

## 6. Regras de negócio

- RN1: pratos indisponíveis não podem ser encomendados (validado ao adicionar e ao finalizar).
- RN2: o preço de cada item é o preço **com promoção em vigor** no momento do pedido e fica guardado (`itens_pedido.preco_unitario`), tal como o nome do prato.
- RN3: total = subtotal + taxa de entrega (só em delivery; valor definido pelo administrador).
- RN4: só se podem fazer transições válidas e permitidas ao perfil (verificado no servidor).
- RN5: o entregador só vê e altera entregas que lhe foram atribuídas; delivery só avança para "Saiu para entrega" depois de atribuído um entregador.
- RN6: pagamento em numerário passa a "pago" automaticamente ao entregar/concluir; transferência e móvel são validados pelo administrador. Pedido cancelado/rejeitado marca o pagamento pendente como "falhado".
- RN7: cada mudança de estado gera registo no histórico e notificação ao cliente.
- RN8: apenas o administrador cria contas internas; o auto-registo cria sempre perfil "cliente".

## 7. Requisitos

**Funcionais:** RF01 menu e categorias · RF02 pesquisa e filtro · RF03 carrinho · RF04 registo e login no checkout · RF05 levantamento/delivery · RF06 métodos de pagamento · RF07 acompanhamento e histórico · RF08 notificações · RF09 painel do funcionário (3 colunas) · RF10 painel do entregador · RF11 gestão de pratos/categorias/promoções · RF12 gestão de utilizadores · RF13 gestão de pedidos e pagamentos · RF14 relatórios por período · RF15 histórico de atividades · RF16 definições do restaurante.

**Não funcionais:** RNF01 palavras-passe com `password_hash` (bcrypt) · RNF02 consultas preparadas (PDO) contra SQL Injection · RNF03 escape de saída (`htmlspecialchars`) contra XSS · RNF04 token CSRF em todos os formulários POST · RNF05 regeneração do ID de sessão no login · RNF06 upload de imagens validado (extensão, tamanho, conteúdo) e execução de PHP bloqueada em `uploads/` · RNF07 interface responsiva (Bootstrap 5) · RNF08 transações na criação e alteração de pedidos.

## 8. Base de dados

Tabelas (as 9 do documento original + 3 novas):

| Tabela | Descrição |
|---|---|
| `usuarios` | Clientes, administradores, funcionários e entregadores (campo `perfil`, `ativo`) |
| `categorias` | Categorias de alimentos |
| `pratos` | Pratos, preço, imagem, disponibilidade |
| `promocoes` | Desconto % por prato com período de validade |
| `pedidos` | Cabeçalho do pedido: subtotal, taxa, total, estado, tipo, morada, contacto |
| `itens_pedido` | Itens com nome e preço no momento da compra |
| `pagamentos` | Método, estado (pendente/pago/falhado) e referência |
| `entregas` | Pedido ↔ entregador, estado da entrega |
| `notificacoes` | Mensagens ao utilizador (lida/não lida) |
| `historico_estados` *(nova)* | Registo de cada mudança de estado |
| `atividades` *(nova)* | Registo de ações dos utilizadores |
| `configuracoes` *(nova)* | Nome, contactos, taxa de entrega, dados de pagamento |

```mermaid
erDiagram
  USUARIOS ||--o{ PEDIDOS : faz
  USUARIOS ||--o{ ENTREGAS : realiza
  USUARIOS ||--o{ NOTIFICACOES : recebe
  CATEGORIAS ||--o{ PRATOS : contem
  PRATOS ||--o{ PROMOCOES : tem
  PRATOS ||--o{ ITENS_PEDIDO : "aparece em"
  PEDIDOS ||--|{ ITENS_PEDIDO : possui
  PEDIDOS ||--|| PAGAMENTOS : tem
  PEDIDOS ||--o| ENTREGAS : gera
  PEDIDOS ||--o{ HISTORICO_ESTADOS : regista
  PEDIDOS ||--o{ NOTIFICACOES : origina
```

*Correções ao modelo original:* `itens_pedido` guarda `nome_prato` e `preco_unitario` (o histórico não muda se o prato for editado/eliminado); `pedidos` guarda `subtotal` e `taxa_entrega`; a relação pagamento↔pedido é 1:1.

## 9. Estrutura do projeto

```
restaurante/
├── index.php, menu.php, carrinho.php, checkout.php
├── login.php, registo.php, logout.php, install.php
├── config/config.php            (ligação à BD, BASE_URL, moeda)
├── includes/                    (init, db, functions, header, footer)
├── cliente/                     (pedidos, pedido, notificacoes, perfil)
├── admin/                       (dashboard, pedidos, pedido, pratos, categorias,
│                                 promocoes, utilizadores, pagamentos,
│                                 relatorios, atividades, definicoes)
├── funcionario/index.php        (painel de 3 colunas)
├── entregador/index.php         (entregas atribuídas + histórico)
├── api/                         (estado.php, painel.php — atualização automática)
├── assets/css, assets/js
├── uploads/                     (imagens dos pratos)
└── database/schema.sql
```

## 10. Instalação (XAMPP)

1. Copie a pasta `restaurante` para `C:\xampp\htdocs\`.
2. Inicie **Apache** e **MySQL** no painel do XAMPP.
3. No phpMyAdmin, separador **SQL**, cole e execute o conteúdo de `database/schema.sql` (executar uma só vez). Se já tinha uma versão anterior, **apague primeiro a base `restaurante`** para carregar o menu real do Buvane.
4. Se necessário, ajuste `config/config.php` (utilizador/palavra-passe da BD; `BASE_URL` = nome da pasta).
5. Abra `http://localhost/restaurante/install.php`: cria (ou repõe) as contas iniciais e define o restaurante como Buvane, Belo Horizonte. **Depois, apague `install.php`.**
6. Abra `http://localhost/restaurante/`.
7. O Bootstrap é carregado por CDN: é preciso Internet (ou descarregue o Bootstrap para `assets/`).

**Contas iniciais** (altere as palavras-passe):

| Perfil | Email | Palavra-passe |
|---|---|---|
| Administrador | admin@restaurante.co.mz | Admin@123 |
| Funcionário | funcionario@restaurante.co.mz | Func@123 |
| Entregador | entregador@restaurante.co.mz | Entrega@123 |
| Cliente | cliente@restaurante.co.mz | Cliente@123 |

**Resolução de problemas no login**
- O login usa o **email completo** (ex.: `admin@restaurante.co.mz`), não apenas "admin".
- Se aparecer "Ainda não existem contas" ou a palavra-passe falhar, abra `install.php`. Se já o executou antes, apague `config/instalado.lock` e abra-o outra vez: as quatro contas são repostas com as palavras-passe da tabela acima.
- Confirme que o schema foi importado na base `restaurante` e que `config/config.php` tem o utilizador/palavra-passe corretos do MySQL.
- O nome e a morada podem ser alterados em Administrador → Definições.

## 11. Plano de testes

| # | Teste | Resultado esperado |
|---|---|---|
| 1 | Pesquisar "camarão" no menu | Mostra o prato |
| 2 | Adicionar prato indisponível | Rejeitado |
| 3 | Finalizar sem sessão | Redireciona para login e mantém o carrinho |
| 4 | Delivery sem morada | Erro de validação |
| 5 | Funcionário tenta abrir `/admin/` | Redirecionado, sem acesso |
| 6 | Entregador marca "saiu" sem atribuição | Recusado |
| 7 | Concluir pedido delivery como "levantamento" | Recusado |
| 8 | Ciclo completo: recebido → … → entregue | Histórico, notificações e pagamento (numerário) atualizados |
| 9 | Formulário POST sem token CSRF | Erro 400 |
| 10 | Cliente tenta abrir pedido de outro cliente | "Pedido não encontrado" |

Os testes 1, 3–8 e 10 foram executados com sucesso numa instalação real (PHP + MariaDB).

## 12. Plano de desenvolvimento (seguido)

1. Levantamento de requisitos · 2. Modelação UML · 3. Modelação da BD · 4. Interface pública · 5. Registo e autenticação · 6. Perfis e permissões · 7. Menu e carrinho · 8. Pedidos · 9. Painel administrativo · 10. Painel do funcionário · 11. Painel do entregador · 12. Notificações e pagamentos · 13. Testes · 14. Publicação (HTTPS, alterar palavras-passe, `display_errors` desligado, apagar `install.php`).

## 13. Melhorias futuras

Integração com M-Pesa/e-Mola, SMS/email, mapa e rastreio do entregador, avaliações de pratos, recuperação de palavra-passe por email, exportação PDF/Excel dos relatórios, multi-restaurante.
