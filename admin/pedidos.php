<?php
/**
 * ==============================================================
 * FICHEIRO : admin/pedidos.php
 * PERFIL   : Administrador
 * FUNÇÃO   : Lista de todos os pedidos com filtro por estado.
 * TABELAS  : pedidos, pagamentos, entregas, usuarios
 * NOTAS    : LEFT JOIN em entregas: pedidos sem entregador também aparecem.
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
exigir_perfil(array('administrador'));
$f = get('estado');
$where = '1=1'; $par = array();
if ($f !== '' && array_key_exists($f, estados())) { $where = 'p.estado=?'; $par[] = $f; }
$pedidos = q("SELECT p.*, u.nome AS cliente, pg.estado AS pag, ue.nome AS entregador
              FROM pedidos p JOIN usuarios u ON u.id=p.cliente_id JOIN pagamentos pg ON pg.pedido_id=p.id
              LEFT JOIN entregas e ON e.pedido_id=p.id LEFT JOIN usuarios ue ON ue.id=e.entregador_id
              WHERE $where ORDER BY p.id DESC LIMIT 200", $par)->fetchAll();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Pedidos';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h3>Pedidos</h3>
<form method="get" class="d-flex gap-2"><select name="estado" class="form-select form-select-sm" onchange="this.form.submit()">
  <option value="">Todos os estados</option>
  <?php foreach (estados() as $k => $x): ?><option value="<?php echo e($k); ?>" <?php echo $f === $k ? 'selected' : ''; ?>><?php echo e($x[0]); ?></option><?php endforeach; ?>
</select></form></div>
<div class="table-responsive"><table class="table table-hover bg-white align-middle">
  <thead><tr><th>#</th><th>Data</th><th>Cliente</th><th>Tipo</th><th>Entregador</th><th>Total</th><th>Pagamento</th><th>Estado</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($pedidos as $p): ?>
    <tr><td>#<?php echo (int)$p['id']; ?></td><td><?php echo dh($p['criado_em']); ?></td><td><?php echo e($p['cliente']); ?></td><td><?php echo e($p['tipo_entrega']); ?></td>
    <td><?php echo e($p['entregador'] ? $p['entregador'] : '-'); ?></td><td><?php echo moeda($p['total']); ?></td><td><?php echo e($p['pag']); ?></td><td><?php echo estado_badge($p['estado']); ?></td>
    <td><a class="btn btn-sm btn-outline-primary" href="<?php echo url('admin/pedido.php?id=' . (int)$p['id']); ?>">Detalhes</a></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php $extra_js = '<script>vigiar(' . json_encode(url('api/painel.php')) . ', 15000);</script>'; require __DIR__ . '/../includes/footer.php'; ?>
