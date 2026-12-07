<?php
/**
 * ==============================================================
 * FICHEIRO : admin/categorias.php
 * PERFIL   : Administrador
 * FUNÇÃO   : CRUD de categorias.
 * TABELAS  : categorias, pratos
 * NOTAS    : Não deixa eliminar categoria com pratos (chave estrangeira RESTRICT).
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
        if (post('nome') === '') { flash('danger', 'Indique o nome.'); }
        elseif ($id) { q("UPDATE categorias SET nome=?, descricao=? WHERE id=?", array(post('nome'), post('descricao'), $id)); flash('success', 'Categoria atualizada.'); log_atividade('Categoria editada: ' . post('nome')); }
        else { q("INSERT INTO categorias(nome,descricao) VALUES(?,?)", array(post('nome'), post('descricao'))); flash('success', 'Categoria criada.'); log_atividade('Categoria criada: ' . post('nome')); }
    } elseif ($a === 'eliminar') {
        try { q("DELETE FROM categorias WHERE id=?", array($id)); flash('success', 'Categoria eliminada.'); log_atividade('Categoria eliminada #' . $id); }
        catch (PDOException $ex) { flash('danger', 'Não é possível eliminar: existem pratos nesta categoria.'); }
    }
    redirect('admin/categorias.php');
}
$ed = get('editar') ? q("SELECT * FROM categorias WHERE id=?", array((int)get('editar')))->fetch() : null;
$cats = q("SELECT c.*, (SELECT COUNT(*) FROM pratos p WHERE p.categoria_id=c.id) AS n FROM categorias c ORDER BY nome")->fetchAll();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Categorias';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Categorias</h3>
<form method="post" class="card card-body shadow-sm mb-4 row g-2 flex-row"><?php echo csrf_field(); ?>
  <input type="hidden" name="acao" value="guardar"><input type="hidden" name="id" value="<?php echo $ed ? (int)$ed['id'] : 0; ?>">
  <div class="col-md-4"><input name="nome" class="form-control" placeholder="Nome" required value="<?php echo e($ed ? $ed['nome'] : ''); ?>"></div>
  <div class="col-md-5"><input name="descricao" class="form-control" placeholder="Descrição" value="<?php echo e($ed ? $ed['descricao'] : ''); ?>"></div>
  <div class="col-md-3"><button class="btn btn-primary"><?php echo $ed ? 'Atualizar' : 'Adicionar'; ?></button> <?php if ($ed): ?><a class="btn btn-outline-secondary" href="<?php echo url('admin/categorias.php'); ?>">Cancelar</a><?php endif; ?></div>
</form>
<table class="table bg-white align-middle"><thead><tr><th>Nome</th><th>Descrição</th><th>Pratos</th><th></th></tr></thead><tbody>
<?php foreach ($cats as $c): ?>
  <tr><td><?php echo e($c['nome']); ?></td><td><?php echo e($c['descricao']); ?></td><td><?php echo (int)$c['n']; ?></td>
  <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?php echo url('admin/categorias.php?editar=' . (int)$c['id']); ?>">Editar</a>
  <form method="post" class="d-inline" onsubmit="return confirm('Eliminar categoria?')"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="eliminar"><input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>"><button class="btn btn-sm btn-outline-danger">Eliminar</button></form></td></tr>
<?php endforeach; ?></tbody></table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
