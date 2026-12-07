<?php
/**
 * ==============================================================
 * FICHEIRO : admin/index.php
 * PERFIL   : Administrador
 * FUNÇÃO   : Dashboard: vendas, contagens por estado, últimos pedidos e pratos mais pedidos.
 * TABELAS  : pedidos, itens_pedido
 * NOTAS    : Venda = pedido em estado entregue ou concluído.
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
exigir_perfil(array('administrador'));
// Só pedidos entregues/concluídos contam como VENDA
$ok = "estado IN ('entregue','concluido')";
$s = array(
    'Vendas hoje' => moeda(q("SELECT IFNULL(SUM(total),0) FROM pedidos WHERE $ok AND DATE(criado_em)=CURDATE()")->fetchColumn()),
    'Vendas totais' => moeda(q("SELECT IFNULL(SUM(total),0) FROM pedidos WHERE $ok")->fetchColumn()),
    'Total de pedidos' => q("SELECT COUNT(*) FROM pedidos")->fetchColumn(),
    'Pedidos pendentes' => q("SELECT COUNT(*) FROM pedidos WHERE estado IN ('recebido','confirmado','em_preparacao','pronto','saiu_entrega')")->fetchColumn(),
    'Pedidos concluídos' => q("SELECT COUNT(*) FROM pedidos WHERE $ok")->fetchColumn(),
    'Cancelados/rejeitados' => q("SELECT COUNT(*) FROM pedidos WHERE estado IN ('cancelado','rejeitado')")->fetchColumn()
);
$ultimos = q("SELECT p.*, u.nome AS cliente FROM pedidos p JOIN usuarios u ON u.id=p.cliente_id ORDER BY p.id DESC LIMIT 10")->fetchAll();
$top = q("SELECT i.nome_prato, SUM(i.quantidade) q FROM itens_pedido i JOIN pedidos p ON p.id=i.pedido_id
          WHERE p.estado NOT IN ('cancelado','rejeitado') GROUP BY i.nome_prato ORDER BY q DESC LIMIT 5")->fetchAll();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Dashboard</h3>
<div class="row g-3 mb-4">
<?php foreach ($s as $k => $v): ?>
  <div class="col-6 col-lg-4 col-xl-2"><div class="card shadow-sm stat-card"><div class="card-body"><div class="text-muted small"><?php echo e($k); ?></div><div class="fs-4 fw-bold"><?php echo e($v); ?></div></div></div></div>
<?php endforeach; ?>
</div>
<div class="row g-4">
  <div class="col-lg-8"><h5>Últimos pedidos</h5>
    <div class="table-responsive"><table class="table table-sm bg-white align-middle">
      <thead><tr><th>#</th><th>Cliente</th><th>Tipo</th><th>Total</th><th>Estado</th><th></th></tr></thead>
      <tbody><?php foreach ($ultimos as $p): ?><tr><td>#<?php echo (int)$p['id']; ?></td><td><?php echo e($p['cliente']); ?></td><td><?php echo e($p['tipo_entrega']); ?></td><td><?php echo moeda($p['total']); ?></td><td><?php echo estado_badge($p['estado']); ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?php echo url('admin/pedido.php?id=' . (int)$p['id']); ?>">Abrir</a></td></tr><?php endforeach; ?></tbody>
    </table></div></div>
  <div class="col-lg-4"><h5>Pratos mais pedidos</h5>
    <ul class="list-group"><?php foreach ($top as $t): ?><li class="list-group-item d-flex justify-content-between"><?php echo e($t['nome_prato']); ?><span class="badge bg-dark"><?php echo (int)$t['q']; ?></span></li><?php endforeach; if (!$top) echo '<li class="list-group-item text-muted">Sem dados.</li>'; ?></ul></div>
</div>
<?php $extra_js = '<script>vigiar(' . json_encode(url('api/painel.php')) . ', 15000);</script>'; require __DIR__ . '/../includes/footer.php'; ?>
