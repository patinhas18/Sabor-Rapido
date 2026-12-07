<?php
/**
 * ==============================================================
 * FICHEIRO : admin/atividades.php
 * PERFIL   : Administrador
 * FUNÇÃO   : Histórico de atividades (auditoria).
 * TABELAS  : atividades, usuarios
 * NOTAS    : Preenchido por log_atividade().
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
exigir_perfil(array('administrador'));
$lista = q("SELECT a.*, u.nome, u.perfil FROM atividades a LEFT JOIN usuarios u ON u.id=a.usuario_id ORDER BY a.id DESC LIMIT 200")->fetchAll();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Atividades';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Histórico de atividades</h3>
<div class="table-responsive"><table class="table table-sm bg-white"><thead><tr><th>Data</th><th>Utilizador</th><th>Ação</th></tr></thead><tbody>
<?php foreach ($lista as $a): ?><tr><td><?php echo dh($a['criado_em']); ?></td><td><?php echo e($a['nome'] ? $a['nome'] . ' (' . $a['perfil'] . ')' : 'sistema'); ?></td><td><?php echo e($a['acao']); ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
