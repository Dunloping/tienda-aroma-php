<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

$destacados = db()->query(
    'SELECT p.id, p.nombre, p.slug, p.precio, p.stock, p.imagen, p.presentacion, p.destacado,
            m.nombre AS marca
       FROM productos p
       JOIN marcas m ON m.id = p.marca_id
      WHERE p.activo = 1 AND p.destacado = 1
      ORDER BY p.id
      LIMIT 8'
)->fetchAll();

$iconos = [
    'cafe-en-grano' => '&#127793;',
    'cafe-molido'   => '&#9749;',
    'capsulas'      => '&#128138;',
    'metodos'       => '&#129746;',
    'molinos'       => '&#9881;&#65039;',
    'accesorios'    => '&#127861;',
];

$resumen = db()->query(
    'SELECT (SELECT COUNT(*) FROM productos WHERE activo = 1) AS productos,
            (SELECT COUNT(*) FROM marcas) AS marcas,
            (SELECT COUNT(*) FROM pedidos WHERE estado <> \'cancelado\') AS pedidos'
)->fetch();

$titulo = 'Inicio';
$pagina = 'inicio';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="contenedor hero-interior">
    <div>
      <span class="sobretitulo">Tostado esta semana</span>
      <h1>Café de especialidad venezolano, directo a tu taza</h1>
      <p>Granos de altura de los Andes y la Cordillera de la Costa, molinos y métodos de preparación
         para que cada mañana sepa a recién tostado.</p>
      <div class="flex flex-wrap gap-2 mt-4">
        <a class="btn btn-acento btn-lg" href="<?= e(url('catalogo.php')) ?>">Ver catálogo</a>
        <a class="btn btn-contorno btn-lg hero-secundario" href="<?= e(url('catalogo.php?categoria=metodos')) ?>">Métodos de preparación</a>
      </div>
      <div class="hero-datos">
        <div><strong><?= (int) $resumen['productos'] ?></strong><span>productos</span></div>
        <div><strong><?= (int) $resumen['marcas'] ?></strong><span>tostadores</span></div>
        <div><strong><?= dinero(ENVIO_GRATIS_DESDE) ?></strong><span>envío gratis (Ref. <?= usd(ENVIO_GRATIS_DESDE) ?>)</span></div>
      </div>
    </div>
    <img class="hero-arte" src="<?= e(url('assets/img/productos/bolsa-medio.jpg')) ?>" alt="Bolsa de café Aroma & Código">
  </div>
</section>

<section class="seccion">
  <div class="contenedor">
    <div class="titulo-seccion">
      <span class="sobretitulo">Explora</span>
      <h2>Compra por categoría</h2>
      <p>Desde el grano entero hasta la taza: todo lo que necesitas para preparar un buen café.</p>
    </div>
    <div class="grid grid-3">
      <?php foreach (categorias() as $c): ?>
        <a class="tarjeta tarjeta-elevable categoria-tarjeta" href="<?= e(url('catalogo.php?categoria=' . rawurlencode($c['slug']))) ?>">
          <span class="categoria-icono" aria-hidden="true"><?= $iconos[$c['slug']] ?? '&#9749;' ?></span>
          <h3 class="mb-1"><?= e($c['nombre']) ?></h3>
          <p class="texto-mutado texto-pequeno mb-2"><?= e($c['descripcion']) ?></p>
          <span class="insignia"><?= (int) $c['total'] ?> productos</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="seccion fondo-blanco">
  <div class="contenedor">
    <div class="titulo-seccion">
      <span class="sobretitulo">Los favoritos</span>
      <h2>Productos destacados</h2>
      <p>Lo que más piden nuestros clientes. Agrégalos al carrito sin salir de la página.</p>
    </div>
    <div class="grid grid-4">
      <?php foreach ($destacados as $p): ?>
        <?php require __DIR__ . '/includes/tarjeta_producto.php'; ?>
      <?php endforeach; ?>
    </div>
    <div class="texto-centro mt-5">
      <a class="btn btn-contorno" href="<?= e(url('catalogo.php')) ?>">Ver todos los productos</a>
    </div>
  </div>
</section>

<section class="seccion">
  <div class="contenedor grid grid-3">
    <div class="tarjeta tarjeta-cuerpo">
      <h3>&#128666; Envíos nacionales</h3>
      <p class="texto-mutado m-0">Despachamos en 24–48 h a todo el país. Gratis desde <?= dinero(ENVIO_GRATIS_DESDE) ?>.</p>
    </div>
    <div class="tarjeta tarjeta-cuerpo">
      <h3>&#128293; Tostado fresco</h3>
      <p class="texto-mutado m-0">Tostamos cada semana en lotes pequeños para que el café llegue en su mejor punto.</p>
    </div>
    <div class="tarjeta tarjeta-cuerpo">
      <h3>&#128179; Pago fácil</h3>
      <p class="texto-mutado m-0">Pago móvil, transferencia, tarjeta o efectivo contra entrega.</p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
