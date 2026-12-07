<?php
/**
 * ==============================================================
 * FICHEIRO : includes/functions.php
 * PERFIL   : Todos
 * FUNÇÃO   : Biblioteca central: segurança (XSS, CSRF), autenticação e permissões, carrinho, MÁQUINA DE ESTADOS dos pedidos, upload de imagens.
 * TABELAS  : usuarios, pratos, promocoes, pedidos, entregas, pagamentos, notificacoes, historico_estados, atividades, configuracoes
 * NOTAS    : As páginas são finas: a lógica de negócio importante está aqui (ver mudar_estado()).
 * ==============================================================
 */
// ================= Utilitários =================
// e(): escapa HTML (htmlspecialchars) -> proteção contra XSS. Usar em TODO o texto vindo da BD ou do utilizador.
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
// url(): monta o endereço completo de uma página a partir de BASE_URL (config.php).
function url($p = '') { return BASE_URL . '/' . ltrim($p, '/'); }
// redirect(): envia o cabeçalho Location e termina (exit). Usado depois de gravar dados (padrão PRG).
function redirect($p) {
    header('Location: ' . (preg_match('#^https?://#', $p) ? $p : url($p)));
    exit;
}
function redirect_self() { header('Location: ' . $_SERVER['REQUEST_URI']); exit; }
// moeda(): formata valores em MT, ex.: 1.500,00 MT.
function moeda($v) { return number_format((float)$v, 2, ',', '.') . ' ' . MOEDA; }
function post($k, $d = '') { return isset($_POST[$k]) ? trim($_POST[$k]) : $d; }
function get($k, $d = '') { return isset($_GET[$k]) ? trim($_GET[$k]) : $d; }
function is_post() { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function dec($v) { return (float)str_replace(',', '.', $v); }
function dh($d) { return $d ? date('d/m/Y H:i', strtotime($d)) : '-'; }

// flash(): mensagens de sucesso/erro guardadas na sessão e mostradas UMA vez no header.php.
function flash($tipo = null, $msg = null) {
    if ($tipo !== null) { $_SESSION['flash'][] = array($tipo, $msg); return; }
    $f = isset($_SESSION['flash']) ? $_SESSION['flash'] : array();
    unset($_SESSION['flash']);
    return $f;
}

// ================= CSRF =================
// CSRF: cada formulário leva um token secreto da sessão; csrf_check() recusa POSTs sem token válido
// (impede que outro site submeta formulários em nome do utilizador).
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(function_exists('random_bytes') ? random_bytes(16) : openssl_random_pseudo_bytes(16));
    }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    $t = isset($_POST['csrf']) ? $_POST['csrf'] : '';
    if (!hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        die('Pedido inválido (token CSRF). Volte atrás e tente novamente.');
    }
}

// ================= Configurações / atividades / notificações =================
// Definições do restaurante (nome, taxa de entrega, contactos) guardadas na tabela configuracoes (chave/valor).
function config_get($k, $d = '') {
    $v = q("SELECT valor FROM configuracoes WHERE chave=?", array($k))->fetchColumn();
    return $v === false ? $d : $v;
}
function config_set($k, $v) {
    q("INSERT INTO configuracoes(chave,valor) VALUES(?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)", array($k, $v));
}
// log_atividade(): regista quem fez o quê (tabela atividades) -> auditoria.
function log_atividade($acao) {
    $u = usuario_atual();
    q("INSERT INTO atividades(usuario_id,acao) VALUES(?,?)", array($u ? $u['id'] : null, $acao));
}
// notificar(): cria uma mensagem na tabela notificacoes para um utilizador.
function notificar($uid, $pid, $msg) {
    q("INSERT INTO notificacoes(usuario_id,pedido_id,mensagem) VALUES(?,?,?)", array($uid, $pid, $msg));
}

// ================= Autenticação =================
// usuario_atual(): devolve o utilizador autenticado (ou null). Lê $_SESSION["uid"] e confirma na BD que a conta existe e está ativa.
function usuario_atual($reset = false) {
    static $u = false;
    if ($reset) { $u = false; }
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $r = q("SELECT id,nome,email,telefone,perfil,ativo FROM usuarios WHERE id=?", array($_SESSION['uid']))->fetch();
            if ($r && $r['ativo']) { $u = $r; } else { unset($_SESSION['uid']); }
        }
    }
    return $u;
}
// home_do_perfil(): cada perfil tem o seu painel inicial.
function home_do_perfil($perfil) {
    $m = array('cliente' => 'index.php', 'administrador' => 'admin/index.php',
               'funcionario' => 'funcionario/index.php', 'entregador' => 'entregador/index.php');
    return isset($m[$perfil]) ? $m[$perfil] : 'index.php';
}
// exigir_perfil(): CONTROLO DE ACESSO no servidor. Esconder botões não basta; cada página verifica o perfil.
function exigir_perfil($perfis) {
    $u = usuario_atual();
    if (!$u) {
        $req = $_SERVER['REQUEST_URI'];
        if (strpos($req, BASE_URL) === 0) { $req = substr($req, strlen(BASE_URL)); }
        redirect('login.php?next=' . urlencode(ltrim($req, '/')));
    }
    if (!in_array($u['perfil'], $perfis)) {
        flash('danger', 'Não tem permissão para aceder a essa página.');
        redirect(home_do_perfil($u['perfil']));
    }
    return $u;
}
// safe_next(): só aceita caminhos relativos em ?next= (evita redirecionar o utilizador para sites externos).
function safe_next($n) {
    if ($n !== '' && preg_match('/^[A-Za-z0-9_\-\/\.\?=&%]+$/', $n) && strpos($n, '..') === false && $n[0] !== '/') {
        return $n;
    }
    return '';
}
function perfis() {
    return array('cliente' => 'Cliente', 'administrador' => 'Administrador',
                 'funcionario' => 'Funcionário', 'entregador' => 'Entregador');
}

// ================= Pratos / promoções / carrinho =================
// pratos_sql(): consulta base dos pratos. O LEFT JOIN traz a melhor promoção em vigor e calcula preco_final.
function pratos_sql($where = '1=1', $order = 'p.nome') {
    return "SELECT p.*, c.nome AS categoria, pr.desconto, pr.titulo AS promo_titulo,
            ROUND(p.preco*(1-IFNULL(pr.desconto,0)/100),2) AS preco_final
            FROM pratos p JOIN categorias c ON c.id=p.categoria_id
            LEFT JOIN (SELECT prato_id, MAX(desconto) AS desconto, MIN(titulo) AS titulo
                       FROM promocoes WHERE ativo=1 AND CURDATE() BETWEEN data_inicio AND data_fim
                       GROUP BY prato_id) pr ON pr.prato_id=p.id
            WHERE $where ORDER BY $order";
}
// carrinho_itens(): o carrinho está na sessão (id => quantidade); aqui busca-se à BD o preço ATUAL e calcula-se o subtotal.
function carrinho_itens() {
    $c = isset($_SESSION['carrinho']) ? $_SESSION['carrinho'] : array();
    if (!$c) { return array(array(), 0); }
    $in = implode(',', array_map('intval', array_keys($c)));
    $rows = q(pratos_sql("p.id IN ($in)"))->fetchAll();
    $itens = array(); $sub = 0;
    foreach ($rows as $r) {
        $r['qtd'] = (int)$c[$r['id']];
        $r['total'] = $r['preco_final'] * $r['qtd'];
        $sub += $r['total'];
        $itens[] = $r;
    }
    return array($itens, $sub);
}
// card_prato(): gera o HTML de um cartão de prato (reutilizado na página inicial e no menu).
function card_prato($p) {
    $img = $p['imagem']
        ? '<img src="' . url('uploads/' . e($p['imagem'])) . '" class="card-img-top prato-img" alt="' . e($p['nome']) . '">'
        : '<div class="prato-img placeholder-img">🍽️</div>';
    $tag = $p['desconto'] ? '<span class="badge bg-danger promo-tag">-' . (int)$p['desconto'] . '%</span>' : '';
    $preco = $p['desconto']
        ? '<s class="text-muted small">' . moeda($p['preco']) . '</s> <strong class="text-danger">' . moeda($p['preco_final']) . '</strong>'
        : '<strong>' . moeda($p['preco']) . '</strong>';
    if ($p['disponivel']) {
        $acao = '<form method="post" action="' . url('carrinho.php') . '" class="d-flex gap-2">' . csrf_field() .
            '<input type="hidden" name="acao" value="add"><input type="hidden" name="prato_id" value="' . (int)$p['id'] . '">' .
            '<input type="number" name="qtd" value="1" min="1" max="50" class="form-control form-control-sm" style="width:70px">' .
            '<button class="btn btn-sm btn-primary flex-grow-1">Adicionar</button></form>';
    } else {
        $acao = '<button class="btn btn-sm btn-secondary w-100" disabled>Indisponível</button>';
    }
    return '<div class="col-sm-6 col-lg-4 col-xl-3"><div class="card h-100 shadow-sm position-relative">' . $tag . $img .
        '<div class="card-body d-flex flex-column"><small class="text-muted">' . e($p['categoria']) . '</small>' .
        '<h6 class="card-title">' . e($p['nome']) . '</h6><p class="card-text small flex-grow-1">' . e($p['descricao']) . '</p>' .
        '<div class="mb-2">' . $preco . '</div>' . $acao . '</div></div></div>';
}

// ================= Estados dos pedidos =================
// ESTADOS DO PEDIDO: nome legível e cor do badge Bootstrap para cada um.
function estados() {
    return array(
        'recebido'      => array('Pedido recebido', 'secondary'),
        'confirmado'    => array('Pedido confirmado', 'info'),
        'em_preparacao' => array('Em preparação', 'warning'),
        'pronto'        => array('Pronto', 'primary'),
        'saiu_entrega'  => array('Saiu para entrega', 'primary'),
        'entregue'      => array('Entregue', 'success'),
        'concluido'     => array('Concluído (levantado)', 'success'),
        'cancelado'     => array('Cancelado', 'danger'),
        'rejeitado'     => array('Rejeitado', 'danger')
    );
}
function estado_nome($e) { $s = estados(); return isset($s[$e]) ? $s[$e][0] : $e; }
function estado_badge($e) {
    $s = estados(); $x = isset($s[$e]) ? $s[$e] : array($e, 'secondary');
    return '<span class="badge bg-' . $x[1] . '">' . e($x[0]) . '</span>';
}
// transicoes(): MÁQUINA DE ESTADOS — de cada estado só se pode ir para os estados indicados.
function transicoes() {
    return array(
        'recebido'      => array('confirmado', 'rejeitado', 'cancelado'),
        'confirmado'    => array('em_preparacao', 'cancelado'),
        'em_preparacao' => array('pronto', 'cancelado'),
        'pronto'        => array('concluido', 'saiu_entrega'),
        'saiu_entrega'  => array('entregue')
    );
}
// estados_permitidos(): quais estados cada PERFIL pode aplicar (matriz de permissões).
function estados_permitidos($perfil) {
    $m = array(
        'administrador' => array_keys(estados()),
        'funcionario'   => array('confirmado', 'em_preparacao', 'pronto', 'concluido', 'rejeitado'),
        'entregador'    => array('saiu_entrega', 'entregue'),
        'cliente'       => array('cancelado')
    );
    return isset($m[$perfil]) ? $m[$perfil] : array();
}
// proximos_estados(): cruza transição válida + permissão do perfil + tipo de entrega => botões que cada perfil pode ver.
function proximos_estados($pd, $perfil) {
    $t = transicoes(); $perm = estados_permitidos($perfil); $r = array();
    if (!isset($t[$pd['estado']])) { return $r; }
    foreach ($t[$pd['estado']] as $n) {
        if (!in_array($n, $perm)) { continue; }
        if ($n === 'concluido' && $pd['tipo_entrega'] !== 'levantamento') { continue; }
        if (($n === 'saiu_entrega' || $n === 'entregue') && $pd['tipo_entrega'] !== 'delivery') { continue; }
        if ($perfil === 'cliente' && $pd['estado'] !== 'recebido') { continue; }
        $r[] = $n;
    }
    return $r;
}
function acao_label($e) {
    $m = array('confirmado' => 'Confirmar pedido', 'em_preparacao' => 'Iniciar preparação', 'pronto' => 'Marcar como pronto',
               'concluido' => 'Concluir (cliente levantou)', 'rejeitado' => 'Rejeitar', 'cancelado' => 'Cancelar',
               'saiu_entrega' => 'Saiu para entrega', 'entregue' => 'Confirmar entrega');
    return isset($m[$e]) ? $m[$e] : $e;
}
function form_estado($pid, $novo, $extra = '') {
    $neg = ($novo === 'cancelado' || $novo === 'rejeitado');
    return '<form method="post" class="d-inline" ' . ($neg ? 'onsubmit="return confirm(\'Tem a certeza?\')"' : '') . '>' . csrf_field() .
        '<input type="hidden" name="acao" value="estado"><input type="hidden" name="pedido_id" value="' . (int)$pid . '">' .
        '<input type="hidden" name="novo_estado" value="' . e($novo) . '">' .
        '<button class="btn btn-' . ($neg ? 'outline-danger' : 'success') . ' ' . $extra . '">' . e(acao_label($novo)) . '</button></form>';
}
// tratar_estado_post(): trata o POST "mudar estado" em qualquer painel (evita repetir o mesmo código em 4 sítios).
function tratar_estado_post() {
    if (is_post() && post('acao') === 'estado') {
        csrf_check();
        $r = mudar_estado((int)post('pedido_id'), post('novo_estado'), usuario_atual());
        flash($r[0] ? 'success' : 'danger', $r[1]);
        redirect_self();
    }
}
// mudar_estado(): ÚNICO ponto onde o estado de um pedido muda.
// Passos: 1) pedido existe?  2) transição e permissão válidas?  3) se entrega, há entregador?  4) TRANSAÇÃO que grava tudo.
function mudar_estado($pedido_id, $novo, $user) {
    $pd = q("SELECT * FROM pedidos WHERE id=?", array($pedido_id))->fetch();
    if (!$pd) { return array(false, 'Pedido não encontrado.'); }
    $perfil = $user['perfil'];
    if ($perfil === 'cliente' && $pd['cliente_id'] != $user['id']) { return array(false, 'Pedido não encontrado.'); }
    if (!in_array($novo, proximos_estados($pd, $perfil))) {
        return array(false, 'Ação não permitida para o estado atual (' . estado_nome($pd['estado']) . ').');
    }
    $en = null;
    if ($novo === 'saiu_entrega' || $novo === 'entregue') {
        $en = q("SELECT * FROM entregas WHERE pedido_id=?", array($pedido_id))->fetch();
        if (!$en) { return array(false, 'Atribua primeiro um entregador a este pedido.'); }
        if ($perfil === 'entregador' && $en['entregador_id'] != $user['id']) {
            return array(false, 'Esta entrega não lhe foi atribuída.');
        }
    }
    $msgs = array(
        'confirmado' => 'O seu pedido #%d foi confirmado pelo restaurante.',
        'em_preparacao' => 'O seu pedido #%d está em preparação.',
        'pronto' => $pd['tipo_entrega'] === 'levantamento'
            ? 'O seu pedido #%d está pronto! Pode levantá-lo no restaurante.'
            : 'O seu pedido #%d está pronto e será encaminhado para entrega.',
        'concluido' => 'Pedido #%d concluído. Obrigado pela preferência!',
        'saiu_entrega' => 'O seu pedido #%d saiu para entrega.',
        'entregue' => 'O seu pedido #%d foi entregue. Bom apetite!',
        'cancelado' => 'O pedido #%d foi cancelado.',
        'rejeitado' => 'Lamentamos, o pedido #%d foi rejeitado pelo restaurante.'
    );
    $pdo = db();
    // TRANSAÇÃO: ou grava tudo (estado, histórico, entrega, pagamento, notificação) ou não grava nada.
    $pdo->beginTransaction();
    try {
        // (1) atualiza o estado do pedido
        q("UPDATE pedidos SET estado=? WHERE id=?", array($novo, $pedido_id));
        // (2) regista no histórico (quem, quando, para que estado)
        q("INSERT INTO historico_estados(pedido_id,estado,usuario_id) VALUES(?,?,?)", array($pedido_id, $novo, $user['id']));
        // (3) mantém a tabela entregas sincronizada com o pedido
        if ($novo === 'saiu_entrega') { q("UPDATE entregas SET estado='saiu' WHERE pedido_id=?", array($pedido_id)); }
        if ($novo === 'entregue') { q("UPDATE entregas SET estado='entregue', entregue_em=NOW() WHERE pedido_id=?", array($pedido_id)); }
        // (4) pagamento em numerário passa a "pago" quando o pedido é entregue/concluído (RN6)
        if ($novo === 'entregue' || $novo === 'concluido') {
            q("UPDATE pagamentos SET estado='pago' WHERE pedido_id=? AND metodo='numerario'", array($pedido_id));
        }
        if ($novo === 'cancelado' || $novo === 'rejeitado') {
            q("UPDATE pagamentos SET estado='falhado' WHERE pedido_id=? AND estado='pendente'", array($pedido_id));
        }
        // (5) avisa o cliente da mudança
        if ($perfil !== 'cliente') { notificar($pd['cliente_id'], $pedido_id, sprintf($msgs[$novo], $pedido_id)); }
        // confirma a transação
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        return array(false, 'Erro ao atualizar o pedido.');
    }
    log_atividade('Pedido #' . $pedido_id . ' → ' . estado_nome($novo));
    return array(true, 'Pedido #' . $pedido_id . ': ' . estado_nome($novo) . '.');
}

function metodos_pagamento() {
    return array('numerario' => 'Pagamento na entrega / levantamento (numerário)',
                 'transferencia' => 'Transferência bancária', 'movel' => 'Pagamento móvel (M-Pesa / e-Mola)');
}
function pedido_itens($id) {
    return q("SELECT * FROM itens_pedido WHERE pedido_id=?", array($id))->fetchAll();
}

// ================= Upload de imagens =================
// Devolve nome do ficheiro, null (sem ficheiro) ou false (inválido)
// upload_imagem(): valida extensão, tamanho e o conteúdo REAL (getimagesize) antes de guardar em uploads/. Devolve nome, null (sem ficheiro) ou false (inválido).
function upload_imagem($campo) {
    if (empty($_FILES[$campo]['name']) || $_FILES[$campo]['error'] === UPLOAD_ERR_NO_FILE) { return null; }
    if ($_FILES[$campo]['error'] !== UPLOAD_ERR_OK) { return false; }
    $ext = strtolower(pathinfo($_FILES[$campo]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, array('jpg', 'jpeg', 'png', 'webp', 'gif'))) { return false; }
    if ($_FILES[$campo]['size'] > 3 * 1024 * 1024) { return false; }
    if (!@getimagesize($_FILES[$campo]['tmp_name'])) { return false; }
    $nome = uniqid('prato_') . '.' . $ext;
    if (!move_uploaded_file($_FILES[$campo]['tmp_name'], __DIR__ . '/../uploads/' . $nome)) { return false; }
    return $nome;
}
