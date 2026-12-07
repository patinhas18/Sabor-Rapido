<?php
/**
 * ==============================================================
 * FICHEIRO : entregador/index.php
 * PERFIL   : Entregador
 * FUNÇÃO   : Entregas atribuídas ao entregador + histórico das suas entregas.
 * TABELAS  : entregas, pedidos, pagamentos, itens_pedido
 * NOTAS    : Só mostra entregas com entregas.entregador_id = utilizador logado.
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
$u = exigir_perfil(array('entregador'));
tratar_estado_post();
// Só entregas ATRIBUÍDAS a este entregador (e.entregador_id = utilizador logado) -> regra RN5
$ativas = q("SELECT p.*, c.nome AS cliente, e.estado AS ent_estado, pg.metodo, pg.estado AS pag_estado
             FROM entregas e JOIN pedidos p ON p.id=e.pedido_id JOIN usuarios c ON c.id=p.cliente_id JOIN pagamentos pg ON pg.pedido_id=p.id
             WHERE e.entregador_id=? AND e.estado<>'entregue' AND p.estado IN ('confirmado','em_preparacao','pronto','saiu_entrega') ORDER BY p.id", array($u['id']))->fetchAll();
$hist = q("SELECT p.id, p.total, e.entregue_em, c.nome AS cliente, p.morada FROM entregas e JOIN pedidos p ON p.id=e.pedido_id JOIN usuarios c ON c.id=p.cliente_id
           WHERE e.entregador_id=? AND e.estado='entregue' ORDER BY e.entregue_em DESC LIMIT 50", array($u['id']))->fetchAll();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Minhas entregas';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">🛵 Entregas atribuídas</h3>
<?php if (!$ativas): ?><div class="alert alert-info">Não tem entregas pendentes.</div><?php endif; ?>
<div class="row g-3 mb-5">
<?php foreach ($ativas as $p): $itens = pedido_itens($p['id']); ?>
  <div class="col-md-6 col-xl-4"><div class="card shadow-sm h-100"><div class="card-body">
    <div class="d-flex justify-content-between"><strong>Pedido #<?php echo (int)$p['id']; ?></strong><?php echo estado_badge($p['estado']); ?></div>
    <p class="mb-1 mt-2"><strong>Cliente:</strong> <?php echo e($p['cliente']); ?></p>
    <p class="mb-1"><strong>Contacto:</strong> <a href="tel:<?php echo e(preg_replace('/\s+/', '', $p['contacto'])); ?>"><?php echo e($p['contacto']); ?></a></p>
    <p class="mb-1"><strong>Morada:</strong> <?php echo e($p['morada']); ?></p>
    <ul class="ps-3 small"><?php foreach ($itens as $i): ?><li><?php echo (int)$i['quantidade']; ?> × <?php echo e($i['nome_prato']); ?></li><?php endforeach; ?></ul>
    <?php if ($p['metodo'] === 'numerario' && $p['pag_estado'] !== 'pago'): ?><div class="alert alert-warning py-1 small">💵 Cobrar na entrega: <strong><?php echo moeda($p['total']); ?></strong></div><?php else: ?><div class="small text-muted mb-2">Total: <?php echo moeda($p['total']); ?> (<?php echo e($p['pag_estado']); ?>)</div><?php endif; ?>
    <?php
      $prox = proximos_estados($p, 'entregador');
      foreach ($prox as $n) { echo form_estado($p['id'], $n, 'btn-sm me-1'); }
      if (!$prox) { echo '<span class="small text-muted">Aguarde: o restaurante ainda está a preparar o pedido.</span>'; }
    ?>
  </div></div></div>
<?php endforeach; ?>
</div>
<h4>Histórico de entregas</h4>
<div class="table-responsive"><table class="table table-sm bg-white">
  <thead><tr><th>#</th><th>Cliente</th><th>Morada</th><th>Total</th><th>Entregue em</th></tr></thead>
  <tbody><?php foreach ($hist as $h): ?><tr><td>#<?php echo (int)$h['id']; ?></td><td><?php echo e($h['cliente']); ?></td><td><?php echo e($h['morada']); ?></td><td><?php echo moeda($h['total']); ?></td><td><?php echo dh($h['entregue_em']); ?></td></tr><?php endforeach; ?></tbody>
</table></div>
<?php $extra_js = '<script>vigiar(' . json_encode(url('api/painel.php')) . ', 10000);</script>'; require __DIR__ . '/../includes/footer.php'; ?>
