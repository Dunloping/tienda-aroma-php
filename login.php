<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

if (usuario_actual()) {
    redirigir('cuenta.php');
}

$titulo = 'Ingresar';
$pagina = 'cuenta';
$scripts = ['auth.js'];
require __DIR__ . '/includes/header.php';
?>

<section class="seccion">
  <div class="contenedor">
    <div class="caja-auth tarjeta tarjeta-cuerpo">
      <h1 class="texto-centro">Ingresar</h1>
      <p class="texto-centro texto-mutado">Accede para finalizar tu compra y ver tus pedidos.</p>

      <form id="form-login" data-accion="login" novalidate>
        <div class="alerta oculto" data-alerta role="alert"></div>
        <input type="hidden" name="volver" value="<?= e($_GET['volver'] ?? '') ?>">

        <div class="campo">
          <label class="etiqueta" for="email">Correo electrónico</label>
          <input class="control" id="email" name="email" type="email" autocomplete="email" required>
          <span class="error-campo" data-error="email"></span>
        </div>

        <div class="campo">
          <label class="etiqueta" for="password">Contraseña</label>
          <input class="control" id="password" name="password" type="password" autocomplete="current-password" required>
          <span class="error-campo" data-error="password"></span>
        </div>

        <button class="btn btn-primario btn-bloque btn-lg" type="submit">Ingresar</button>
      </form>

      <p class="texto-centro mt-4 m-0">
        ¿No tienes cuenta?
        <a href="<?= e(url('registro.php' . (isset($_GET['volver']) ? '?volver=' . rawurlencode($_GET['volver']) : ''))) ?>">Regístrate</a>
      </p>

      <div class="alerta alerta-info texto-pequeno mt-4 m-0">
        <strong>Cuentas de prueba:</strong><br>
        Cliente: cliente@demo.com / Cliente123!<br>
        Admin: admin@aromaycodigo.com / Admin123!
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
