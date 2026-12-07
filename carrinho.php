<?php
/**
 * ==============================================================
 * FICHEIRO : carrinho.php
 * PERFIL   : Visitante/Cliente
 * FUNÇÃO   : Carrinho de compras guardado na SESSÃO (não na BD): adicionar, alterar quantidade, remover, esvaziar.
 * TABELAS  : pratos
 * NOTAS    : $_SESSION["carrinho"][id_prato] = quantidade. Só vai para a BD no checkout.
 * ==============================================================
 */
require __DIR__ . '/includes/init.php';
$u = usuario_atual();
if ($u && $u['perfil'] !== 'cliente' && is_post()) {
    flash('warning', 'Apenas clientes podem fazer pedidos.');
    redirect(home_do_perfil($u['perfil']));
}
// [2] PROCESSAR FORMULÁRIO (POST): csrf_check() -> validar -> gravar na BD -> redirect (padrão Post/Redirect/Get, evita reenvio ao atualizar).
if (is_post()) {
    csrf_check();
    $acao = post('acao');
    $pid = (int)post('prato_id');
    if (!isset($_SESSION['carrinho'])) { $_SESSION['carrinho'] = array(); }
    // ADICIONAR: confirma que o prato existe e está disponível (RN1); limita a quantidade a 50.
    if ($acao === 'add') {
        $p = q("SELECT id FROM pratos WHERE id=? AND disponivel=1", array($pid))->fetch();
        if ($p) {
            $qtd = max(1, min(50, (int)post('qtd', 1)));
            $atual = isset($_SESSION['carrinho'][$pid]) ? $_SESSION['carrinho'][$pid] : 0;
            $_SESSION['carrinho'][$pid] = min(50, $atual + $qtd);
            flash('success', 'Prato adicionado ao carrinho.');
        } else {
            flash('danger', 'Este prato não está disponível.');
        }
        $ref = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
        $host = $_SERVER['HTTP_HOST'];
        if ($ref && parse_url($ref, PHP_URL_HOST) === preg_replace('/:\d+$/', '', $host)) { redirect($ref); }
        redirect('carrinho.php');
    } elseif ($acao === 'update') {
        // ATUALIZAR quantidade (0 remove o prato)
        $qtd = (int)post('qtd');
        if ($qtd <= 0) { unset($_SESSION['carrinho'][$pid]); } else { $_SESSION['carrinho'][$pid] = min(50, $qtd); }
    } elseif ($acao === 'remove') {
        // REMOVER um prato
        unset($_SESSION['carrinho'][$pid]);
    } elseif ($acao === 'clear') {
        $_SESSION['carrinho'] = array();
    }
    redirect('carrinho.php');
}
list($itens, $sub) = carrinho_itens();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Carrinho';
require __DIR__ . '/includes/header.php';
?>
<h3 class="mb-3">🛒 O seu carrinho</h3>
<?php if (!$itens): ?>
  <div class="alert alert-info">O carrinho está vazio. <a href="<?php echo url('menu.php'); ?>">Ver menu</a></div>
<?php else: ?>
<div class="table-responsive"><table class="table align-middle bg-white">
  <thead><tr><th>Prato</th><th>Preço</th><th style="width:150px">Qtd.</th><th>Total</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($itens as $i): ?>
    <tr>
      <td><?php echo e($i['nome']); ?><?php if (!$i['disponivel']): ?> <span class="badge bg-danger">Indisponível</span><?php endif; ?></td>
      <td><?php echo moeda($i['preco_final']); ?></td>
      <td><form method="post" class="d-flex gap-1"><?php echo csrf_field(); ?>
        <input type="hidden" name="acao" value="update"><input type="hidden" name="prato_id" value="<?php echo (int)$i['id']; ?>">
        <input type="number" name="qtd" value="<?php echo (int)$i['qtd']; ?>" min="0" max="50" class="form-control form-control-sm">
        <button class="btn btn-sm btn-outline-secondary">OK</button></form></td>
      <td><?php echo moeda($i['total']); ?></td>
      <td><form method="post"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="remove"><input type="hidden" name="prato_id" value="<?php echo (int)$i['id']; ?>"><button class="btn btn-sm btn-outline-danger">Remover</button></form></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot><tr><th colspan="3" class="text-end">Subtotal</th><th colspan="2"><?php echo moeda($sub); ?></th></tr></tfoot>
</table></div>
<p class="small text-muted">A taxa de entrega (se escolher delivery) é calculada na finalização.</p>
<div class="d-flex gap-2">
  <a href="<?php echo url('menu.php'); ?>" class="btn btn-outline-dark">Continuar a escolher</a>
  <form method="post"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="clear"><button class="btn btn-outline-danger">Esvaziar</button></form>
  <a href="<?php echo url('checkout.php'); ?>" class="btn btn-success ms-auto">Finalizar pedido →</a>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
