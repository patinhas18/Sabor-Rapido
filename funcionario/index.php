<?php
/**
 * ==============================================================
 * FICHEIRO : funcionario/index.php
 * PERFIL   : Funcionário (e Administrador)
 * FUNÇÃO   : Painel de cozinha em 3 colunas: Novos / Em preparação / Prontos.
 * TABELAS  : pedidos, itens_pedido, entregas
 * NOTAS    : Botões vêm de proximos_estados(): o funcionário só vê o que pode fazer.
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
exigir_perfil(array('funcionario', 'administrador'));
// Se foi clicado um botão de estado: valida permissão e transição e grava (ver includes/functions.php)
tratar_estado_post();
$lista = q("SELECT p.*, u.nome AS cliente FROM pedidos p JOIN usuarios u ON u.id=p.cliente_id
            WHERE p.estado IN ('recebido','confirmado','em_preparacao','pronto') ORDER BY p.id")->fetchAll();
// Separa os pedidos nas 3 colunas do painel
$col = array('novos' => array(), 'prep' => array(), 'prontos' => array());
foreach ($lista as $p) {
    if ($p['estado'] === 'recebido' || $p['estado'] === 'confirmado') { $col['novos'][] = $p; }
    elseif ($p['estado'] === 'em_preparacao') { $col['prep'][] = $p; }
    else { $col['prontos'][] = $p; }
}
// cartao(): desenha um pedido. Os botões vêm de proximos_estados() -> só aparece o que este perfil pode fazer.
function cartao($p) {
    $itens = pedido_itens($p['id']);
    $en = $p['tipo_entrega'] === 'delivery' ? q("SELECT u.nome FROM entregas e JOIN usuarios u ON u.id=e.entregador_id WHERE e.pedido_id=?", array($p['id']))->fetch() : null;
    echo '<div class="card mb-3 shadow-sm"><div class="card-body">';
    echo '<div class="d-flex justify-content-between"><strong>#' . (int)$p['id'] . '</strong>' . estado_badge($p['estado']) . '</div>';
    echo '<div class="small text-muted">' . e($p['cliente']) . ' · ' . dh($p['criado_em']) . '</div>';
    echo '<div class="my-1"><span class="badge bg-' . ($p['tipo_entrega'] === 'delivery' ? 'dark' : 'secondary') . '">' . ($p['tipo_entrega'] === 'delivery' ? '🛵 Delivery' : '🏪 Levantamento') . '</span></div>';
    echo '<ul class="mb-2 ps-3">';
    foreach ($itens as $i) { echo '<li>' . (int)$i['quantidade'] . ' × ' . e($i['nome_prato']) . '</li>'; }
    echo '</ul>';
    if ($p['observacoes']) { echo '<div class="alert alert-warning py-1 small">📝 ' . e($p['observacoes']) . '</div>'; }
    foreach (proximos_estados($p, usuario_atual()['perfil']) as $n) { echo form_estado($p['id'], $n, 'btn-sm me-1 mb-1'); }
    if ($p['estado'] === 'pronto' && $p['tipo_entrega'] === 'delivery') {
        echo '<div class="small text-muted">' . ($en ? 'Entregador: ' . e($en['nome']) : 'A aguardar atribuição de entregador (administrador).') . '</div>';
    }
    echo '</div></div>';
}
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Painel do funcionário';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Painel de pedidos</h3>
<div class="row g-3">
  <div class="col-lg-4"><div class="kanban-col"><h5>🆕 Novos pedidos (<?php echo count($col['novos']); ?>)</h5><?php foreach ($col['novos'] as $p) { cartao($p); } ?></div></div>
  <div class="col-lg-4"><div class="kanban-col"><h5>👨‍🍳 Em preparação (<?php echo count($col['prep']); ?>)</h5><?php foreach ($col['prep'] as $p) { cartao($p); } ?></div></div>
  <div class="col-lg-4"><div class="kanban-col"><h5>✅ Prontos (<?php echo count($col['prontos']); ?>)</h5><?php foreach ($col['prontos'] as $p) { cartao($p); } ?></div></div>
</div>
<?php $extra_js = '<script>vigiar(' . json_encode(url('api/painel.php')) . ', 10000);</script>'; require __DIR__ . '/../includes/footer.php'; ?>
