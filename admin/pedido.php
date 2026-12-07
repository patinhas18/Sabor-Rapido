<?php
/**
 * ==============================================================
 * FICHEIRO : admin/pedido.php
 * PERFIL   : Administrador
 * FUNÇÃO   : Detalhe do pedido: mudar estado, ATRIBUIR ENTREGADOR, validar pagamento, ver histórico.
 * TABELAS  : pedidos, itens_pedido, pagamentos, entregas, historico_estados, notificacoes
 * NOTAS    : Atribuir cria/atualiza a linha em entregas e notifica entregador e cliente.
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
$admin = exigir_perfil(array('administrador'));
$id = (int)get('id');
tratar_estado_post();
$pd = q("SELECT p.*, u.nome AS cliente, u.email FROM pedidos p JOIN usuarios u ON u.id=p.cliente_id WHERE p.id=?", array($id))->fetch();
if (!$pd) { flash('danger', 'Pedido não encontrado.'); redirect('admin/pedidos.php'); }
// [2] PROCESSAR FORMULÁRIO (POST): csrf_check() -> validar -> gravar na BD -> redirect (padrão Post/Redirect/Get, evita reenvio ao atualizar).
if (is_post()) {
    csrf_check();
    $acao = post('acao');
    // ATRIBUIR ENTREGADOR: só delivery e só antes de "saiu para entrega"
    if ($acao === 'atribuir') {
        $eid = (int)post('entregador_id');
        $ent = q("SELECT id,nome FROM usuarios WHERE id=? AND perfil='entregador' AND ativo=1", array($eid))->fetch();
        $en = q("SELECT * FROM entregas WHERE pedido_id=?", array($id))->fetch();
        if ($pd['tipo_entrega'] !== 'delivery') { flash('danger', 'Este pedido é para levantamento.'); }
        elseif (in_array($pd['estado'], array('saiu_entrega', 'entregue', 'concluido', 'cancelado', 'rejeitado')) || ($en && $en['estado'] !== 'atribuida')) { flash('danger', 'Já não é possível alterar o entregador.'); }
        elseif (!$ent) { flash('danger', 'Entregador inválido.'); }
        else {
            // UPSERT: cria a entrega ou troca o entregador (pedido_id é UNIQUE)
            q("INSERT INTO entregas(pedido_id,entregador_id,morada) VALUES(?,?,?) ON DUPLICATE KEY UPDATE entregador_id=VALUES(entregador_id)", array($id, $eid, $pd['morada']));
            notificar($eid, $id, 'Nova entrega atribuída: pedido #' . $id . '.');
            notificar($pd['cliente_id'], $id, 'O entregador ' . $ent['nome'] . ' foi atribuído ao seu pedido #' . $id . '.');
            log_atividade('Pedido #' . $id . ' atribuído a ' . $ent['nome']);
            flash('success', 'Entregador atribuído.');
        }
    } elseif ($acao === 'pagamento') {
        // VALIDAR PAGAMENTO (pendente / pago / falhado)
        $est = post('pag_estado');
        if (in_array($est, array('pendente', 'pago', 'falhado'))) {
            q("UPDATE pagamentos SET estado=? WHERE pedido_id=?", array($est, $id));
            log_atividade('Pagamento do pedido #' . $id . ' → ' . $est);
            flash('success', 'Pagamento atualizado.');
        }
    }
    redirect_self();
}
$pg = q("SELECT * FROM pagamentos WHERE pedido_id=?", array($id))->fetch();
$en = q("SELECT e.*, u.nome AS entregador FROM entregas e JOIN usuarios u ON u.id=e.entregador_id WHERE e.pedido_id=?", array($id))->fetch();
$itens = pedido_itens($id);
$hist = q("SELECT h.*, u.nome FROM historico_estados h LEFT JOIN usuarios u ON u.id=h.usuario_id WHERE h.pedido_id=? ORDER BY h.id", array($id))->fetchAll();
$entregadores = q("SELECT id,nome FROM usuarios WHERE perfil='entregador' AND ativo=1 ORDER BY nome")->fetchAll();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Pedido #' . $id;
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between"><h3>Pedido #<?php echo $id; ?> <?php echo estado_badge($pd['estado']); ?></h3><a class="btn btn-outline-dark btn-sm align-self-start" href="<?php echo url('admin/pedidos.php'); ?>">← Pedidos</a></div>
<div class="mb-3">
  <?php foreach (proximos_estados($pd, 'administrador') as $n) { echo form_estado($id, $n, 'me-1 mb-1'); } ?>
</div>
<div class="row g-4">
  <div class="col-lg-6"><div class="card shadow-sm"><div class="card-body">
    <h5>Cliente e entrega</h5>
    <p class="mb-1"><strong>Cliente:</strong> <?php echo e($pd['cliente']); ?> (<?php echo e($pd['email']); ?>)</p>
    <p class="mb-1"><strong>Contacto:</strong> <?php echo e($pd['contacto']); ?></p>
    <p class="mb-1"><strong>Tipo:</strong> <?php echo e($pd['tipo_entrega']); ?></p>
    <?php if ($pd['tipo_entrega'] === 'delivery'): ?><p class="mb-1"><strong>Morada:</strong> <?php echo e($pd['morada']); ?></p><?php endif; ?>
    <?php if ($pd['observacoes']): ?><p class="mb-1"><strong>Obs.:</strong> <?php echo e($pd['observacoes']); ?></p><?php endif; ?>
    <p class="mb-3"><strong>Data:</strong> <?php echo dh($pd['criado_em']); ?></p>
    <?php if ($pd['tipo_entrega'] === 'delivery'): ?>
      <h6>Entregador<?php echo $en ? ': ' . e($en['entregador']) . ' (' . e($en['estado']) . ')' : ' — por atribuir'; ?></h6>
      <?php if (!in_array($pd['estado'], array('saiu_entrega', 'entregue', 'concluido', 'cancelado', 'rejeitado'))): ?>
      <form method="post" class="d-flex gap-2"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="atribuir">
        <select name="entregador_id" class="form-select form-select-sm" required><option value="">Selecionar entregador...</option>
          <?php foreach ($entregadores as $x): ?><option value="<?php echo (int)$x['id']; ?>" <?php echo ($en && $en['entregador_id'] == $x['id']) ? 'selected' : ''; ?>><?php echo e($x['nome']); ?></option><?php endforeach; ?></select>
        <button class="btn btn-sm btn-primary">Atribuir</button></form>
      <?php endif; ?>
    <?php endif; ?>
  </div></div></div>
  <div class="col-lg-6"><div class="card shadow-sm mb-3"><div class="card-body">
    <h5>Itens</h5>
    <table class="table table-sm mb-0">
      <?php foreach ($itens as $i): ?><tr><td><?php echo (int)$i['quantidade']; ?> × <?php echo e($i['nome_prato']); ?></td><td class="text-end"><?php echo moeda($i['quantidade'] * $i['preco_unitario']); ?></td></tr><?php endforeach; ?>
      <tr><td>Subtotal</td><td class="text-end"><?php echo moeda($pd['subtotal']); ?></td></tr>
      <tr><td>Taxa de entrega</td><td class="text-end"><?php echo moeda($pd['taxa_entrega']); ?></td></tr>
      <tr class="fw-bold"><td>Total</td><td class="text-end"><?php echo moeda($pd['total']); ?></td></tr>
    </table></div></div>
    <div class="card shadow-sm mb-3"><div class="card-body"><h5>Pagamento</h5>
      <?php $m = metodos_pagamento(); ?>
      <p class="mb-1"><?php echo e($m[$pg['metodo']]); ?></p>
      <p class="mb-2"><strong>Referência:</strong> <?php echo e($pg['referencia'] ? $pg['referencia'] : '-'); ?></p>
      <form method="post" class="d-flex gap-2"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="pagamento">
        <select name="pag_estado" class="form-select form-select-sm"><?php foreach (array('pendente', 'pago', 'falhado') as $x): ?><option value="<?php echo $x; ?>" <?php echo $pg['estado'] === $x ? 'selected' : ''; ?>><?php echo ucfirst($x); ?></option><?php endforeach; ?></select>
        <button class="btn btn-sm btn-primary">Atualizar</button></form>
    </div></div>
    <div class="card shadow-sm"><div class="card-body"><h6>Histórico de estados</h6>
      <ul class="small mb-0"><?php foreach ($hist as $h): ?><li><?php echo dh($h['criado_em']); ?> — <?php echo e(estado_nome($h['estado'])); ?> <span class="text-muted">(<?php echo e($h['nome'] ? $h['nome'] : 'sistema'); ?>)</span></li><?php endforeach; ?></ul></div></div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
