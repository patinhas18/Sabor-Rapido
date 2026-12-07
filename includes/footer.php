</main>
<footer class="bg-dark text-light py-3 mt-4">
  <div class="container text-center small">
    <?php echo e(config_get('nome_restaurante')); ?> · <?php echo e(config_get('endereco')); ?> · <?php echo e(config_get('telefone')); ?> · <?php echo e(config_get('horario')); ?>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo url('assets/js/app.js'); ?>"></script>
<?php if (!empty($extra_js)) { echo $extra_js; } ?>
</body>
</html>
