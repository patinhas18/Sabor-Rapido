<?php
/**
 * ==============================================================
 * FICHEIRO : includes/header.php
 * PERFIL   : Todos
 * FUNÇÃO   : Topo comum a todas as páginas: <head>, barra de navegação (muda conforme o perfil), contador do carrinho, notificações e mensagens flash.
 * TABELAS  : usuarios, notificacoes
 * NOTAS    : Usa $titulo definido pela página. Cada perfil vê um menu diferente.
 * ==============================================================
 */
$u = usuario_atual();
$perfil = $u ? $u['perfil'] : 'visitante';
$nnot = $u ? (int)q("SELECT COUNT(*) FROM notificacoes WHERE usuario_id=? AND lida=0", array($u['id']))->fetchColumn() : 0;
$ncarr = isset($_SESSION['carrinho']) ? array_sum($_SESSION['carrinho']) : 0;
$nome_rest = config_get('nome_restaurante', 'Restaurante');
if (!isset($titulo)) { $titulo = $nome_rest; }
$links = array();
if ($perfil === 'administrador') {
    $links = array('admin/index.php' => 'Dashboard', 'admin/pedidos.php' => 'Pedidos', 'admin/pratos.php' => 'Pratos',
        'admin/categorias.php' => 'Categorias', 'admin/promocoes.php' => 'Promoções', 'admin/pagamentos.php' => 'Pagamentos',
        'admin/utilizadores.php' => 'Utilizadores', 'admin/relatorios.php' => 'Relatórios',
        'admin/atividades.php' => 'Atividades', 'admin/definicoes.php' => 'Definições');
} elseif ($perfil === 'funcionario') {
    $links = array('funcionario/index.php' => 'Painel de pedidos');
} elseif ($perfil === 'entregador') {
    $links = array('entregador/index.php' => 'Minhas entregas');
} else {
    $links = array('index.php' => 'Início', 'menu.php' => 'Menu', 'index.php#promocoes' => 'Promoções');
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo e($titulo); ?> | <?php echo e($nome_rest); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?php echo url('assets/css/style.css'); ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
  <div class="container-fluid">
    <a class="navbar-brand" href="<?php echo url($u ? home_do_perfil($perfil) : 'index.php'); ?>">🍽️ <?php echo e($nome_rest); ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
        <?php foreach ($links as $href => $txt): ?>
          <li class="nav-item"><a class="nav-link" href="<?php echo url($href); ?>"><?php echo e($txt); ?></a></li>
        <?php endforeach; ?>
      </ul>
      <ul class="navbar-nav align-items-lg-center">
        <?php if ($perfil === 'visitante' || $perfil === 'cliente'): ?>
          <li class="nav-item"><a class="nav-link" href="<?php echo url('carrinho.php'); ?>">🛒 Carrinho <span class="badge bg-warning text-dark"><?php echo (int)$ncarr; ?></span></a></li>
        <?php endif; ?>
        <?php if ($perfil === 'cliente'): ?>
          <li class="nav-item"><a class="nav-link" href="<?php echo url('cliente/pedidos.php'); ?>">Meus pedidos</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo url('cliente/notificacoes.php'); ?>">🔔 <?php if ($nnot): ?><span class="badge bg-danger"><?php echo $nnot; ?></span><?php endif; ?></a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo url('cliente/perfil.php'); ?>">👤 <?php echo e($u['nome']); ?></a></li>
        <?php elseif ($u): ?>
          <li class="nav-item"><span class="navbar-text me-2"><?php echo e($u['nome']); ?> (<?php echo e(perfis()[$perfil]); ?>)</span></li>
        <?php endif; ?>
        <?php if ($u): ?>
          <li class="nav-item"><a class="btn btn-outline-light btn-sm" href="<?php echo url('logout.php'); ?>">Sair</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?php echo url('login.php'); ?>">Entrar</a></li>
          <li class="nav-item"><a class="btn btn-warning btn-sm" href="<?php echo url('registo.php'); ?>">Registar</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container-fluid container-xl py-4">
<?php foreach (flash() as $f): ?>
  <div class="alert alert-<?php echo e($f[0]); ?> alert-dismissible fade show"><?php echo e($f[1]); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endforeach; ?>
