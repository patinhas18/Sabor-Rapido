<?php
/**
 * ==============================================================
 * FICHEIRO : admin/promocoes.php
 * PERFIL   : Administrador
 * FUNÇÃO   : CRUD de promoções (desconto % por prato e período).
 * TABELAS  : promocoes, pratos
 * NOTAS    : pratos_sql() aplica automaticamente a promoção em vigor.
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
exigir_perfil(array('administrador'));
// [2] PROCESSAR FORMULÁRIO (POST): csrf_check() -> validar -> gravar na BD -> redirect (padrão Post/Redirect/Get, evita reenvio ao atualizar).
if (is_post()) {
    csrf_check();
    $a = post('acao'); $id = (int)post('id');
    if ($a === 'guardar') {
        $t = post('titulo'); $pr = (int)post('prato_id'); $d = dec(post('desconto')); $i = post('data_inicio'); $f = post('data_fim'); $at = isset($_POST['ativo']) ? 1 : 0;
        if ($t === '' || $pr <= 0 || $d <= 0 || $d > 100 || $i === '' || $f === '' || $f < $i) { flash('danger', 'Dados inválidos (desconto 1–100% e datas coerentes).'); }
        elseif ($id) { q("UPDATE promocoes SET titulo=?,prato_id=?,desconto=?,data_inicio=?,data_fim=?,ativo=? WHERE id=?", array($t, $pr, $d, $i, $f, $at, $id)); flash('success', 'Promoção atualizada.'); log_atividade('Promoção editada: ' . $t); }
        else { q("INSERT INTO promocoes(titulo,prato_id,desconto,data_inicio,data_fim,ativo) VALUES(?,?,?,?,?,?)", array($t, $pr, $d, $i, $f, $at)); flash('success', 'Promoção criada.'); log_atividade('Promoção criada: ' . $t); }
    } elseif ($a === 'eliminar') {
        q("DELETE FROM promocoes WHERE id=?", array($id)); flash('success', 'Promoção eliminada.'); log_atividade('Promoção eliminada #' . $id);
    }
    redirect('admin/promocoes.php');
}
$ed = get('editar') ? q("SELECT * FROM promocoes WHERE id=?", array((int)get('editar')))->fetch() : null;
$pratos = q("SELECT id,nome FROM pratos ORDER BY nome")->fetchAll();
$lista = q("SELECT pr.*, p.nome AS prato FROM promocoes pr JOIN pratos p ON p.id=pr.prato_id ORDER BY pr.id DESC")->fetchAll();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Promoções';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Promoções</h3>
<form method="post" class="card card-body shadow-sm mb-4 row g-2 flex-row"><?php echo csrf_field(); ?>
  <input type="hidden" name="acao" value="guardar"><input type="hidden" name="id" value="<?php echo $ed ? (int)$ed['id'] : 0; ?>">
  <div class="col-md-3"><label class="form-label small">Título</label><input name="titulo" class="form-control" required value="<?php echo e($ed ? $ed['titulo'] : ''); ?>"></div>
  <div class="col-md-3"><label class="form-label small">Prato</label><select name="prato_id" class="form-select" required>
    <?php foreach ($pratos as $p): ?><option value="<?php echo (int)$p['id']; ?>" <?php echo ($ed && $ed['prato_id'] == $p['id']) ? 'selected' : ''; ?>><?php echo e($p['nome']); ?></option><?php endforeach; ?></select></div>
  <div class="col-md-1"><label class="form-label small">Desc. %</label><input name="desconto" class="form-control" required value="<?php echo e($ed ? $ed['desconto'] : ''); ?>"></div>
  <div class="col-md-2"><label class="form-label small">Início</label><input type="date" name="data_inicio" class="form-control" required value="<?php echo e($ed ? $ed['data_inicio'] : date('Y-m-d')); ?>"></div>
  <div class="col-md-2"><label class="form-label small">Fim</label><input type="date" name="data_fim" class="form-control" required value="<?php echo e($ed ? $ed['data_fim'] : date('Y-m-d')); ?>"></div>
  <div class="col-md-1 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="ativo" id="at" <?php echo (!$ed || $ed['ativo']) ? 'checked' : ''; ?>><label for="at" class="form-check-label">Ativa</label></div></div>
  <div class="col-12"><button class="btn btn-primary"><?php echo $ed ? 'Atualizar' : 'Criar promoção'; ?></button> <?php if ($ed): ?><a class="btn btn-outline-secondary" href="<?php echo url('admin/promocoes.php'); ?>">Cancelar</a><?php endif; ?></div>
</form>
<table class="table bg-white align-middle"><thead><tr><th>Título</th><th>Prato</th><th>Desconto</th><th>Período</th><th>Estado</th><th></th></tr></thead><tbody>
<?php foreach ($lista as $p): $vig = $p['ativo'] && date('Y-m-d') >= $p['data_inicio'] && date('Y-m-d') <= $p['data_fim']; ?>
  <tr><td><?php echo e($p['titulo']); ?></td><td><?php echo e($p['prato']); ?></td><td><?php echo (float)$p['desconto']; ?>%</td>
  <td><?php echo e($p['data_inicio']); ?> → <?php echo e($p['data_fim']); ?></td><td><span class="badge bg-<?php echo $vig ? 'success' : 'secondary'; ?>"><?php echo $vig ? 'Em vigor' : 'Inativa/expirada'; ?></span></td>
  <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?php echo url('admin/promocoes.php?editar=' . (int)$p['id']); ?>">Editar</a>
  <form method="post" class="d-inline" onsubmit="return confirm('Eliminar promoção?')"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="eliminar"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>"><button class="btn btn-sm btn-outline-danger">Eliminar</button></form></td></tr>
<?php endforeach; ?></tbody></table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
