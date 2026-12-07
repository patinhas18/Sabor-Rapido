<?php
/**
 * ==============================================================
 * FICHEIRO : admin/pratos.php
 * PERFIL   : Administrador
 * FUNÇÃO   : CRUD de pratos (criar, editar, eliminar, disponibilidade, imagem).
 * TABELAS  : pratos, categorias
 * NOTAS    : Upload validado em upload_imagem(). Eliminar prato não apaga o histórico (itens_pedido guarda o nome).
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
        $nome = post('nome'); $cat = (int)post('categoria_id'); $desc = post('descricao');
        $preco = dec(post('preco')); $disp = isset($_POST['disponivel']) ? 1 : 0;
        if ($nome === '' || $cat <= 0 || $preco <= 0) { flash('danger', 'Preencha nome, categoria e um preço válido.'); }
        else {
            $img = upload_imagem('imagem');
            if ($img === false) { flash('danger', 'Imagem inválida (jpg, png, webp ou gif, até 3 MB).'); }
            else {
                if ($id) {
                    if ($img) {
                        q("UPDATE pratos SET categoria_id=?,nome=?,descricao=?,preco=?,disponivel=?,imagem=? WHERE id=?", array($cat, $nome, $desc, $preco, $disp, $img, $id));
                    } else {
                        q("UPDATE pratos SET categoria_id=?,nome=?,descricao=?,preco=?,disponivel=? WHERE id=?", array($cat, $nome, $desc, $preco, $disp, $id));
                    }
                    log_atividade('Prato editado: ' . $nome);
                } else {
                    q("INSERT INTO pratos(categoria_id,nome,descricao,preco,disponivel,imagem) VALUES(?,?,?,?,?,?)", array($cat, $nome, $desc, $preco, $disp, $img));
                    log_atividade('Prato criado: ' . $nome);
                }
                flash('success', 'Prato guardado.');
            }
        }
    } elseif ($a === 'toggle') {
        q("UPDATE pratos SET disponivel=1-disponivel WHERE id=?", array($id));
    } elseif ($a === 'eliminar') {
        $p = q("SELECT nome,imagem FROM pratos WHERE id=?", array($id))->fetch();
        if ($p) {
            q("DELETE FROM pratos WHERE id=?", array($id));
            if ($p['imagem'] && is_file(__DIR__ . '/../uploads/' . $p['imagem'])) { @unlink(__DIR__ . '/../uploads/' . $p['imagem']); }
            log_atividade('Prato eliminado: ' . $p['nome']);
            flash('success', 'Prato eliminado.');
        }
    }
    redirect('admin/pratos.php');
}
$cats = q("SELECT * FROM categorias ORDER BY nome")->fetchAll();
$ed = get('editar') ? q("SELECT * FROM pratos WHERE id=?", array((int)get('editar')))->fetch() : null;
$pratos = q(pratos_sql('1=1', 'c.id, p.id'))->fetchAll();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Pratos';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Gestão de pratos</h3>
<div class="card shadow-sm mb-4"><div class="card-body">
  <h5><?php echo $ed ? 'Editar prato' : 'Novo prato'; ?></h5>
  <?php if (!$cats): ?><div class="alert alert-warning">Crie primeiro uma categoria.</div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="row g-3"><?php echo csrf_field(); ?>
    <input type="hidden" name="acao" value="guardar"><input type="hidden" name="id" value="<?php echo $ed ? (int)$ed['id'] : 0; ?>">
    <div class="col-md-4"><label class="form-label">Nome</label><input name="nome" class="form-control" required value="<?php echo e($ed ? $ed['nome'] : ''); ?>"></div>
    <div class="col-md-3"><label class="form-label">Categoria</label><select name="categoria_id" class="form-select" required>
      <?php foreach ($cats as $c): ?><option value="<?php echo (int)$c['id']; ?>" <?php echo ($ed && $ed['categoria_id'] == $c['id']) ? 'selected' : ''; ?>><?php echo e($c['nome']); ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label">Preço (<?php echo MOEDA; ?>)</label><input name="preco" class="form-control" required value="<?php echo e($ed ? $ed['preco'] : ''); ?>"></div>
    <div class="col-md-3"><label class="form-label">Imagem</label><input type="file" name="imagem" accept="image/*" class="form-control"></div>
    <div class="col-md-9"><label class="form-label">Descrição</label><textarea name="descricao" rows="2" class="form-control"><?php echo e($ed ? $ed['descricao'] : ''); ?></textarea></div>
    <div class="col-md-3 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="disponivel" id="disp" <?php echo (!$ed || $ed['disponivel']) ? 'checked' : ''; ?>><label class="form-check-label" for="disp">Disponível</label></div></div>
    <div class="col-12"><button class="btn btn-primary">Guardar</button> <?php if ($ed): ?><a href="<?php echo url('admin/pratos.php'); ?>" class="btn btn-outline-secondary">Cancelar</a><?php endif; ?></div>
  </form>
</div></div>
<div class="table-responsive"><table class="table bg-white align-middle">
  <thead><tr><th></th><th>Prato</th><th>Categoria</th><th>Preço</th><th>Promo</th><th>Disp.</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($pratos as $p): ?>
    <tr>
      <td style="width:60px"><?php if ($p['imagem']): ?><img src="<?php echo url('uploads/' . e($p['imagem'])); ?>" width="50" height="50" style="object-fit:cover" class="rounded"><?php else: ?>🍽️<?php endif; ?></td>
      <td><?php echo e($p['nome']); ?></td><td><?php echo e($p['categoria']); ?></td><td><?php echo moeda($p['preco']); ?></td>
      <td><?php echo $p['desconto'] ? '<span class="badge bg-danger">-' . (int)$p['desconto'] . '%</span>' : '-'; ?></td>
      <td><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="toggle"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>"><button class="btn btn-sm btn-<?php echo $p['disponivel'] ? 'success' : 'secondary'; ?>"><?php echo $p['disponivel'] ? 'Sim' : 'Não'; ?></button></form></td>
      <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?php echo url('admin/pratos.php?editar=' . (int)$p['id']); ?>">Editar</a>
        <form method="post" class="d-inline" onsubmit="return confirm('Eliminar este prato?')"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="eliminar"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>"><button class="btn btn-sm btn-outline-danger">Eliminar</button></form></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
