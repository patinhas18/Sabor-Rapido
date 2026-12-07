<?php
/**
 * ==============================================================
 * FICHEIRO : admin/pagamentos.php
 * PERFIL   : Administrador
 * FUNÇÃO   : Lista e validação de pagamentos (pendente/pago/falhado).
 * TABELAS  : pagamentos, pedidos
 * NOTAS    : Transferência e pagamento móvel são validados à mão pelo administrador.
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
exigir_perfil(array('administrador'));
// [2] PROCESSAR FORMULÁRIO (POST): csrf_check() -> validar -> gravar na BD -> redirect (padrão Post/Redirect/Get, evita reenvio ao atualizar).
if (is_post()) {
    csrf_check();
    $est = post('estado'); $pid = (int)post('pedido_id');
    if (in_array($est, array('pendente', 'pago', 'falhado'))) {
        q("UPDATE pagamentos SET estado=? WHERE pedido_id=?", array($est, $pid));
        log_atividade('Pagamento do pedido #' . $pid . ' → ' . $est);
        flash('success', 'Pagamento atualizado.');
    }
    redirect_self();
}
$f = get('estado');
$where = in_array($f, array('pendente', 'pago', 'falhado')) ? 'pg.estado=?' : '1=1';
$par = $where === '1=1' ? array() : array($f);
$lista = q("SELECT pg.*, p.total, p.estado AS ped_estado, u.nome AS cliente FROM pagamentos pg JOIN pedidos p ON p.id=pg.pedido_id JOIN usuarios u ON u.id=p.cliente_id WHERE $where ORDER BY pg.pedido_id DESC LIMIT 200", $par)->fetchAll();
$m = metodos_pagamento();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Pagamentos';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between mb-3"><h3>Pagamentos</h3>
<form method="get"><select name="estado" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Todos</option>
<?php foreach (array('pendente', 'pago', 'falhado') as $x): ?><option value="<?php echo $x; ?>" <?php echo $f === $x ? 'selected' : ''; ?>><?php echo ucfirst($x); ?></option><?php endforeach; ?></select></form></div>
<div class="table-responsive"><table class="table bg-white align-middle">
  <thead><tr><th>Pedido</th><th>Cliente</th><th>Método</th><th>Referência</th><th>Valor</th><th>Pedido</th><th>Pagamento</th></tr></thead><tbody>
  <?php foreach ($lista as $x): ?>
    <tr><td><a href="<?php echo url('admin/pedido.php?id=' . (int)$x['pedido_id']); ?>">#<?php echo (int)$x['pedido_id']; ?></a></td><td><?php echo e($x['cliente']); ?></td><td><?php echo e($m[$x['metodo']]); ?></td>
    <td><?php echo e($x['referencia'] ? $x['referencia'] : '-'); ?></td><td><?php echo moeda($x['total']); ?></td><td><?php echo estado_badge($x['ped_estado']); ?></td>
    <td><form method="post" class="d-flex gap-1"><?php echo csrf_field(); ?><input type="hidden" name="pedido_id" value="<?php echo (int)$x['pedido_id']; ?>">
      <select name="estado" class="form-select form-select-sm"><?php foreach (array('pendente', 'pago', 'falhado') as $s): ?><option value="<?php echo $s; ?>" <?php echo $x['estado'] === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option><?php endforeach; ?></select>
      <button class="btn btn-sm btn-primary">OK</button></form></td></tr>
  <?php endforeach; ?></tbody></table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
