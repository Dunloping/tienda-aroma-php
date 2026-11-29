<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

$repoProductos = new Aroma\Models\ProductoRepositorio(db());
$producto = $repoProductos->buscarPorSlug((string) ($_GET['slug'] ?? ''));

if (!$producto) {
    http_response_code(404);
    $titulo = 'Producto no encontrado';
    require __DIR__ . '/includes/header.php';
    echo '<section class="seccion"><div class="contenedor texto-centro">'
       . '<h1>Producto no encontrado</h1><p class="texto-mutado">Puede que ya no esté disponible.</p>'
       . '<a class="btn btn-primario" href="' . e(url('catalogo.php')) . '">Volver al catálogo</a>'
       . '</div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$relacionados = $repoProductos->relacionados((int) $producto['categoria_id'], (int) $producto['id'], 4);

$stock = (int) $producto['stock'];
$maximo = min($stock, CANTIDAD_MAXIMA);

$titulo = $producto['nombre'];
$pagina = 'catalogo';
require __DIR__ . '/includes/header.php';
?>

<section class="seccion-sm">
  <div class="contenedor">
    <nav class="migas" aria-label="Ruta">
      <a href="<?= e(url('index.php')) ?>">Inicio</a> /
      <a href="<?= e(url('catalogo.php?categoria=' . rawurlencode($producto['categoria_slug']))) ?>"><?= e($producto['categoria']) ?></a> /
      <span><?= e($producto['nombre']) ?></span>
    </nav>

    <div class="detalle">
      <div class="detalle-imagen">
        <img src="<?= e(imagen_producto($producto['imagen'])) ?>" alt="<?= e($producto['nombre']) ?>">
      </div>

      <div>
        <span class="producto-marca"><?= e($producto['marca']) ?> · <?= e($producto['pais']) ?></span>
        <h1 class="mt-1"><?= e($producto['nombre']) ?></h1>
        <div class="mb-3"><?= precio_con_ref($producto['precio']) ?></div>
        <p class="texto-mutado"><?= nl2br(e($producto['descripcion'])) ?></p>

        <dl class="ficha">
          <dt>Categoría</dt><dd><?= e($producto['categoria']) ?></dd>
          <dt>Presentación</dt><dd><?= e($producto['presentacion']) ?></dd>
          <?php if ($producto['tueste']): ?>
            <dt>Tueste</dt><dd><?= e(ucfirst($producto['tueste'])) ?></dd>
          <?php endif; ?>
          <dt>Disponibilidad</dt>
          <dd>
            <?php if ($stock <= 0): ?>
              <span class="insignia insignia-error">Agotado</span>
            <?php elseif ($stock <= 5): ?>
              <span class="insignia insignia-aviso">¡Últimas <?= $stock ?> unidades!</span>
            <?php else: ?>
              <span class="insignia insignia-exito">En stock</span>
            <?php endif; ?>
          </dd>
        </dl>

        <?php if ($stock > 0): ?>
          <div class="flex flex-wrap items-centro gap-3">
            <div class="cantidad">
              <button type="button" data-paso="-1" aria-label="Restar">&minus;</button>
              <input id="cantidad" type="number" value="1" min="1" max="<?= $maximo ?>" aria-label="Cantidad">
              <button type="button" data-paso="1" aria-label="Sumar">+</button>
            </div>
            <button class="btn btn-primario btn-lg crecer" type="button"
                    data-agregar="<?= (int) $producto['id'] ?>" data-cantidad="#cantidad">
              Agregar al carrito
            </button>
          </div>
          <p class="ayuda mt-2">Envío gratis en compras desde <?= dinero(ENVIO_GRATIS_DESDE) ?> (Ref. <?= usd(ENVIO_GRATIS_DESDE) ?>).</p>
        <?php else: ?>
          <button class="btn btn-claro btn-lg" type="button" disabled>Sin existencias</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php if ($relacionados): ?>
<section class="seccion-sm">
  <div class="contenedor">
    <h2 class="mb-4">También te puede gustar</h2>
    <div class="grid grid-4">
      <?php foreach ($relacionados as $p): ?>
        <?php require __DIR__ . '/includes/tarjeta_producto.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
