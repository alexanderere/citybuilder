<?php
// catalogo.php: lista los tipos de edificio que se pueden construir.
// Qué hace: lee la tabla tipos_edificio y muestra imagen, costo, ingreso
// por minuto y en cuántos minutos se recupera la inversión.
// Por qué: el jugador compara opciones antes de gastar. El cálculo de
// recuperación solo es informativo; el dinero real lo manejan otros archivos.

require_once __DIR__ . '/php/conexion.php';
require_once __DIR__ . '/php/funciones.php';
require_once __DIR__ . '/php/nav.php';

// 1) Ciudad activa (si el id no es válido, exigir_ciudad redirige a index.php).
$ciudad    = exigir_ciudad($conexion);
$id_ciudad = (int) $ciudad['id_ciudad'];

// 2) Mensaje opcional de ?msg=.
$mensaje = mensaje_desde_url();

// 3) Catálogo. ORDER BY categoria muestra primero 'negocio' (es el primer
//    valor del ENUM) y luego 'relleno'; dentro de cada grupo, del más barato al más caro.
$resultado = $conexion->query(
    'SELECT id_tipo, nombre, categoria, costo, ingreso_por_min, imagen
     FROM tipos_edificio
     ORDER BY categoria, costo'
);
$tipos = $resultado->fetch_all(MYSQLI_ASSOC);
$resultado->free();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CITYbuilder - Catálogo</title>
  <link rel="stylesheet" href="css/estilos.css">
  <link rel="icon" type="image/png" href="img/logo.png">
</head>
<body>

  <header class="encabezado">
    <h1>Catálogo</h1>
    <p class="ciudad-info">
      <?= e($ciudad['nombre']) ?> · Número de ciudad: <?= $id_ciudad ?> ·
      Dinero: <span class="dinero"><?= formato_dinero((float) $ciudad['dinero']) ?></span>
    </p>
  </header>

  <?php construir_menu($id_ciudad, 'catalogo'); ?>

  <main>

    <?php if ($mensaje !== null): ?>
      <p class="mensaje mensaje--<?= e($mensaje['tipo']) ?>" role="alert">
        <?= e($mensaje['texto']) ?>
      </p>
    <?php endif; ?>

    <section>
      <div class="tabla-contenedor">
        <table>
          <caption>Tipos de edificio disponibles</caption>
          <thead>
            <tr>
              <th scope="col">Imagen</th>
              <th scope="col">Edificio</th>
              <th scope="col">Categoría</th>
              <th scope="col" class="numero">Costo</th>
              <th scope="col" class="numero">Ingreso por minuto</th>
              <th scope="col">Recuperas la inversión en</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tipos as $tipo): ?>
              <?php
                $costo   = (float) $tipo['costo'];
                $ingreso = (float) $tipo['ingreso_por_min'];
                $minutos = minutos_recuperacion($costo, $ingreso); // null si no genera dinero
              ?>
              <tr>
                <td>
                  <!-- El color de fondo por categoría es el "plan B" si la imagen falta. -->
                  <span class="miniatura miniatura--<?= e($tipo['categoria']) ?>">
                    <?php if (!empty($tipo['imagen'])): ?>
                      <!-- basename() evita rutas raras como ../ en el nombre del archivo. -->
                      <img src="img/<?= e(basename($tipo['imagen'])) ?>"
                           alt="<?= e($tipo['nombre']) ?>"
                           width="64" height="64" loading="lazy">
                    <?php endif; ?>
                  </span>
                </td>
                <th scope="row"><?= e($tipo['nombre']) ?></th>
                <td><?= e(ucfirst($tipo['categoria'])) ?></td>
                <td class="numero"><?= formato_dinero($costo) ?></td>
                <td class="numero"><?= formato_dinero($ingreso) ?></td>
                <td>
                  <?php if ($minutos === null): ?>
                    Nunca (solo ocupa espacio)
                  <?php else: ?>
                    ~<?= $minutos ?> min
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="ayuda">
        Los negocios acumulan ingresos hasta por <?= TOPE_MINUTOS ?> minutos.
        Después se detienen hasta que los cobres.
      </p>
    </section>

  </main>

  <footer class="pie">CITYbuilder - Proyecto CBTIS 94</footer>
  <script src="js/partida.js"></script>
</body>
</html>