<?php
/**
 * ==============================================================
 * FICHEIRO : registo.php
 * PERFIL   : Visitante
 * FUNÇÃO   : Auto-registo de CLIENTES (nunca cria funcionários/administradores).
 * TABELAS  : usuarios
 * NOTAS    : 1) valida dados no servidor  2) email único  3) password_hash  4) cria conta  5) inicia sessão
 * ==============================================================
 */
require __DIR__ . '/includes/init.php';
$u = usuario_atual();
if ($u) { redirect(home_do_perfil($u['perfil'])); }
$next = safe_next(get('next', post('next')));
$erros = array();
$v = array('nome' => '', 'email' => '', 'telefone' => '');
// [2] PROCESSAR FORMULÁRIO (POST): csrf_check() -> validar -> gravar na BD -> redirect (padrão Post/Redirect/Get, evita reenvio ao atualizar).
if (is_post()) {
    csrf_check();
    $v['nome'] = post('nome'); $v['email'] = strtolower(post('email')); $v['telefone'] = post('telefone');
    $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
    $conf = isset($_POST['confirmar']) ? $_POST['confirmar'] : '';
    // VALIDAÇÃO NO SERVIDOR (nunca confiar só nas validações do HTML)
    if (strlen($v['nome']) < 3) { $erros[] = 'Indique o seu nome completo.'; }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) { $erros[] = 'Email inválido.'; }
    if (!preg_match('/^[0-9+ ]{9,20}$/', $v['telefone'])) { $erros[] = 'Contacto inválido (9 a 20 dígitos).'; }
    if (strlen($senha) < 6) { $erros[] = 'A palavra-passe deve ter pelo menos 6 caracteres.'; }
    if ($senha !== $conf) { $erros[] = 'As palavras-passe não coincidem.'; }
    if (!$erros && q("SELECT id FROM usuarios WHERE email=?", array($v['email']))->fetch()) { $erros[] = 'Este email já está registado.'; }
    if (!$erros) {
        // Perfil FIXO 'cliente': ninguém se regista como administrador. Palavra-passe guardada com password_hash().
        q("INSERT INTO usuarios(nome,email,telefone,senha,perfil) VALUES(?,?,?,?,'cliente')",
          array($v['nome'], $v['email'], $v['telefone'], password_hash($senha, PASSWORD_DEFAULT)));
        session_regenerate_id(true);
        $_SESSION['uid'] = db()->lastInsertId();
        usuario_atual(true);
        flash('success', 'Conta criada com sucesso. Bem-vindo(a)!');
        redirect($next !== '' ? $next : 'index.php');
    }
}
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Criar conta';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6">
  <div class="card shadow-sm"><div class="card-body p-4">
    <h4 class="mb-3">Criar conta de cliente</h4>
    <?php foreach ($erros as $er): ?><div class="alert alert-danger py-2"><?php echo e($er); ?></div><?php endforeach; ?>
    <form method="post"><?php echo csrf_field(); ?>
      <input type="hidden" name="next" value="<?php echo e($next); ?>">
      <div class="mb-3"><label class="form-label">Nome completo</label><input name="nome" class="form-control" value="<?php echo e($v['nome']); ?>" required></div>
      <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?php echo e($v['email']); ?>" required></div>
        <div class="col-md-6 mb-3"><label class="form-label">Contacto</label><input name="telefone" class="form-control" value="<?php echo e($v['telefone']); ?>" placeholder="84 000 0000" required></div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">Palavra-passe</label><input type="password" name="senha" class="form-control" required></div>
        <div class="col-md-6 mb-3"><label class="form-label">Confirmar</label><input type="password" name="confirmar" class="form-control" required></div>
      </div>
      <button class="btn btn-primary w-100">Criar conta</button>
    </form>
    <p class="mt-3 mb-0 small">Já tem conta? <a href="<?php echo url('login.php' . ($next ? '?next=' . urlencode($next) : '')); ?>">Entrar</a></p>
  </div></div>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
