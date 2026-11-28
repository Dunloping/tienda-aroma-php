<?php
/**
 * Pie común. Variable opcional:
 *   $scripts — lista de archivos JS de assets/js/ propios de la página
 */
$scripts = $scripts ?? [];
?>
  </main>

  <footer class="pie">
    <div class="contenedor grid grid-4">
      <div>
        <p class="pie-marca"><?= e(APP_NAME) ?></p>
        <p class="texto-pequeno"><?= e(APP_ESLOGAN) ?>. Tostamos cada semana en pequeños lotes y enviamos a toda Venezuela.</p>
      </div>
      <div>
        <h4>Tienda</h4>
        <ul>
          <li><a href="<?= e(url('catalogo.php')) ?>">Todo el catálogo</a></li>
          <li><a href="<?= e(url('catalogo.php?categoria=cafe-en-grano')) ?>">Café en grano</a></li>
          <li><a href="<?= e(url('catalogo.php?categoria=metodos')) ?>">Métodos de preparación</a></li>
        </ul>
      </div>
      <div>
        <h4>Tu cuenta</h4>
        <ul>
          <li><a href="<?= e(url('cuenta.php')) ?>">Mis pedidos</a></li>
          <li><a href="<?= e(url('carrito.php')) ?>">Carrito</a></li>
          <li><a href="<?= e(url('registro.php')) ?>">Crear cuenta</a></li>
        </ul>
      </div>
      <div>
        <h4>Envíos y tasa BCV</h4>
        <p class="texto-pequeno mb-1">Envío gratis desde <?= dinero(ENVIO_GRATIS_DESDE) ?> (Ref. <?= usd(ENVIO_GRATIS_DESDE) ?>). En compras menores, <?= dinero(ENVIO_COSTO) ?>.</p>
        <p class="texto-pequeno m-0">
          Tasa <a href="https://www.bcv.org.ve/" target="_blank" rel="noopener">BCV</a>:
          1 USD = <?= bs(1) ?>
        </p>
      </div>
    </div>
    <div class="contenedor pie-legal">
      &copy; <?= date('Y') ?> <?= e(APP_NAME) ?> · Proyecto académico — Programación IV
    </div>
  </footer>

  <div class="toasts" id="toasts" aria-live="polite"></div>

  <script src="<?= e(url('assets/js/vendor/jquery-3.7.1.min.js')) ?>"></script>
  <script src="<?= e(url('assets/js/app.js')) ?>"></script>
  <?php foreach ($scripts as $script): ?>
    <script src="<?= e(url('assets/js/' . $script)) ?>"></script>
  <?php endforeach; ?>
</body>
</html>
