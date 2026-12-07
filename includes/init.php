<?php
/**
 * ==============================================================
 * FICHEIRO : includes/init.php
 * PERFIL   : Todos
 * FUNÇÃO   : Ponto de arranque: inicia a sessão e carrega configuração, base de dados e funções. É o 1.º require de TODAS as páginas.
 * TABELAS  : —
 * NOTAS    : 1) sessão  2) config  3) db  4) funções
 * ==============================================================
 */
if (session_id() === '') {
    // Cookie de sessão HttpOnly: o JavaScript não consegue lê-lo.
    session_set_cookie_params(0, '/', null, false, true);
    // Inicia a sessão: guarda uid do utilizador, carrinho, token CSRF e mensagens flash.
    session_start();
}
// Ordem de carregamento: configuração -> ligação à BD -> funções.
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
