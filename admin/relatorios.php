<?php
/**
 * ==============================================================
 * FICHEIRO : admin/relatorios.php
 * PERFIL   : Administrador
 * FUNÇÃO   : Relatório de vendas por período, pratos mais vendidos, método de pagamento e tipo de entrega.
 * TABELAS  : pedidos, itens_pedido, pagamentos
 * NOTAS    : Agregações SUM/COUNT com GROUP BY.
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
exigir_perfil(array('administrador'));
$de = get('de', date('Y-m-01')); $ate = get('ate', date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $de)) { $de = date('Y-m-01'); }
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ate)) { $ate = date('Y-m-d'); }
$par = array($de, $ate);
// Base comum das consultas: só vendas concluídas dentro do período escolhido
$base = "p.estado IN ('entregue','concluido') AND DATE(p.criado_em) BETWEEN ? AND ?";
$tot = q("SELECT COUNT(*) n, IFNULL(SUM(total),0) t, IFNULL(SUM(taxa_entrega),0) tx FROM pedidos p WHERE $base", $par)->fetch();
$dias = q("SELECT DATE(p.criado_em) d, COUNT(*) n, SUM(p.total) t FROM pedidos p WHERE $base GROUP BY DATE(p.criado_em) ORDER BY d", $par)->fetchAll();
$top = q("SELECT i.nome_prato, SUM(i.quantidade) q, SUM(i.quantidade*i.preco_unitario) v FROM itens_pedido i JOIN pedidos p ON p.id=i.pedido_id WHERE $base GROUP BY i.nome_prato ORDER BY q DESC LIMIT 10", $par)->fetchAll();
$met = q("SELECT pg.metodo, COUNT(*) n, SUM(p.total) t FROM pedidos p JOIN pagamentos pg ON pg.pedido_id=p.id WHERE $base GROUP BY pg.metodo", $par)->fetchAll();
$tipo = q("SELECT p.tipo_entrega, COUNT(*) n, SUM(p.total) t FROM pedidos p WHERE $base GROUP BY p.tipo_entrega", $par)->fetchAll();
$m = metodos_pagamento();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Relatórios';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Relatório de vendas</h3>
<form method="get" class="row g-2 mb-4 align-items-end">
  <div class="col-auto"><label class="form-label small">De</label><input type="date" name="de" value="<?php echo e($de); ?>" class="form-control"></div>
  <div class="col-auto"><label class="form-label small">Até</label><input type="date" name="ate" value="<?php echo e($ate); ?>" class="form-control"></div>
  <div class="col-auto"><button class="btn btn-dark">Gerar</button> <button type="button" class="btn btn-outline-secondary" onclick="window.print()">Imprimir</button></div>
</form>
<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="card card-body shadow-sm"><div class="text-muted small">Pedidos concluídos</div><div class="fs-3 fw-bold"><?php echo (int)$tot['n']; ?></div></div></div>
  <div class="col-md-4"><div class="card card-body shadow-sm"><div class="text-muted small">Total vendido</div><div class="fs-3 fw-bold"><?php echo moeda($tot['t']); ?></div></div></div>
  <div class="col-md-4"><div class="card card-body shadow-sm"><div class="text-muted small">Taxas de entrega</div><div class="fs-3 fw-bold"><?php echo moeda($tot['tx']); ?></div></div></div>
</div>
<div class="row g-4">
  <div class="col-lg-6"><h5>Vendas por dia</h5><table class="table table-sm bg-white"><thead><tr><th>Data</th><th>Pedidos</th><th>Total</th></tr></thead><tbody>
    <?php foreach ($dias as $d): ?><tr><td><?php echo e(date('d/m/Y', strtotime($d['d']))); ?></td><td><?php echo (int)$d['n']; ?></td><td><?php echo moeda($d['t']); ?></td></tr><?php endforeach; if (!$dias) echo '<tr><td colspan="3" class="text-muted">Sem vendas no período.</td></tr>'; ?></tbody></table></div>
  <div class="col-lg-6"><h5>Pratos mais vendidos</h5><table class="table table-sm bg-white"><thead><tr><th>Prato</th><th>Qtd.</th><th>Valor</th></tr></thead><tbody>
    <?php foreach ($top as $t): ?><tr><td><?php echo e($t['nome_prato']); ?></td><td><?php echo (int)$t['q']; ?></td><td><?php echo moeda($t['v']); ?></td></tr><?php endforeach; ?></tbody></table>
    <h5 class="mt-4">Por método de pagamento</h5><table class="table table-sm bg-white"><tbody>
    <?php foreach ($met as $x): ?><tr><td><?php echo e($m[$x['metodo']]); ?></td><td><?php echo (int)$x['n']; ?></td><td><?php echo moeda($x['t']); ?></td></tr><?php endforeach; ?></tbody></table>
    <h5 class="mt-4">Por tipo de entrega</h5><table class="table table-sm bg-white"><tbody>
    <?php foreach ($tipo as $x): ?><tr><td><?php echo e($x['tipo_entrega']); ?></td><td><?php echo (int)$x['n']; ?></td><td><?php echo moeda($x['t']); ?></td></tr><?php endforeach; ?></tbody></table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
