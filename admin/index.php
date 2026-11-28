<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';

requiere_admin();

$categorias = categorias();
$marcas = marcas();
$imagenes = [
    'bolsa-medio.jpg'  => 'Bolsa tueste medio',
    'bolsa-claro.jpg'  => 'Bolsa tueste claro',
    'bolsa-oscuro.jpg' => 'Bolsa tueste oscuro',
    'capsulas.jpg'     => 'Cápsulas',
    'gotero.jpg'       => 'Gotero V60',
    'prensa.jpg'       => 'Prensa francesa',
    'moka.jpg'         => 'Cafetera moka',
    'molino.jpg'       => 'Molino manual',
    'taza.jpg'         => 'Taza cerámica',
    'balanza.jpg'      => 'Balanza',
    'filtros.jpg'      => 'Filtros de papel',
];

$titulo = 'Administración';
$pagina = 'admin';
$scripts = ['admin.js'];
require __DIR__ . '/../includes/header.php';
?>

<section class="seccion-sm">
  <div class="contenedor">
    <div class="admin-encabezado">
      <div>
        <span class="sobretitulo">Panel de control</span>
        <h1 class="m-0">Administración de la tienda</h1>
      </div>
      <button class="btn btn-primario" type="button" id="btn-nuevo-producto">+ Nuevo producto</button>
    </div>

    <div class="grid grid-4 metricas mb-4">
      <div class="tarjeta tarjeta-cuerpo"><span class="texto-pequeno texto-mutado">Productos activos</span><strong data-metrica="productos">—</strong></div>
      <div class="tarjeta tarjeta-cuerpo"><span class="texto-pequeno texto-mutado">Stock bajo (&le; 5)</span><strong data-metrica="bajo_stock">—</strong></div>
      <div class="tarjeta tarjeta-cuerpo"><span class="texto-pequeno texto-mutado">Pedidos</span><strong data-metrica="pedidos">—</strong></div>
      <div class="tarjeta tarjeta-cuerpo"><span class="texto-pequeno texto-mutado">Ingresos</span><strong data-metrica="ingresos">—</strong></div>
    </div>

    <div class="pestanas" role="tablist">
      <button class="pestana activo" type="button" data-pestana="productos">Productos</button>
      <button class="pestana" type="button" data-pestana="pedidos">Pedidos</button>
    </div>

    <div id="tab-productos" class="tarjeta tarjeta-cuerpo">
      <div id="tabla-productos"><div class="spinner"></div></div>
    </div>

    <div id="tab-pedidos" class="tarjeta tarjeta-cuerpo oculto">
      <div id="tabla-pedidos"><div class="spinner"></div></div>
    </div>
  </div>
</section>

<div class="modal" id="modal-producto" role="dialog" aria-modal="true" aria-labelledby="modal-prod-titulo">
  <div class="modal-caja">
    <div class="modal-cabecera">
      <h3 id="modal-prod-titulo">Producto</h3>
      <button class="modal-cerrar" type="button" data-cerrar-modal aria-label="Cerrar">&times;</button>
    </div>
    <form id="form-producto" novalidate>
      <div class="modal-cuerpo">
        <div class="alerta oculto" data-alerta role="alert"></div>
        <input type="hidden" name="id" value="0">

        <div class="campo">
          <label class="etiqueta" for="prod-nombre">Nombre</label>
          <input class="control" id="prod-nombre" name="nombre" required maxlength="120">
          <span class="error-campo" data-error="nombre"></span>
        </div>

        <div class="grid grid-2" style="gap:0 var(--esp-3)">
          <div class="campo">
            <label class="etiqueta" for="prod-cat">Categoría</label>
            <select class="control" id="prod-cat" name="categoria_id" required>
              <?php foreach ($categorias as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= e($c['nombre']) ?></option>
              <?php endforeach; ?>
            </select>
            <span class="error-campo" data-error="categoria_id"></span>
          </div>
          <div class="campo">
            <label class="etiqueta" for="prod-marca">Marca</label>
            <select class="control" id="prod-marca" name="marca_id" required>
              <?php foreach ($marcas as $m): ?>
                <option value="<?= (int) $m['id'] ?>"><?= e($m['nombre']) ?></option>
              <?php endforeach; ?>
            </select>
            <span class="error-campo" data-error="marca_id"></span>
          </div>
        </div>

        <div class="grid grid-3" style="gap:0 var(--esp-3)">
          <div class="campo">
            <label class="etiqueta" for="prod-precio">Precio ref. (USD)</label>
            <input class="control" id="prod-precio" name="precio" type="number" step="0.01" min="0.01" max="10000" required>
            <span class="error-campo" data-error="precio"></span>
          </div>
          <div class="campo">
            <label class="etiqueta" for="prod-stock">Stock</label>
            <input class="control" id="prod-stock" name="stock" type="number" min="0" max="100000" required>
            <span class="error-campo" data-error="stock"></span>
          </div>
          <div class="campo">
            <label class="etiqueta" for="prod-pres">Presentación</label>
            <input class="control" id="prod-pres" name="presentacion" placeholder="250 g, 1 und…" required minlength="2" maxlength="60">
            <span class="error-campo" data-error="presentacion"></span>
          </div>
        </div>

        <div class="grid grid-2" style="gap:0 var(--esp-3)">
          <div class="campo">
            <label class="etiqueta" for="prod-tueste">Tueste</label>
            <select class="control" id="prod-tueste" name="tueste">
              <option value="">No aplica</option>
              <option value="claro">Claro</option>
              <option value="medio">Medio</option>
              <option value="oscuro">Oscuro</option>
            </select>
          </div>
          <div class="campo">
            <label class="etiqueta" for="prod-img">Imagen</label>
            <select class="control" id="prod-img" name="imagen">
              <?php foreach ($imagenes as $archivo => $etiqueta): ?>
                <option value="<?= e($archivo) ?>"><?= e($etiqueta) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="campo">
          <label class="etiqueta" for="prod-desc">Descripción</label>
          <textarea class="control" id="prod-desc" name="descripcion" required minlength="10" maxlength="2000"></textarea>
          <span class="error-campo" data-error="descripcion"></span>
        </div>

        <div class="flex gap-4">
          <label class="check"><input type="checkbox" name="destacado" value="1"> Destacado en inicio</label>
          <label class="check"><input type="checkbox" name="activo" value="1" checked> Activo en catálogo</label>
        </div>
      </div>
      <div class="modal-pie">
        <button class="btn btn-claro" type="button" data-cerrar-modal>Cancelar</button>
        <button class="btn btn-primario" type="submit">Guardar</button>
      </div>
    </form>
  </div>
</div>

<script>
  window.ESTADOS_PEDIDO = <?= json_encode(ESTADOS_PEDIDO, JSON_UNESCAPED_UNICODE) ?>;
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
