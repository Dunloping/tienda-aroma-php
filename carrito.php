<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

$titulo = 'Carrito';
$pagina = 'carrito';
$scripts = ['carrito.js'];
require __DIR__ . '/includes/header.php';
?>

<section class="seccion-sm">
  <div class="contenedor">
    <div class="pasos">
      <span class="paso activo">Carrito</span>
      <span class="paso">Envío y pago</span>
      <span class="paso">Confirmación</span>
    </div>

    <h1>Tu carrito</h1>

    <div id="carrito-vacio" class="tarjeta tarjeta-cuerpo texto-centro oculto">
      <h3>Tu carrito está vacío</h3>
      <p class="texto-mutado">Explora el catálogo y agrega tus cafés favoritos.</p>
      <a class="btn btn-primario" href="<?= e(url('catalogo.php')) ?>">Ir al catálogo</a>
    </div>

    <div id="carrito-contenido" class="compra">
      <div class="tarjeta tarjeta-cuerpo">
        <div id="lineas-carrito"><div class="spinner"></div></div>
        <div class="flex entre mt-3">
          <a class="btn btn-claro btn-sm" href="<?= e(url('catalogo.php')) ?>">&larr; Seguir comprando</a>
          <button class="btn btn-texto" type="button" id="vaciar-carrito">Vaciar carrito</button>
        </div>
      </div>

      <aside class="tarjeta tarjeta-cuerpo resumen">
        <h3>Resumen</h3>
        <div class="resumen-fila"><span>Subtotal</span><span data-resumen="subtotal">—</span></div>
        <div class="resumen-fila"><span>Envío</span><span data-resumen="envio">—</span></div>
        <div class="resumen-fila resumen-total negrita"><span>Total</span><span class="precio" data-resumen="total">—</span></div>
        <p class="ayuda mt-2 m-0" data-resumen="aviso-envio"></p>
        <div class="barra-envio"><span data-resumen="barra" style="width:0"></span></div>
        <a class="btn btn-acento btn-bloque btn-lg mt-4" href="<?= e(url('checkout.php')) ?>">Continuar con la compra</a>
      </aside>
    </div>
  </div>
</section>

<script>
  window.ENVIO_GRATIS_DESDE = <?= json_encode(ENVIO_GRATIS_DESDE) ?>;
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
