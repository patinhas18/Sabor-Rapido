<?php
/**
 * ==============================================================
 * FICHEIRO : login.php
 * PERFIL   : Visitante
 * FUNÇÃO   : Autenticação por email + palavra-passe.
 * TABELAS  : usuarios
 * NOTAS    : 1) recebe POST  2) valida CSRF  3) procura email  4) password_verify  5) regenera sessão  6) guarda uid  7) redireciona para o painel do perfil
 * ==============================================================
 */
require __DIR__ . '/includes/init.php';
$u = usuario_atual();
if ($u) { redirect(home_do_perfil($u['perfil'])); }
// ?next = página a que o cliente queria ir (ex.: checkout) antes de ser mandado fazer login.
$next = safe_next(get('next', post('next')));
$erro = '';
// [2] PROCESSAR FORMULÁRIO (POST): csrf_check() -> validar -> gravar na BD -> redirect (padrão Post/Redirect/Get, evita reenvio ao atualizar).
if (is_post()) {
    csrf_check();
    $email = strtolower(post('email'));
    $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
    // (1) procura o utilizador pelo email (consulta preparada)
    $r = q("SELECT * FROM usuarios WHERE email=?", array($email))->fetch();
    // (2) password_verify compara com o hash bcrypt guardado. A palavra-passe NUNCA fica em texto simples.
    if ($r && $r['ativo'] && password_verify($senha, $r['senha'])) {
        // (3) novo ID de sessão depois do login (evita fixação de sessão)
        session_regenerate_id(true);
        // (4) guarda só o ID do utilizador na sessão
        $_SESSION['uid'] = $r['id'];
        usuario_atual(true);
        log_atividade('Início de sessão');
        // (5) cliente volta ao que estava a fazer; os outros perfis vão para o seu painel
        if ($r['perfil'] === 'cliente' && $next !== '') { redirect($next); }
        redirect(home_do_perfil($r['perfil']));
    }
    $erro = 'Email ou palavra-passe incorretos (ou conta desativada). Use o email completo, por exemplo admin@restaurante.co.mz.';
    if ((int)q("SELECT COUNT(*) FROM usuarios")->fetchColumn() === 0) {
        $erro = 'Ainda não existem contas. Abra primeiro o ficheiro install.php.';
    }
}
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Entrar';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-5">
  <div class="card shadow-sm"><div class="card-body p-4">
    <h4 class="mb-3">Entrar</h4>
    <?php if ($erro): ?><div class="alert alert-danger"><?php echo e($erro); ?></div><?php endif; ?>
    <form method="post"><?php echo csrf_field(); ?>
      <input type="hidden" name="next" value="<?php echo e($next); ?>">
      <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required autofocus></div>
      <div class="mb-3"><label class="form-label">Palavra-passe</label><input type="password" name="senha" class="form-control" required></div>
      <button class="btn btn-primary w-100">Entrar</button>
    </form>
    <p class="mt-3 mb-0 small">Ainda não tem conta? <a href="<?php echo url('registo.php' . ($next ? '?next=' . urlencode($next) : '')); ?>">Registe-se</a></p>
  </div></div>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
