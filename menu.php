<?php
/**
 * ==============================================================
 * FICHEIRO : menu.php
 * PERFIL   : Visitante/Cliente
 * FUNÇÃO   : Menu completo com pesquisa por nome e filtro por categoria.
 * TABELAS  : pratos, categorias, promocoes
 * NOTAS    : Filtros montados com parâmetros "?" (seguros).
 * ==============================================================
 */
require __DIR__ . '/includes/init.php';
$busca = get('q'); $cat = (int)get('cat');
$where = '1=1'; $par = array();
if ($busca !== '') { $where .= " AND (p.nome LIKE ? OR p.descricao LIKE ?)"; $par[] = "%$busca%"; $par[] = "%$busca%"; }
if ($cat > 0) { $where .= " AND p.categoria_id=?"; $par[] = $cat; }
$pratos = q(pratos_sql($where, 'c.id, p.id'), $par)->fetchAll();
$cats = q("SELECT * FROM categorias ORDER BY nome")->fetchAll();
// [4] VISTA: daqui para baixo é HTML (header + conteúdo + footer); dados passados com e() contra XSS.
$titulo = 'Menu';
require __DIR__ . '/includes/header.php';
?>
<h3 class="mb-3">Menu</h3>
<form class="row g-2 mb-4" method="get">
  <div class="col-md-6"><input type="search" name="q" class="form-control" placeholder="Pesquisar prato..." value="<?php echo e($busca); ?>"></div>
  <div class="col-md-4">
    <select name="cat" class="form-select">
      <option value="0">Todas as categorias</option>
      <?php foreach ($cats as $c): ?><option value="<?php echo (int)$c['id']; ?>" <?php echo $cat == $c['id'] ? 'selected' : ''; ?>><?php echo e($c['nome']); ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2"><button class="btn btn-dark w-100">Filtrar</button></div>
</form>
<div class="row g-3">
  <?php if (!$pratos): ?><p class="text-muted">Nenhum prato encontrado.</p><?php endif; ?>
  <?php foreach ($pratos as $p) { echo card_prato($p); } ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
