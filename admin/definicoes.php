<?php
/**
 * ==============================================================
 * FICHEIRO : admin/definicoes.php
 * PERFIL   : Administrador
 * FUNÇÃO   : Definições do restaurante: nome, contactos, taxa de entrega, avisos e dados de pagamento.
 * TABELAS  : configuracoes
 * NOTAS    : Tabela chave/valor lida por config_get().
 * ==============================================================
 */
require __DIR__ . '/../includes/init.php';
// [1] CONTROLO DE ACESSO: sem sessão -> login; perfil não permitido -> volta ao seu painel.
exigir_perfil(array('administrador'));
$campos = array('nome_restaurante' => 'Nome do restaurante', 'endereco' => 'Endereço', 'telefone' => 'Telefone',
    'horario' => 'Horário / reservas', 'slogan' => 'Slogan', 'aviso_promocao' => 'Aviso de promoção (página inicial)', 'taxa_entrega' => 'Taxa de entrega (' . MOEDA . ')',
    'info_transferencia' => 'Dados para transferência bancária', 'info_movel' => 'Dados para pagamento móvel');
// [2] PROCESSAR FORMULÁRIO (POST): csrf_check() -> validar -> gravar na BD -> redirect (padrão Post/Redirect/Get, evita reenvio ao atualizar).
if (is_post()) {
    csrf_check();
    $taxa = dec(post('taxa_entrega'));
    if ($taxa < 0 || post('nome_restaurante') === '') { flash('danger', 'Dados inválidos.'); }
    else {
        foreach ($campos as $k => $l) { config_set($k, $k === 'taxa_entrega' ? $taxa : post($k)); }
        log_atividade('Definições atualizadas');
        flash('success', 'Definições guardadas.');
    }
    redirect('admin/definicoes.php');
}
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Definições';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Definições do restaurante</h3>
<form method="post" class="card card-body shadow-sm col-lg-8"><?php echo csrf_field(); ?>
<?php foreach ($campos as $k => $l): ?><div class="mb-3"><label class="form-label"><?php echo e($l); ?></label><input name="<?php echo $k; ?>" class="form-control" value="<?php echo e(config_get($k)); ?>"></div><?php endforeach; ?>
<button class="btn btn-primary align-self-start">Guardar</button></form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
