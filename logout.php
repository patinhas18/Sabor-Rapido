<?php
/**
 * ==============================================================
 * FICHEIRO : logout.php
 * PERFIL   : Autenticado
 * FUNÇÃO   : Termina a sessão: limpa $_SESSION, destrói e redireciona.
 * TABELAS  : —
 * NOTAS    : session_destroy() apaga também o carrinho.
 * ==============================================================
 */
require __DIR__ . '/includes/init.php';
if (usuario_atual()) { log_atividade('Fim de sessão'); }
$_SESSION = array();
session_destroy();
session_start();
flash('info', 'Sessão terminada.');
redirect('index.php');
