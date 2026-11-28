<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

$categorias = categorias();
$marcas = marcas();
$categoriaActual = (string) ($_GET['categoria'] ?? '');
$busqueda = (string) ($_GET['q'] ?? '');

$nombreCategoria = 'Todo el catálogo';
foreach ($categorias as $c) {
    if ($c['slug'] === $categoriaActual) {
        $nombreCategoria = $c['nombre'];
    }
}

$titulo = 'Catálogo';
$pagina = 'catalogo';
$scripts = ['catalogo.js'];
require __DIR__ . '/includes/header.php';
?>

<section class="seccion-sm">
  <div class="contenedor">
    <nav class="migas" aria-label="Ruta">
      <a href="<?= e(url('index.php')) ?>">Inicio</a> / <span data-titulo-categoria><?= e($nombreCategoria) ?></span>
    </nav>

    <div class="catalogo">
      <aside class="filtros tarjeta tarjeta-cuerpo" id="filtros" aria-label="Filtros">
        <form id="form-filtros">
          <h4>Categoría</h4>
          <label class="check">
            <input type="radio" name="categoria" value="" data-nombre="Todo el catálogo" <?= $categoriaActual === '' ? 'checked' : '' ?>>
            Todas
          </label>
          <?php foreach ($categorias as $c): ?>
            <label class="check">
              <input type="radio" name="categoria" value="<?= e($c['slug']) ?>" data-nombre="<?= e($c['nombre']) ?>"
                     <?= $categoriaActual === $c['slug'] ? 'checked' : '' ?>>
              <?= e($c['nombre']) ?>
              <span class="contador"><?= (int) $c['total'] ?></span>
            </label>
          <?php endforeach; ?>

          <h4>Marca</h4>
          <?php foreach ($marcas as $m): ?>
            <label class="check">
              <input type="checkbox" name="marcas[]" value="<?= (int) $m['id'] ?>">
              <?= e($m['nombre']) ?>
            </label>
          <?php endforeach; ?>

          <h4>Tueste</h4>
          <select class="control" name="tueste">
            <option value="">Cualquiera</option>
            <option value="claro">Claro</option>
            <option value="medio">Medio</option>
            <option value="oscuro">Oscuro</option>
          </select>

          <h4>Precio (BsS)</h4>
          <div class="rango-precio">
            <input class="control" type="number" name="precio_min" min="0" step="10" placeholder="Mín.">
            <input class="control" type="number" name="precio_max" min="0" step="10" placeholder="Máx.">
          </div>
          <span class="error-campo" id="error-rango-precio"></span>

          <input type="hidden" name="q" value="<?= e($busqueda) ?>">
          <button class="btn btn-claro btn-bloque mt-4" type="reset">Limpiar filtros</button>
        </form>
      </aside>

      <div>
        <div class="barra-catalogo">
          <div>
            <h1 class="m-0" style="font-size:1.8rem" data-titulo-categoria><?= e($nombreCategoria) ?></h1>
            <span class="texto-mutado texto-pequeno" id="resumen-resultados">Cargando productos…</span>
          </div>
          <div class="flex gap-2 items-centro">
            <button class="btn btn-claro btn-sm boton-filtros" type="button" id="boton-filtros">Filtros</button>
            <label class="solo-lector" for="orden">Ordenar por</label>
            <select class="control" id="orden" name="orden" form="form-filtros">
              <option value="destacados">Destacados</option>
              <option value="precio_asc">Precio: menor a mayor</option>
              <option value="precio_desc">Precio: mayor a menor</option>
              <option value="nombre">Nombre A–Z</option>
              <option value="nuevos">Más recientes</option>
            </select>
          </div>
        </div>

        <?php if ($busqueda !== ''): ?>
          <div class="alerta alerta-info" id="aviso-busqueda">
            Resultados para «<?= e($busqueda) ?>».
            <button class="btn-texto" type="button" id="quitar-busqueda">Quitar búsqueda</button>
          </div>
        <?php endif; ?>

        <div class="grid grid-3" id="lista-productos" aria-live="polite"></div>
        <nav class="paginacion" id="paginacion" aria-label="Paginación"></nav>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
