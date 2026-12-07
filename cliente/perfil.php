<?php
/**
 * ==============================================================
 * FICHEIRO : cliente/perfil.php
 * PERFIL   : Cliente
 * FUNÇÃO   : Editar nome/contacto e alterar palavra-passe.
 * TABELAS  : usuarios
 * NOTAS    : Para mudar a palavra-passe exige a atual (password_verify).
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
$u = exigir_perfil(array('cliente'));
// [2] PROCESSAR FORMULÁRIO (POST): csrf_check() -> validar -> gravar na BD -> redirect (padrão Post/Redirect/Get, evita reenvio ao atualizar).
if (is_post()) {
    csrf_check();
    if (post('acao') === 'dados') {
        $nome = post('nome'); $tel = post('telefone');
        if (strlen($nome) < 3 || !preg_match('/^[0-9+ ]{9,20}$/', $tel)) { flash('danger', 'Dados inválidos.'); }
        else { q("UPDATE usuarios SET nome=?, telefone=? WHERE id=?", array($nome, $tel, $u['id'])); flash('success', 'Perfil atualizado.'); }
    } elseif (post('acao') === 'senha') {
        $r = q("SELECT senha FROM usuarios WHERE id=?", array($u['id']))->fetch();
        $nova = isset($_POST['nova']) ? $_POST['nova'] : '';
        if (!password_verify(isset($_POST['atual']) ? $_POST['atual'] : '', $r['senha'])) { flash('danger', 'Palavra-passe atual incorreta.'); }
        elseif (strlen($nova) < 6 || $nova !== (isset($_POST['conf']) ? $_POST['conf'] : '')) { flash('danger', 'Nova palavra-passe inválida ou não coincide.'); }
        else { q("UPDATE usuarios SET senha=? WHERE id=?", array(password_hash($nova, PASSWORD_DEFAULT), $u['id'])); flash('success', 'Palavra-passe alterada.'); }
    }
    redirect('cliente/perfil.php');
}
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Perfil';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">O meu perfil</h3>
<div class="row g-4">
  <div class="col-md-6"><div class="card card-body shadow-sm"><h5>Dados pessoais</h5>
    <form method="post"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="dados">
      <div class="mb-3"><label class="form-label">Nome</label><input name="nome" class="form-control" value="<?php echo e($u['nome']); ?>" required></div>
      <div class="mb-3"><label class="form-label">Email</label><input class="form-control" value="<?php echo e($u['email']); ?>" disabled></div>
      <div class="mb-3"><label class="form-label">Contacto</label><input name="telefone" class="form-control" value="<?php echo e($u['telefone']); ?>" required></div>
      <button class="btn btn-primary">Guardar</button></form></div></div>
  <div class="col-md-6"><div class="card card-body shadow-sm"><h5>Alterar palavra-passe</h5>
    <form method="post"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="senha">
      <div class="mb-3"><label class="form-label">Atual</label><input type="password" name="atual" class="form-control" required></div>
      <div class="mb-3"><label class="form-label">Nova</label><input type="password" name="nova" class="form-control" required></div>
      <div class="mb-3"><label class="form-label">Confirmar nova</label><input type="password" name="conf" class="form-control" required></div>
      <button class="btn btn-primary">Alterar</button></form></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
