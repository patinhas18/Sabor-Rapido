<?php
/**
 * ==============================================================
 * FICHEIRO : includes/db.php
 * PERFIL   : Todos
 * FUNÇÃO   : Ligação à base de dados com PDO (função db()) e atalho q() para consultas preparadas.
 * TABELAS  : —
 * NOTAS    : Parâmetros "?" em vez de juntar texto ao SQL = proteção contra SQL Injection.
 * ==============================================================
 */
// db(): liga à BD UMA só vez (static). ERRMODE_EXCEPTION = erros viram exceções que podemos tratar com try/catch.
function db() {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // false = a preparação é feita mesmo pelo MySQL (mais seguro).
                PDO::ATTR_EMULATE_PREPARES => false
            )
        );
    }
    return $pdo;
}
// Executa uma consulta preparada e devolve o statement
// q(): atalho para consultas PREPARADAS. Os valores vão em $params e substituem os "?" -> proteção contra SQL Injection.
function q($sql, $params = array()) {
    $s = db()->prepare($sql);
    $s->execute($params);
    return $s;
}
