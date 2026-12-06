<?php
// index.php: portada del juego.
// Qué hace: muestra el logo, una explicación breve y tres opciones:
// Nueva ciudad, Continuar partida (la activa JS si hay un id guardado en
// localStorage) y "Tengo un número de ciudad".
// Por qué: PHP no puede leer localStorage; solo JS puede. Por eso la
// sección Continuar empieza oculta (atributo hidden).

require_once __DIR__ . '/php/funciones.php'; // aquí viven obtener_mensaje() y e()
require_once __DIR__ . '/php/nav.php';

// 1) Mensaje opcional que viene en la URL (?msg=codigo).
//    is_string evita errores si alguien escribe ?msg[]=algo.
$mensaje = null;
$codigo  = isset($_GET['msg']) && is_string($_GET['msg']) ? $_GET['msg'] : '';
if ($codigo !== '') {
    // Devuelve ['tipo' => ..., 'texto' => ...] o null si el código no existe.
    $mensaje = obtener_mensaje($codigo);
}

// 2) Si la ciudad guardada ya no existe, JS debe borrar el localStorage.
//    PHP solo deja una "bandera" en el HTML; JS la lee.
$limpiar = ($codigo === 'ciudad_no_existe') ? 'si' : 'no';

// 3) Id de la URL (si llega). filter_var devuelve false si no es un entero >= 1.
$id_ciudad = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
if ($id_ciudad === false) {
    $id_ciudad = null;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CITYbuilder - Inicio</title>
  <link rel="stylesheet" href="css/estilos.css">
  <link rel="icon" type="image/png" href="img/logo.png">
</head>
<body>

  <header class="encabezado">
    <img class="logo" src="img/logo.png" alt="Logotipo de CITYbuilder" width="160" height="160">
    <h1>CITYbuilder</h1>
    <p>Construye tu ciudad, administra tus recursos.</p>
  </header>

  <?php construir_menu($id_ciudad, 'inicio'); ?>

  <main data-limpiar-ciudad="<?= $limpiar ?>">

    <?php if ($mensaje !== null): ?>
      <p class="mensaje mensaje--<?= e($mensaje['tipo']) ?>" role="alert">
        <?= e($mensaje['texto']) ?>
      </p>
    <?php endif; ?>

    <section class="tarjeta">
      <h2>¿De qué trata?</h2>
      <p>
        Empiezas con $5,000. Construyes negocios, cobras lo que generan y
        decides: ¿muchos negocios baratos o ahorrar para uno grande?
        Así practicas cómo planear tus recursos.
      </p>
    </section>

    <div class="opciones">

      <!-- Opción 1: Nueva ciudad -->
      <section class="tarjeta">
        <h2>Nueva ciudad</h2>
        <form method="post" action="php/crear_ciudad.php" data-validar="nombre-ciudad">
          <div class="campo">
            <label for="nombre">Nombre de la ciudad</label>
            <input type="text" id="nombre" name="nombre"
                   required maxlength="40"
                   placeholder="Ej. Morelia Nueva">
          </div>
          <button type="submit" class="boton">Crear ciudad con $5,000</button>
        </form>
      </section>

      <!-- Opción 2: Continuar partida (JS la muestra si hay id guardado) -->
      <section class="tarjeta" id="bloque-continuar" hidden>
        <h2>Continuar partida</h2>
        <p>Encontramos una ciudad guardada en este navegador.</p>
        <form method="post" action="php/cargar_ciudad.php">
          <!-- JS rellena este campo con el valor de localStorage. -->
          <input type="hidden" id="id-guardado" name="id_ciudad" value="">
          <button type="submit" class="boton boton--secundario">Continuar mi ciudad</button>
        </form>
      </section>

      <!-- Opción 3: id escrito a mano (si se borró el navegador o se cambió de equipo) -->
      <section class="tarjeta">
        <h2>Tengo un número de ciudad</h2>
        <p class="ayuda">Lo ves en la pantalla del mapa. Anótalo para no perder tu partida.</p>
        <form method="post" action="php/cargar_ciudad.php" data-validar="numero-ciudad">
          <div class="campo">
            <label for="numero-ciudad">Número de ciudad</label>
            <input type="number" id="numero-ciudad" name="id_ciudad"
                   required min="1" step="1" inputmode="numeric">
          </div>
          <button type="submit" class="boton boton--secundario">Abrir ciudad</button>
        </form>
      </section>

    </div>
  </main>

  <footer class="pie">
    CITYbuilder - Proyecto CBTIS 94
  </footer>

  <script src="js/partida.js"></script>
  <script src="js/formularios.js"></script>
</body>
</html>