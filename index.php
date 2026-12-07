<?php
/**
 * ==============================================================
 * FICHEIRO : index.php
 * PERFIL   : Visitante/Cliente
 * FUNÇÃO   : Página inicial: apresentação, promoções e combos, pratos mais pedidos, cartazes.
 * TABELAS  : pratos, categorias, promocoes, itens_pedido
 * NOTAS    : Pratos mais pedidos = SUM(quantidade) em itens_pedido (GROUP BY prato).
 * ==============================================================
 */
require __DIR__ . '/includes/init.php';
$promos = q(pratos_sql("p.disponivel=1 AND (pr.desconto IS NOT NULL OR c.nome='Promoções e Combos')", "p.id DESC LIMIT 8"))->fetchAll();
$top = q("SELECT p.id FROM itens_pedido i JOIN pedidos pe ON pe.id=i.pedido_id JOIN pratos p ON p.id=i.prato_id
          WHERE pe.estado NOT IN ('cancelado','rejeitado') AND p.disponivel=1
          GROUP BY p.id ORDER BY SUM(i.quantidade) DESC LIMIT 4")->fetchAll();
if ($top) {
    $ids = implode(',', array_map('intval', array_column($top, 'id')));
    $populares = q(pratos_sql("p.id IN ($ids)"))->fetchAll();
} else {
    $populares = q(pratos_sql("p.disponivel=1", "p.criado_em DESC LIMIT 4"))->fetchAll();
}
$cats = q("SELECT * FROM categorias ORDER BY nome")->fetchAll();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Início';
require __DIR__ . '/includes/header.php';
?>
<section class="hero p-4 p-md-5 mb-4">
  <p class="text-warning mb-1 text-uppercase small">Restaurante &amp; Bar</p>
  <h1 class="display-4 fw-bold"><?php echo e(config_get('nome_restaurante')); ?></h1>
  <p class="lead mb-2"><?php echo e(config_get('slogan')); ?></p>
  <p class="mb-3 small">📍 <?php echo e(config_get('endereco')); ?> · 📞 <?php echo e(config_get('telefone')); ?></p>
  <a href="<?php echo url('menu.php'); ?>" class="btn btn-warning btn-lg">Ver menu e encomendar</a>
  <a href="tel:+258845177958" class="btn btn-outline-light btn-lg">Ligar / Reservar</a>
</section>
<?php if (config_get('aviso_promocao') !== ''): ?>
  <div class="alert alert-warning fs-5 text-center">🍕 <?php echo e(config_get('aviso_promocao')); ?></div>
<?php endif; ?>

<div class="mb-4">
  <?php foreach ($cats as $c): ?>
    <a class="btn btn-outline-dark btn-sm me-1 mb-1" href="<?php echo url('menu.php?cat=' . (int)$c['id']); ?>"><?php echo e($c['nome']); ?></a>
  <?php endforeach; ?>
</div>

<h3 id="promocoes" class="mb-3">🔥 Promoções e combos</h3>
<div class="row g-3 mb-5">
  <?php if (!$promos): ?><p class="text-muted">Sem promoções ativas de momento.</p><?php endif; ?>
  <?php foreach ($promos as $p) { echo card_prato($p); } ?>
</div>

<h3 class="mb-3">⭐ Pratos mais pedidos</h3>
<div class="row g-3">
  <?php foreach ($populares as $p) { echo card_prato($p); } ?>
</div>

<h3 class="mt-5 mb-3">📣 Cartazes e promoções</h3>
<div class="row g-3 mb-4">
  <?php foreach (array('promo-familia' => 'Sábado e domingo de família', 'combo-especial' => 'Combo especial', 'domingo-pizza' => 'Domingo é dia de pizza', 'promo-hamburguer' => 'Hambúrguer + azinhas') as $f => $alt): ?>
    <div class="col-6 col-md-3"><a href="<?php echo url('assets/img/' . $f . '.jpg'); ?>" target="_blank"><img src="<?php echo url('assets/img/' . $f . '.jpg'); ?>" class="img-fluid rounded shadow-sm" alt="<?php echo e($alt); ?>"></a></div>
  <?php endforeach; ?>
</div>

<h3 class="mt-4 mb-3">🍽️ Menus completos</h3>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><a href="<?php echo url('assets/img/menu-geral.jpg'); ?>" target="_blank"><img src="<?php echo url('assets/img/menu-geral.jpg'); ?>" class="img-fluid rounded shadow-sm" alt="Menu Buvane"></a></div>
  <div class="col-6 col-md-3"><a href="<?php echo url('assets/img/menu-pizzas.jpg'); ?>" target="_blank"><img src="<?php echo url('assets/img/menu-pizzas.jpg'); ?>" class="img-fluid rounded shadow-sm" alt="Menu de pizzas"></a></div>
  <div class="col-md-6"><a href="<?php echo url('assets/img/espaco.jpg'); ?>" target="_blank"><img src="<?php echo url('assets/img/espaco.jpg'); ?>" class="img-fluid rounded shadow-sm" alt="O espaço Buvane"></a>
    <p class="small text-muted mt-2">Restaurante, bar, espaço para eventos, Wi-Fi e ambiente agradável — Belo Horizonte, Rua das Hortênsias.</p></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
