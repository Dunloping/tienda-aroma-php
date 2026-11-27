<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

// Cierra la sesión pero conserva el carrito del visitante
$carrito = carrito();
$_SESSION = [];
session_regenerate_id(true);
carrito_guardar($carrito);

redirigir('index.php');
