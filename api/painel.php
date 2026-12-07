<?php
/**
 * ==============================================================
 * FICHEIRO : api/painel.php
 * PERFIL   : Funcionário/Admin/Entregador (AJAX)
 * FUNÇÃO   : Devolve um "hash" dos pedidos ativos; a página recarrega quando muda (novo pedido, novo estado).
 * TABELAS  : pedidos, entregas
 * NOTAS    : Polling simples a cada 10-15 s — sem WebSockets.
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
header('Content-Type: application/json');
$u = usuario_atual();
if (!$u || $u['perfil'] === 'cliente') { http_response_code(403); echo '{}'; exit; }
// Devolve apenas um HASH do conjunto de pedidos ativos. Se mudar, o JavaScript recarrega a página (polling simples).
if ($u['perfil'] === 'entregador') {
    $rows = q("SELECT p.id, p.estado FROM pedidos p JOIN entregas e ON e.pedido_id=p.id WHERE e.entregador_id=? ORDER BY p.id", array($u['id']))->fetchAll();
} else {
    $rows = q("SELECT id, estado FROM pedidos WHERE estado NOT IN ('entregue','concluido','cancelado','rejeitado') ORDER BY id")->fetchAll();
}
echo json_encode(array('h' => md5(json_encode($rows))));
