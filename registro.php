<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

if (usuario_actual()) {
    redirigir('cuenta.php');
}

$titulo = 'Crear cuenta';
$pagina = 'cuenta';
$scripts = ['auth.js'];
require __DIR__ . '/includes/header.php';
?>

<section class="seccion">
  <div class="contenedor">
    <div class="caja-auth tarjeta tarjeta-cuerpo">
      <h1 class="texto-centro">Crear cuenta</h1>
      <p class="texto-centro texto-mutado">Regístrate para comprar y seguir tus pedidos.</p>

      <form id="form-registro" data-accion="registro" novalidate>
        <div class="alerta oculto" data-alerta role="alert"></div>
        <input type="hidden" name="volver" value="<?= e($_GET['volver'] ?? '') ?>">

        <div class="grid grid-2" style="gap:0 var(--esp-3)">
          <div class="campo">
            <label class="etiqueta" for="nombre">Nombre</label>
            <input class="control" id="nombre" name="nombre" autocomplete="given-name" required minlength="2" maxlength="60">
            <span class="error-campo" data-error="nombre"></span>
          </div>
          <div class="campo">
            <label class="etiqueta" for="apellido">Apellido</label>
            <input class="control" id="apellido" name="apellido" autocomplete="family-name" required minlength="2" maxlength="60">
            <span class="error-campo" data-error="apellido"></span>
          </div>
        </div>

        <div class="campo">
          <label class="etiqueta" for="email">Correo electrónico</label>
          <input class="control" id="email" name="email" type="email" autocomplete="email" required maxlength="120">
          <span class="error-campo" data-error="email"></span>
        </div>

        <div class="campo">
          <label class="etiqueta" for="telefono">Teléfono <span class="ayuda">(opcional)</span></label>
          <input class="control" id="telefono" name="telefono" type="tel" autocomplete="tel" placeholder="0414-1234567" maxlength="20">
          <span class="error-campo" data-error="telefono"></span>
        </div>

        <div class="campo">
          <label class="etiqueta" for="password">Contraseña</label>
          <input class="control" id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
          <span class="ayuda">Mínimo 8 caracteres, con letras y números.</span>
          <span class="error-campo" data-error="password"></span>
        </div>

        <div class="campo">
          <label class="etiqueta" for="password2">Repite la contraseña</label>
          <input class="control" id="password2" name="password2" type="password" autocomplete="new-password" required>
          <span class="error-campo" data-error="password2"></span>
        </div>

        <button class="btn btn-primario btn-bloque btn-lg" type="submit">Crear cuenta</button>
      </form>

      <p class="texto-centro mt-4 m-0">¿Ya tienes cuenta? <a href="<?= e(url('login.php')) ?>">Ingresa aquí</a></p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
