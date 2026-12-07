<?php
/**
 * ==============================================================
 * FICHEIRO : cliente/pedidos.php
 * PERFIL   : Cliente
 * FUNÇÃO   : Histórico de pedidos do cliente autenticado.
 * TABELAS  : pedidos, pagamentos
 * NOTAS    : WHERE cliente_id = utilizador logado (só vê os seus).
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
$u = exigir_perfil(array('cliente'));
$pedidos = q("SELECT p.*, pg.metodo, pg.estado AS pag_estado FROM pedidos p LEFT JOIN pagamentos pg ON pg.pedido_id=p.id
              WHERE p.cliente_id=? ORDER BY p.id DESC LIMIT 100", array($u['id']))->fetchAll();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Meus pedidos';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Histórico de pedidos</h3>
<?php if (!$pedidos): ?><div class="alert alert-info">Ainda não fez nenhum pedido. <a href="<?php echo url('menu.php'); ?>">Ver menu</a></div><?php else: ?>
<div class="table-responsive"><table class="table table-hover bg-white align-middle">
  <thead><tr><th>#</th><th>Data</th><th>Tipo</th><th>Total</th><th>Pagamento</th><th>Estado</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($pedidos as $p): ?>
    <tr>
      <td>#<?php echo (int)$p['id']; ?></td><td><?php echo dh($p['criado_em']); ?></td>
      <td><?php echo $p['tipo_entrega'] === 'delivery' ? 'Delivery' : 'Levantamento'; ?></td>
      <td><?php echo moeda($p['total']); ?></td><td><?php echo e($p['pag_estado']); ?></td>
      <td><?php echo estado_badge($p['estado']); ?></td>
      <td><a class="btn btn-sm btn-outline-primary" href="<?php echo url('cliente/pedido.php?id=' . (int)$p['id']); ?>">Acompanhar</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
