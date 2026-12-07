<?php
/**
 * ==============================================================
 * FICHEIRO : api/estado.php
 * PERFIL   : Cliente (AJAX)
 * FUNÇÃO   : Devolve um "hash" do estado do pedido para o JavaScript saber se mudou.
 * TABELAS  : pedidos, pagamentos, entregas
 * NOTAS    : Resposta JSON {h:"..."}. Usado por vigiar() em assets/js/app.js.
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
header('Content-Type: application/json');
$u = usuario_atual();
if (!$u || $u['perfil'] !== 'cliente') { http_response_code(403); echo '{}'; exit; }
// Junta pedido + pagamento + entrega e devolve um hash; só o dono do pedido (cliente_id) consegue ver
$r = q("SELECT p.estado, pg.estado AS pe, pg.referencia, (SELECT COUNT(*) FROM entregas e WHERE e.pedido_id=p.id) AS en
        FROM pedidos p JOIN pagamentos pg ON pg.pedido_id=p.id WHERE p.id=? AND p.cliente_id=?", array((int)get('id'), $u['id']))->fetch();
echo json_encode(array('h' => md5(json_encode($r))));
