<?php
/**
 * ==============================================================
 * FICHEIRO : config/config.php
 * PERFIL   : Todos
 * FUNÇÃO   : Configuração geral: dados da base de dados, pasta do site (BASE_URL), moeda e fuso horário.
 * TABELAS  : —
 * NOTAS    : Alterar só aqui se o MySQL tiver outra palavra-passe ou se a pasta não se chamar "restaurante".
 * ==============================================================
 */
// ===== Configuração geral =====
define('DB_HOST', 'localhost');
define('DB_NAME', 'restaurante');
define('DB_USER', 'root');
define('DB_PASS', '');            // XAMPP: palavra-passe vazia por omissão
define('BASE_URL', '/restaurante'); // pasta dentro de htdocs (sem barra final)
define('MOEDA', 'MT');
date_default_timezone_set('Africa/Maputo');
