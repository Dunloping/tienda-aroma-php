<?php
/**
 * Cabecera común. Variables opcionales antes de incluirla:
 *   $titulo  — título de la página
 *   $pagina  — clave del menú activo (inicio, catalogo, carrito, cuenta, admin)
 */
$titulo = $titulo ?? APP_NAME;
$pagina = $pagina ?? '';
$usuario = usuario_actual();
$activo = fn (string $clave): string => $pagina === $clave ? ' class="activo"' : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="base-url" content="<?= e(url()) ?>">
  <meta name="tasa-bs" content="<?= e((string) TASA_BS_USD) ?>">
  <title><?= e($titulo) ?> | <?= e(APP_NAME) ?></title>
  <link rel="icon" href="<?= e(url('assets/img/logo.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(url('assets/css/aroma.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/tienda.css')) ?>">
</head>
<body>
  <a class="solo-lector" href="#contenido">Saltar al contenido</a>

  <header class="navbar">
    <div class="contenedor navbar-interior">
      <a class="navbar-marca" href="<?= e(url('index.php')) ?>">
        <img src="<?= e(url('assets/img/logo.svg')) ?>" alt="" width="34" height="34">
        <?= e(APP_NAME) ?>
      </a>

      <form class="buscador ocultar-movil" action="<?= e(url('catalogo.php')) ?>" method="get" role="search">
        <label class="solo-lector" for="busqueda-global">Buscar productos</label>
        <input id="busqueda-global" name="q" type="search" placeholder="Buscar café, molinos…"
               value="<?= e($_GET['q'] ?? '') ?>">
      </form>

      <button class="navbar-toggle" type="button" aria-label="Abrir menú" aria-expanded="false">&#9776;</button>

      <nav aria-label="Principal" class="navbar-nav">
        <ul class="navbar-menu" id="menu-principal">
          <li><a href="<?= e(url('index.php')) ?>"<?= $activo('inicio') ?>>Inicio</a></li>
          <li><a href="<?= e(url('catalogo.php')) ?>"<?= $activo('catalogo') ?>>Catálogo</a></li>
          <?php if ($usuario): ?>
            <?php if ($usuario['rol'] === 'admin'): ?>
              <li><a href="<?= e(url('admin/index.php')) ?>"<?= $activo('admin') ?>>Administración</a></li>
            <?php endif; ?>
            <li><a href="<?= e(url('cuenta.php')) ?>"<?= $activo('cuenta') ?>>Hola, <?= e($usuario['nombre']) ?></a></li>
            <li><a href="<?= e(url('logout.php')) ?>">Salir</a></li>
          <?php else: ?>
            <li><a href="<?= e(url('login.php')) ?>"<?= $activo('cuenta') ?>>Ingresar</a></li>
          <?php endif; ?>
          <li>
            <a href="<?= e(url('carrito.php')) ?>"<?= $activo('carrito') ?> aria-label="Carrito">
              &#128722; Carrito
              <span class="contador-carrito" data-carrito-contador><?= carrito_cantidad_total() ?></span>
            </a>
          </li>
        </ul>
      </nav>
    </div>
  </header>

  <main id="contenido">
