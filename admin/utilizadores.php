<?php
/**
 * ==============================================================
 * FICHEIRO : admin/utilizadores.php
 * PERFIL   : Administrador
 * FUNÇÃO   : Gestão de funcionários, entregadores, clientes e administradores.
 * TABELAS  : usuarios
 * NOTAS    : Impede o administrador de se desativar/eliminar a si próprio.
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
$adm = exigir_perfil(array('administrador'));
$perfis = perfis();
$filtro = get('perfil');
if (!isset($perfis[$filtro])) { $filtro = ''; }
// [2] PROCESSAR FORMULÁRIO (POST): csrf_check() -> validar -> gravar na BD -> redirect (padrão Post/Redirect/Get, evita reenvio ao atualizar).
if (is_post()) {
    csrf_check();
    $a = post('acao'); $id = (int)post('id');
    if ($a === 'guardar') {
        $nome = post('nome'); $email = strtolower(post('email')); $tel = post('telefone'); $perfil = post('perfil');
        $senha = isset($_POST['senha']) ? $_POST['senha'] : ''; $ativo = isset($_POST['ativo']) ? 1 : 0;
        $erro = '';
        if (strlen($nome) < 3) { $erro = 'Nome inválido.'; }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $erro = 'Email inválido.'; }
        elseif (!isset($perfis[$perfil])) { $erro = 'Perfil inválido.'; }
        elseif (!$id && strlen($senha) < 6) { $erro = 'Palavra-passe com pelo menos 6 caracteres.'; }
        elseif ($senha !== '' && strlen($senha) < 6) { $erro = 'Palavra-passe com pelo menos 6 caracteres.'; }
        elseif (q("SELECT id FROM usuarios WHERE email=? AND id<>?", array($email, $id))->fetch()) { $erro = 'Email já registado.'; }
        elseif ($id == $adm['id'] && ($perfil !== 'administrador' || !$ativo)) { $erro = 'Não pode alterar o seu próprio perfil/estado.'; }
        if ($erro) { flash('danger', $erro); }
        elseif ($id) {
            q("UPDATE usuarios SET nome=?,email=?,telefone=?,perfil=?,ativo=? WHERE id=?", array($nome, $email, $tel, $perfil, $ativo, $id));
            if ($senha !== '') { q("UPDATE usuarios SET senha=? WHERE id=?", array(password_hash($senha, PASSWORD_DEFAULT), $id)); }
            flash('success', 'Utilizador atualizado.'); log_atividade('Utilizador editado: ' . $email);
        } else {
            q("INSERT INTO usuarios(nome,email,telefone,senha,perfil,ativo) VALUES(?,?,?,?,?,?)", array($nome, $email, $tel, password_hash($senha, PASSWORD_DEFAULT), $perfil, $ativo));
            flash('success', 'Utilizador criado.'); log_atividade('Utilizador criado: ' . $email . ' (' . $perfil . ')');
        }
    } elseif ($a === 'eliminar') {
        if ($id == $adm['id']) { flash('danger', 'Não pode eliminar a sua própria conta.'); }
        else {
            try { q("DELETE FROM usuarios WHERE id=?", array($id)); flash('success', 'Utilizador eliminado.'); log_atividade('Utilizador eliminado #' . $id); }
            catch (PDOException $ex) { flash('danger', 'Não é possível eliminar: tem pedidos/entregas associados. Desative a conta.'); }
        }
    }
    redirect('admin/utilizadores.php' . ($filtro ? '?perfil=' . $filtro : ''));
}
$ed = get('editar') ? q("SELECT * FROM usuarios WHERE id=?", array((int)get('editar')))->fetch() : null;
$lista = $filtro ? q("SELECT * FROM usuarios WHERE perfil=? ORDER BY nome", array($filtro))->fetchAll() : q("SELECT * FROM usuarios ORDER BY perfil, nome")->fetchAll();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Utilizadores';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Utilizadores</h3>
<div class="mb-3">
  <a class="btn btn-sm <?php echo !$filtro ? 'btn-dark' : 'btn-outline-dark'; ?>" href="<?php echo url('admin/utilizadores.php'); ?>">Todos</a>
  <?php foreach ($perfis as $k => $n): ?><a class="btn btn-sm <?php echo $filtro === $k ? 'btn-dark' : 'btn-outline-dark'; ?>" href="<?php echo url('admin/utilizadores.php?perfil=' . $k); ?>"><?php echo e($n); ?>s</a><?php endforeach; ?>
</div>
<form method="post" class="card card-body shadow-sm mb-4 row g-2 flex-row"><?php echo csrf_field(); ?>
  <input type="hidden" name="acao" value="guardar"><input type="hidden" name="id" value="<?php echo $ed ? (int)$ed['id'] : 0; ?>">
  <div class="col-md-3"><label class="form-label small">Nome</label><input name="nome" class="form-control" required value="<?php echo e($ed ? $ed['nome'] : ''); ?>"></div>
  <div class="col-md-3"><label class="form-label small">Email</label><input type="email" name="email" class="form-control" required value="<?php echo e($ed ? $ed['email'] : ''); ?>"></div>
  <div class="col-md-2"><label class="form-label small">Contacto</label><input name="telefone" class="form-control" value="<?php echo e($ed ? $ed['telefone'] : ''); ?>"></div>
  <div class="col-md-2"><label class="form-label small">Perfil</label><select name="perfil" class="form-select">
    <?php foreach ($perfis as $k => $n): $sel = $ed ? $ed['perfil'] === $k : ($filtro ? $filtro === $k : $k === 'funcionario'); ?><option value="<?php echo $k; ?>" <?php echo $sel ? 'selected' : ''; ?>><?php echo e($n); ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><label class="form-label small">Palavra-passe<?php echo $ed ? ' (vazio = manter)' : ''; ?></label><input type="password" name="senha" class="form-control" <?php echo $ed ? '' : 'required'; ?>></div>
  <div class="col-12 d-flex align-items-center gap-3">
    <div class="form-check"><input class="form-check-input" type="checkbox" name="ativo" id="ua" <?php echo (!$ed || $ed['ativo']) ? 'checked' : ''; ?>><label class="form-check-label" for="ua">Conta ativa</label></div>
    <button class="btn btn-primary"><?php echo $ed ? 'Atualizar' : 'Criar utilizador'; ?></button>
    <?php if ($ed): ?><a class="btn btn-outline-secondary" href="<?php echo url('admin/utilizadores.php'); ?>">Cancelar</a><?php endif; ?>
  </div>
</form>
<div class="table-responsive"><table class="table bg-white align-middle">
  <thead><tr><th>Nome</th><th>Email</th><th>Contacto</th><th>Perfil</th><th>Estado</th><th></th></tr></thead><tbody>
  <?php foreach ($lista as $x): ?>
    <tr><td><?php echo e($x['nome']); ?></td><td><?php echo e($x['email']); ?></td><td><?php echo e($x['telefone']); ?></td><td><?php echo e($perfis[$x['perfil']]); ?></td>
    <td><span class="badge bg-<?php echo $x['ativo'] ? 'success' : 'secondary'; ?>"><?php echo $x['ativo'] ? 'Ativa' : 'Inativa'; ?></span></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?php echo url('admin/utilizadores.php?editar=' . (int)$x['id'] . ($filtro ? '&perfil=' . $filtro : '')); ?>">Editar</a>
    <?php if ($x['id'] != $adm['id']): ?><form method="post" class="d-inline" onsubmit="return confirm('Eliminar utilizador?')"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="eliminar"><input type="hidden" name="id" value="<?php echo (int)$x['id']; ?>"><button class="btn btn-sm btn-outline-danger">Eliminar</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
