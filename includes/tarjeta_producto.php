<?php
/**
 * Tarjeta de producto reutilizable. Espera $p con:
 * id, nombre, slug, precio, stock, imagen, presentacion, marca, destacado
 * (catalogo.js genera el mismo marcado al pintar resultados por AJAX)
 */
$agotado = (int) $p['stock'] <= 0;
$enlace = url('producto.php?slug=' . rawurlencode($p['slug']));
?>
<article class="tarjeta tarjeta-elevable producto">
  <a class="producto-imagen" href="<?= e($enlace) ?>">
    <?php if ($agotado): ?>
      <span class="insignia insignia-error">Agotado</span>
    <?php elseif (!empty($p['destacado'])): ?>
      <span class="insignia insignia-acento">Favorito</span>
    <?php endif; ?>
    <img src="<?= e(imagen_producto($p['imagen'])) ?>" alt="<?= e($p['nombre']) ?>" loading="lazy">
  </a>
  <div class="producto-cuerpo">
    <span class="producto-marca"><?= e($p['marca']) ?> · <?= e($p['presentacion']) ?></span>
    <h3 class="producto-nombre"><a href="<?= e($enlace) ?>"><?= e($p['nombre']) ?></a></h3>
    <div class="producto-pie">
      <span class="precio"><?= dinero($p['precio']) ?></span>
      <button class="btn btn-primario btn-sm" type="button" data-agregar="<?= (int) $p['id'] ?>"
              <?= $agotado ? 'disabled' : '' ?>>Agregar</button>
    </div>
  </div>
</article>
