<?php
/**
 * ==============================================================
 * FICHEIRO : cliente/pedido.php
 * PERFIL   : Cliente
 * FUNÇÃO   : Acompanhamento de um pedido: linha do tempo, itens, pagamento, entregador, cancelamento.
 * TABELAS  : pedidos, itens_pedido, pagamentos, entregas, historico_estados
 * NOTAS    : Atualiza sozinho via api/estado.php (polling de 10 s).
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
$u = exigir_perfil(array('cliente'));
$id = (int)get('id');
$pd = q("SELECT * FROM pedidos WHERE id=? AND cliente_id=?", array($id, $u['id']))->fetch();
if (!$pd) { flash('danger', 'Pedido não encontrado.'); redirect('cliente/pedidos.php'); }
tratar_estado_post();
// [2] PROCESSAR FORMULÁRIO (POST): csrf_check() -> validar -> gravar na BD -> redirect (padrão Post/Redirect/Get, evita reenvio ao atualizar).
if (is_post() && post('acao') === 'referencia') {
    csrf_check();
    q("UPDATE pagamentos SET referencia=? WHERE pedido_id=? AND estado='pendente'", array(substr(post('referencia'), 0, 100), $id));
    flash('success', 'Referência enviada. O restaurante irá validar o pagamento.');
    redirect_self();
}
$pg = q("SELECT * FROM pagamentos WHERE pedido_id=?", array($id))->fetch();
$en = q("SELECT e.*, u.nome AS entregador, u.telefone AS tel FROM entregas e JOIN usuarios u ON u.id=e.entregador_id WHERE e.pedido_id=?", array($id))->fetch();
$itens = pedido_itens($id);
$hist = q("SELECT * FROM historico_estados WHERE pedido_id=? ORDER BY id", array($id))->fetchAll();
// Passos da linha do tempo: mudam conforme seja levantamento ou delivery
$passos = $pd['tipo_entrega'] === 'delivery'
    ? array('recebido', 'confirmado', 'em_preparacao', 'pronto', 'saiu_entrega', 'entregue')
    : array('recebido', 'confirmado', 'em_preparacao', 'pronto', 'concluido');
$pos = array_search($pd['estado'], $passos);
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Pedido #' . $id;
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3>Pedido #<?php echo $id; ?> <?php echo estado_badge($pd['estado']); ?></h3>
  <a href="<?php echo url('cliente/pedidos.php'); ?>" class="btn btn-outline-dark btn-sm">← Histórico</a>
</div>
<div class="row g-4">
  <div class="col-lg-6">
    <div class="card shadow-sm mb-3"><div class="card-body">
      <h5>Acompanhamento</h5>
      <?php if ($pos === false): ?>
        <p class="mb-0">Este pedido foi <strong><?php echo e(strtolower(estado_nome($pd['estado']))); ?></strong>.</p>
      <?php else: ?>
        <ul class="timeline mb-0">
        <?php foreach ($passos as $i => $s): ?>
          <li class="<?php echo $i < $pos ? 'feito' : ($i == $pos ? 'atual' : ''); ?>"><?php echo e(estado_nome($s)); ?></li>
        <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <?php foreach (proximos_estados($pd, 'cliente') as $n) { echo '<div class="mt-3">' . form_estado($id, $n, 'btn-sm') . '</div>'; } ?>
    </div></div>
    <div class="card shadow-sm"><div class="card-body">
      <h6>Histórico de estados</h6>
      <ul class="small mb-0"><?php foreach ($hist as $h): ?><li><?php echo dh($h['criado_em']); ?> — <?php echo e(estado_nome($h['estado'])); ?></li><?php endforeach; ?></ul>
    </div></div>
  </div>
  <div class="col-lg-6">
    <div class="card shadow-sm mb-3"><div class="card-body">
      <h5>Detalhes</h5>
      <table class="table table-sm">
        <?php foreach ($itens as $i): ?><tr><td><?php echo (int)$i['quantidade']; ?> × <?php echo e($i['nome_prato']); ?></td><td class="text-end"><?php echo moeda($i['quantidade'] * $i['preco_unitario']); ?></td></tr><?php endforeach; ?>
        <tr><td>Subtotal</td><td class="text-end"><?php echo moeda($pd['subtotal']); ?></td></tr>
        <tr><td>Taxa de entrega</td><td class="text-end"><?php echo moeda($pd['taxa_entrega']); ?></td></tr>
        <tr class="fw-bold"><td>Total</td><td class="text-end"><?php echo moeda($pd['total']); ?></td></tr>
      </table>
      <p class="mb-1"><strong>Entrega:</strong> <?php echo $pd['tipo_entrega'] === 'delivery' ? 'Delivery — ' . e($pd['morada']) : 'Levantamento no restaurante'; ?></p>
      <p class="mb-1"><strong>Contacto:</strong> <?php echo e($pd['contacto']); ?></p>
      <?php if ($pd['observacoes']): ?><p class="mb-1"><strong>Observações:</strong> <?php echo e($pd['observacoes']); ?></p><?php endif; ?>
      <?php if ($en): ?><p class="mb-0"><strong>Entregador:</strong> <?php echo e($en['entregador']); ?> (<?php echo e($en['tel']); ?>)</p><?php endif; ?>
    </div></div>
    <div class="card shadow-sm"><div class="card-body">
      <h5>Pagamento</h5>
      <p class="mb-1"><?php $m = metodos_pagamento(); echo e($m[$pg['metodo']]); ?> — <strong><?php echo e(ucfirst($pg['estado'])); ?></strong></p>
      <?php if ($pg['estado'] === 'pendente' && $pg['metodo'] === 'transferencia'): ?><div class="alert alert-info small mb-2"><?php echo e(config_get('info_transferencia')); ?></div><?php endif; ?>
      <?php if ($pg['estado'] === 'pendente' && $pg['metodo'] === 'movel'): ?><div class="alert alert-info small mb-2"><?php echo e(config_get('info_movel')); ?></div><?php endif; ?>
      <?php if ($pg['estado'] === 'pendente' && $pg['metodo'] !== 'numerario' && !in_array($pd['estado'], array('cancelado', 'rejeitado'))): ?>
        <form method="post" class="d-flex gap-2"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="referencia">
          <input name="referencia" class="form-control form-control-sm" placeholder="Referência / ID da transação" value="<?php echo e($pg['referencia']); ?>" required>
          <button class="btn btn-sm btn-primary">Enviar</button></form>
      <?php elseif ($pg['referencia']): ?><p class="small mb-0">Referência: <?php echo e($pg['referencia']); ?></p><?php endif; ?>
    </div></div>
  </div>
</div>
<?php
// vigiar(): consulta api/estado.php de 10 em 10 s e recarrega se o estado mudou
$extra_js = '<script>vigiar(' . json_encode(url('api/estado.php?id=' . $id)) . ', 10000);</script>';
require __DIR__ . '/../includes/footer.php'; ?>
