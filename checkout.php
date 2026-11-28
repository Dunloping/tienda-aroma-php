<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

$usuario = requiere_login();
$resumen = carrito_resumen();

if (!$resumen['lineas']) {
    redirigir('carrito.php');
}

$consulta = db()->prepare(
    'SELECT id, alias, direccion, ciudad, estado, codigo_postal
       FROM direcciones WHERE cliente_id = ? ORDER BY creado_en DESC, id DESC'
);
$consulta->execute([$usuario['id']]);
$direcciones = $consulta->fetchAll();

$titulo = 'Finalizar compra';
$pagina = 'carrito';
$scripts = ['checkout.js'];
require __DIR__ . '/includes/header.php';
?>

<section class="seccion-sm">
  <div class="contenedor">
    <div class="pasos">
      <span class="paso">Carrito</span>
      <span class="paso activo">Envío y pago</span>
      <span class="paso">Confirmación</span>
    </div>

    <h1>Finalizar compra</h1>

    <form id="form-checkout" class="compra" novalidate>
      <div>
        <div class="alerta oculto" data-alerta role="alert"></div>

        <div class="tarjeta tarjeta-cuerpo mb-4">
          <h3>1. Dirección de envío</h3>
          <div class="lista-opciones">
            <?php foreach ($direcciones as $i => $d): ?>
              <label class="opcion-radio">
                <input type="radio" name="direccion_id" value="<?= (int) $d['id'] ?>" <?= $i === 0 ? 'checked' : '' ?>>
                <span>
                  <strong><?= e($d['alias']) ?></strong><br>
                  <span class="texto-mutado texto-pequeno">
                    <?= e($d['direccion']) ?>, <?= e($d['ciudad']) ?>, <?= e($d['estado']) ?> <?= e($d['codigo_postal']) ?>
                  </span>
                </span>
              </label>
            <?php endforeach; ?>
            <label class="opcion-radio">
              <input type="radio" name="direccion_id" value="0" <?= $direcciones ? '' : 'checked' ?>>
              <span><strong>+ Usar una dirección nueva</strong></span>
            </label>
          </div>
          <span class="error-campo" data-error="direccion_id"></span>

          <div id="nueva-direccion" class="mt-3 <?= $direcciones ? 'oculto' : '' ?>">
            <div class="grid grid-2" style="gap:0 var(--esp-3)">
              <div class="campo">
                <label class="etiqueta" for="alias">Nombre de la dirección</label>
                <input class="control" id="alias" name="alias" placeholder="Casa, Oficina…" maxlength="40">
              </div>
              <div class="campo">
                <label class="etiqueta" for="codigo_postal">Código postal</label>
                <input class="control" id="codigo_postal" name="codigo_postal" inputmode="numeric" maxlength="6">
                <span class="error-campo" data-error="codigo_postal"></span>
              </div>
            </div>
            <div class="campo">
              <label class="etiqueta" for="direccion">Dirección</label>
              <input class="control" id="direccion" name="direccion" placeholder="Avenida, calle, edificio, apartamento" maxlength="200">
              <span class="error-campo" data-error="direccion"></span>
            </div>
            <div class="grid grid-2" style="gap:0 var(--esp-3)">
              <div class="campo">
                <label class="etiqueta" for="ciudad">Ciudad</label>
                <input class="control" id="ciudad" name="ciudad" maxlength="80">
                <span class="error-campo" data-error="ciudad"></span>
              </div>
              <div class="campo">
                <label class="etiqueta" for="estado">Estado</label>
                <input class="control" id="estado" name="estado" maxlength="80">
                <span class="error-campo" data-error="estado"></span>
              </div>
            </div>
          </div>
        </div>

        <div class="tarjeta tarjeta-cuerpo mb-4">
          <h3>2. Método de pago</h3>
          <div class="lista-opciones">
            <?php foreach (METODOS_PAGO as $clave => $nombre): ?>
              <label class="opcion-radio">
                <input type="radio" name="metodo_pago" value="<?= e($clave) ?>">
                <span><?= e($nombre) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
          <span class="error-campo" data-error="metodo_pago"></span>
        </div>

        <div class="tarjeta tarjeta-cuerpo">
          <h3>3. Notas para el pedido <span class="ayuda">(opcional)</span></h3>
          <textarea class="control" name="notas" maxlength="255" placeholder="Ej.: entregar después de las 3 p. m."></textarea>
        </div>
      </div>

      <aside class="tarjeta tarjeta-cuerpo resumen">
        <h3>Tu pedido</h3>
        <?php foreach ($resumen['lineas'] as $l): ?>
          <div class="resumen-fila texto-pequeno">
            <span><?= (int) $l['cantidad'] ?> × <?= e($l['nombre']) ?></span>
            <span><?= dinero($l['total']) ?></span>
          </div>
        <?php endforeach; ?>
        <hr style="border:0;border-top:1px solid var(--c-borde)">
        <div class="resumen-fila"><span>Subtotal</span><span><?= dinero($resumen['subtotal']) ?></span></div>
        <div class="resumen-fila"><span>Envío</span><span><?= $resumen['envio'] > 0 ? dinero($resumen['envio']) : 'Gratis' ?></span></div>
        <div class="resumen-fila resumen-total negrita">
          <span>Total</span>
          <span class="texto-derecha"><?= precio_con_ref($resumen['total']) ?></span>
        </div>
        <button class="btn btn-acento btn-bloque btn-lg mt-4" type="submit">Confirmar pedido</button>
        <a class="btn btn-texto btn-bloque mt-2" href="<?= e(url('carrito.php')) ?>">Modificar carrito</a>
      </aside>
    </form>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
