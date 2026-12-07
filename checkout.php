<?php
/**
 * ==============================================================
 * FICHEIRO : checkout.php
 * PERFIL   : Cliente
 * FUNÇÃO   : Finalização: entrega/levantamento, morada, pagamento e GRAVAÇÃO DO PEDIDO numa transação.
 * TABELAS  : pedidos, itens_pedido, pagamentos, historico_estados, notificacoes
 * NOTAS    : 1) exige login  2) valida  3) recalcula preços na BD  4) transação  5) limpa carrinho  6) vai para o acompanhamento
 * ==============================================================
 */
require __DIR__ . '/includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
$u = exigir_perfil(array('cliente'));
list($itens, $sub) = carrinho_itens();
// Carrinho vazio -> volta ao menu
if (!$itens) { flash('info', 'O carrinho está vazio.'); redirect('menu.php'); }
// Taxa de entrega definida pelo administrador (Definições)
$taxa_cfg = (float)config_get('taxa_entrega', 0);
$erros = array();
$v = array('tipo' => 'levantamento', 'morada' => '', 'contacto' => $u['telefone'], 'metodo' => 'numerario', 'obs' => '');
// [2] PROCESSAR FORMULÁRIO (POST): csrf_check() -> validar -> gravar na BD -> redirect (padrão Post/Redirect/Get, evita reenvio ao atualizar).
if (is_post()) {
    csrf_check();
    $v['tipo'] = post('tipo_entrega'); $v['morada'] = post('morada'); $v['contacto'] = post('contacto');
    $v['metodo'] = post('metodo'); $v['obs'] = post('observacoes');
    if (!in_array($v['tipo'], array('levantamento', 'delivery'))) { $erros[] = 'Escolha a forma de entrega.'; }
    if ($v['tipo'] === 'delivery' && strlen($v['morada']) < 5) { $erros[] = 'Indique a morada de entrega.'; }
    if (!preg_match('/^[0-9+ ]{9,20}$/', $v['contacto'])) { $erros[] = 'Contacto inválido.'; }
    if (!array_key_exists($v['metodo'], metodos_pagamento())) { $erros[] = 'Escolha o método de pagamento.'; }
    // RN1: revalida a disponibilidade dos pratos no momento de finalizar
    foreach ($itens as $i) { if (!$i['disponivel']) { $erros[] = '"' . $i['nome'] . '" já não está disponível. Remova-o do carrinho.'; } }
    // SEM ERROS: grava o pedido numa TRANSAÇÃO (pedido + itens + pagamento + histórico + notificação)
    if (!$erros) {
        // Taxa só em delivery. total = subtotal + taxa (RN3). Os preços vêm da BD, nunca do navegador.
        $taxa = $v['tipo'] === 'delivery' ? $taxa_cfg : 0;
        $total = $sub + $taxa;
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // (1) cabeçalho do pedido, estado inicial "recebido"
            q("INSERT INTO pedidos(cliente_id,subtotal,taxa_entrega,total,estado,tipo_entrega,morada,contacto,observacoes) VALUES(?,?,?,?, 'recebido',?,?,?,?)",
              array($u['id'], $sub, $taxa, $total, $v['tipo'], $v['tipo'] === 'delivery' ? $v['morada'] : null, $v['contacto'], $v['obs'] !== '' ? $v['obs'] : null));
            $pedido_id = $pdo->lastInsertId();
            foreach ($itens as $i) {
                // (2) cada item guarda o NOME e o PREÇO no momento da compra (RN2)
                q("INSERT INTO itens_pedido(pedido_id,prato_id,nome_prato,quantidade,preco_unitario) VALUES(?,?,?,?,?)",
                  array($pedido_id, $i['id'], $i['nome'], $i['qtd'], $i['preco_final']));
            }
            // (3) pagamento nasce "pendente"
            q("INSERT INTO pagamentos(pedido_id,metodo,estado) VALUES(?,?,'pendente')", array($pedido_id, $v['metodo']));
            // (4) primeiro registo do histórico do pedido
            q("INSERT INTO historico_estados(pedido_id,estado,usuario_id) VALUES(?,?,?)", array($pedido_id, 'recebido', $u['id']));
            // (5) notificação ao cliente
            notificar($u['id'], $pedido_id, 'Recebemos o seu pedido #' . $pedido_id . '. Aguarde a confirmação do restaurante.');
            // tudo gravado: confirma
            $pdo->commit();
        } catch (Exception $ex) {
            // algo falhou: desfaz TUDO (nunca fica um pedido incompleto na BD)
            $pdo->rollBack();
            flash('danger', 'Não foi possível registar o pedido. Tente novamente.');
            redirect('checkout.php');
        }
        // esvazia o carrinho
        $_SESSION['carrinho'] = array();
        log_atividade('Novo pedido #' . $pedido_id);
        flash('success', 'Pedido #' . $pedido_id . ' registado com sucesso!');
        redirect('cliente/pedido.php?id=' . $pedido_id);
    }
}
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Finalizar pedido';
require __DIR__ . '/includes/header.php';
?>
<h3 class="mb-3">Finalizar pedido</h3>
<?php foreach ($erros as $er): ?><div class="alert alert-danger py-2"><?php echo e($er); ?></div><?php endforeach; ?>
<div class="row g-4">
  <div class="col-lg-7">
    <form method="post" class="card shadow-sm card-body"><?php echo csrf_field(); ?>
      <h5>Forma de entrega</h5>
      <div class="form-check"><input class="form-check-input" type="radio" name="tipo_entrega" id="t1" value="levantamento" <?php echo $v['tipo'] === 'levantamento' ? 'checked' : ''; ?>><label class="form-check-label" for="t1">Levantar no restaurante</label></div>
      <div class="form-check mb-3"><input class="form-check-input" type="radio" name="tipo_entrega" id="t2" value="delivery" <?php echo $v['tipo'] === 'delivery' ? 'checked' : ''; ?>><label class="form-check-label" for="t2">Receber em casa (delivery) — taxa <?php echo moeda($taxa_cfg); ?></label></div>
      <div id="blocoMorada" class="mb-3"><label class="form-label">Morada de entrega</label><input name="morada" class="form-control" value="<?php echo e($v['morada']); ?>" placeholder="Bairro, rua, nº, ponto de referência"></div>
      <div class="mb-3"><label class="form-label">Contacto</label><input name="contacto" class="form-control" value="<?php echo e($v['contacto']); ?>" required></div>
      <h5>Método de pagamento</h5>
      <?php foreach (metodos_pagamento() as $k => $nome): ?>
        <div class="form-check"><input class="form-check-input" type="radio" name="metodo" id="m<?php echo e($k); ?>" value="<?php echo e($k); ?>" <?php echo $v['metodo'] === $k ? 'checked' : ''; ?>><label class="form-check-label" for="m<?php echo e($k); ?>"><?php echo e($nome); ?></label></div>
      <?php endforeach; ?>
      <div class="mb-3 mt-3"><label class="form-label">Observações (opcional)</label><input name="observacoes" maxlength="255" class="form-control" value="<?php echo e($v['obs']); ?>"></div>
      <button class="btn btn-success btn-lg">Confirmar pedido</button>
    </form>
  </div>
  <div class="col-lg-5">
    <div class="card shadow-sm"><div class="card-body">
      <h5>Resumo</h5>
      <?php foreach ($itens as $i): ?><div class="d-flex justify-content-between small"><span><?php echo (int)$i['qtd']; ?> × <?php echo e($i['nome']); ?></span><span><?php echo moeda($i['total']); ?></span></div><?php endforeach; ?>
      <hr>
      <div class="d-flex justify-content-between"><span>Subtotal</span><span><?php echo moeda($sub); ?></span></div>
      <div class="d-flex justify-content-between"><span>Taxa de entrega</span><span id="taxa">-</span></div>
      <div class="d-flex justify-content-between fw-bold fs-5"><span>Total</span><span id="total"><?php echo moeda($sub); ?></span></div>
    </div></div>
  </div>
</div>
<?php
// JavaScript: mostra/esconde a morada e recalcula o total sem recarregar a página
$extra_js = '<script>
var sub=' . json_encode((float)$sub) . ', taxaCfg=' . json_encode($taxa_cfg) . ';
function fmt(v){return v.toFixed(2).replace(".",",").replace(/\B(?=(\d{3})+(?!\d))/g,".")+" ' . MOEDA . '";}
function atualizar(){
  var d=document.getElementById("t2").checked;
  document.getElementById("blocoMorada").style.display=d?"block":"none";
  document.getElementById("taxa").textContent=d?fmt(taxaCfg):"-";
  document.getElementById("total").textContent=fmt(sub+(d?taxaCfg:0));
}
document.getElementById("t1").onchange=atualizar;document.getElementById("t2").onchange=atualizar;atualizar();
</script>';
require __DIR__ . '/includes/footer.php'; ?>
