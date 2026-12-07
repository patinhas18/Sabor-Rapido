<?php
/**
 * ==============================================================
 * FICHEIRO : cliente/notificacoes.php
 * PERFIL   : Cliente
 * FUNÇÃO   : Lista de notificações e marca-as como lidas.
 * TABELAS  : notificacoes
 * NOTAS    : Cada mudança de estado cria uma notificação (ver mudar_estado()).
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
$u = exigir_perfil(array('cliente'));
$notas = q("SELECT * FROM notificacoes WHERE usuario_id=? ORDER BY id DESC LIMIT 50", array($u['id']))->fetchAll();
q("UPDATE notificacoes SET lida=1 WHERE usuario_id=?", array($u['id']));
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Notificações';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">🔔 Notificações</h3>
<?php if (!$notas): ?><div class="alert alert-info">Sem notificações.</div><?php endif; ?>
<div class="list-group">
<?php foreach ($notas as $n): ?>
  <a class="list-group-item list-group-item-action <?php echo $n['lida'] ? '' : 'list-group-item-warning'; ?>" href="<?php echo url('cliente/pedido.php?id=' . (int)$n['pedido_id']); ?>">
    <div class="d-flex justify-content-between"><span><?php echo e($n['mensagem']); ?></span><small class="text-muted"><?php echo dh($n['criada_em']); ?></small></div>
  </a>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
