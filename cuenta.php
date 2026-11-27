<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

$usuario = requiere_login();
$nuevoPedido = filter_input(INPUT_GET, 'nuevo', FILTER_VALIDATE_INT);

$consulta = db()->prepare(
    'SELECT id, nombre, apellido, email, telefono, creado_en
       FROM clientes WHERE id = ?'
);
$consulta->execute([$usuario['id']]);
$perfil = $consulta->fetch();

$titulo = 'Mi cuenta';
$pagina = 'cuenta';
$scripts = ['cuenta.js'];
require __DIR__ . '/includes/header.php';
?>

<section class="seccion-sm">
  <div class="contenedor">
    <?php if ($nuevoPedido): ?>
      <div class="alerta alerta-exito mb-4">
        <strong>¡Pedido #<?= (int) $nuevoPedido ?> confirmado!</strong>
        Ya lo registramos y empezamos a prepararlo. Puedes ver su estado aquí abajo.
      </div>
    <?php endif; ?>

    <div class="admin-encabezado">
      <div>
        <h1 class="m-0">Hola, <?= e($perfil['nombre']) ?></h1>
        <p class="texto-mutado m-0"><?= e($perfil['email']) ?></p>
      </div>
      <div class="flex gap-2">
        <?php if ($usuario['rol'] === 'admin'): ?>
          <a class="btn btn-acento" href="<?= e(url('admin/index.php')) ?>">Ir al panel admin</a>
        <?php endif; ?>
        <a class="btn btn-claro" href="<?= e(url('catalogo.php')) ?>">Seguir comprando</a>
      </div>
    </div>

    <div class="grid grid-3 mb-4">
      <div class="tarjeta tarjeta-cuerpo">
        <span class="sobretitulo">Tus datos</span>
        <p class="negrita mb-1"><?= e($perfil['nombre'] . ' ' . $perfil['apellido']) ?></p>
        <p class="texto-pequeno texto-mutado m-0">
          Correo: <?= e($perfil['email']) ?><br>
          Teléfono: <?= e($perfil['telefono'] ?: 'No registrado') ?>
        </p>
      </div>
      <div class="tarjeta tarjeta-cuerpo" style="grid-column: span 2;">
        <span class="sobretitulo">Historial</span>
        <h2 class="mb-2" style="font-size:1.35rem">Mis pedidos</h2>
        <div id="lista-pedidos">
          <div class="spinner"></div>
        </div>
      </div>
    </div>
  </div>
</section>

<div class="modal" id="modal-pedido" role="dialog" aria-modal="true" aria-labelledby="modal-pedido-titulo">
  <div class="modal-caja">
    <div class="modal-cabecera">
      <h3 id="modal-pedido-titulo">Detalle del pedido</h3>
      <button class="modal-cerrar" type="button" data-cerrar-modal aria-label="Cerrar">&times;</button>
    </div>
    <div class="modal-cuerpo" id="modal-pedido-cuerpo">
      <div class="spinner"></div>
    </div>
    <div class="modal-pie">
      <button class="btn btn-claro" type="button" data-cerrar-modal>Cerrar</button>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
