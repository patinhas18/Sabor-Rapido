<?php
/**
 * ==============================================================
 * FICHEIRO : install.php
 * PERFIL   : Instalação
 * FUNÇÃO   : Cria/repõe as 4 contas iniciais e os dados do restaurante. Protegido por config/instalado.lock.
 * TABELAS  : usuarios, configuracoes
 * NOTAS    : APAGAR este ficheiro depois de instalar.
 * ==============================================================
 */
// Cria (ou repõe) as contas iniciais e define o nome/morada do restaurante.
// Corre uma vez e cria config/instalado.lock. Para repor as contas mais tarde,
// apague esse ficheiro .lock e abra esta página outra vez. Em produção, apague install.php.
require __DIR__ . '/includes/init.php';
$lock = __DIR__ . '/config/instalado.lock';
$feito = false; $aviso = '';
$contas = array(
    array('Administrador', 'admin@restaurante.co.mz', '84 111 1111', 'Admin@123', 'administrador'),
    array('Funcionário Demo', 'funcionario@restaurante.co.mz', '84 222 2222', 'Func@123', 'funcionario'),
    array('Entregador Demo', 'entregador@restaurante.co.mz', '84 333 3333', 'Entrega@123', 'entregador'),
    array('Cliente Demo', 'cliente@restaurante.co.mz', '84 444 4444', 'Cliente@123', 'cliente')
);
if (!file_exists($lock)) {
    foreach ($contas as $c) {
        $hash = password_hash($c[3], PASSWORD_DEFAULT);
        $ex = q("SELECT id FROM usuarios WHERE email=?", array($c[1]))->fetch();
        if ($ex) {
            q("UPDATE usuarios SET nome=?, telefone=?, senha=?, perfil=?, ativo=1 WHERE id=?", array($c[0], $c[2], $hash, $c[4], $ex['id']));
        } else {
            q("INSERT INTO usuarios(nome,email,telefone,senha,perfil,ativo) VALUES(?,?,?,?,?,1)", array($c[0], $c[1], $c[2], $hash, $c[4]));
        }
    }
    config_set('nome_restaurante', 'Buvane');
    config_set('endereco', 'Belo Horizonte, Rua das Hortênsias (paragem Palhota)');
    config_set('telefone', '845 177 958 / 843 015 233');
    config_set('horario', 'Faça já a sua reserva: 845 177 958 / 843 015 233');
    config_set('slogan', 'Bom comer, boa música, boas memórias!');
    config_set('aviso_promocao', 'Domingo é dia de pizza: paga uma, leva duas — todos os domingos!');
    q("UPDATE configuracoes SET valor=REPLACE(valor,'Sabores de Maputo','Buvane')");
    if (@file_put_contents($lock, date('c')) === false) {
        $aviso = 'Não foi possível criar config/instalado.lock. Apague este ficheiro (install.php) por segurança.';
    }
    $feito = true;
}
?><!DOCTYPE html><html lang="pt"><head><meta charset="utf-8"><title>Instalação</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="container py-5">
<?php if ($feito): ?>
  <h3>✅ Instalação concluída — Buvane, Belo Horizonte</h3>
  <p>Contas criadas/repostas. Entre com o <strong>email completo</strong>:</p>
  <table class="table w-auto"><tr><th>Perfil</th><th>Email</th><th>Palavra-passe</th></tr>
  <?php foreach ($contas as $c): ?><tr><td><?php echo e($c[4]); ?></td><td><?php echo e($c[1]); ?></td><td><?php echo e($c[3]); ?></td></tr><?php endforeach; ?></table>
  <?php if ($aviso): ?><div class="alert alert-danger"><?php echo e($aviso); ?></div><?php endif; ?>
  <div class="alert alert-warning">Altere estas palavras-passe e apague o ficheiro <strong>install.php</strong>.</div>
  <a class="btn btn-primary" href="<?php echo url('login.php'); ?>">Ir para o login</a>
<?php else: ?>
  <div class="alert alert-info">A instalação já foi executada. Para repor as contas, apague <code>config/instalado.lock</code> e volte a abrir esta página. Depois apague <code>install.php</code>.</div>
<?php endif; ?>
</body></html>
