<?php
// edificios.php: tabla de los edificios de la ciudad (la R del CRUD) con
// acciones por fila: renombrar (U), cobrar y vender (D).
// Qué hace: lee los edificios de la ciudad activa, calcula en PHP el
// ingreso pendiente de cada uno y dibuja un formulario POST por acción.
// Por qué: el cálculo y todas las reglas viven en el servidor; la página
// solo muestra los datos y el jugador decide qué botón presionar.

require_once __DIR__ . '/php/conexion.php';
require_once __DIR__ . '/php/funciones.php';
require_once __DIR__ . '/php/nav.php';

$ciudad    = exigir_ciudad($conexion);
$id_ciudad = (int) $ciudad['id_ciudad'];
$mensaje   = mensaje_desde_url();

// Consulta preparada: el id_ciudad es un dato externo, así que va como parámetro (?).
// TIMESTAMPDIFF calcula los segundos con el reloj de MySQL, el mismo que usó
// NOW() cuando se guardó ultimo_cobro. Así no hay desajustes de zona horaria.
$sql = 'SELECT e.id_edificio, e.nombre, e.pos_x, e.pos_y,
               t.nombre AS tipo, t.costo, t.ingreso_por_min,
               TIMESTAMPDIFF(SECOND, e.ultimo_cobro, NOW()) AS segundos
        FROM edificios e
        INNER JOIN tipos_edificio t ON t.id_tipo = e.id_tipo
        WHERE e.id_ciudad = ?
        ORDER BY e.id_edificio';

$consulta = $conexion->prepare($sql);
$consulta->bind_param('i', $id_ciudad);
$consulta->execute();
$edificios = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
$consulta->close();

// Agrega a cada fila el ingreso pendiente (calculado en PHP) y suma el total.
$total_pendiente = 0;
foreach ($edificios as $i => $edificio) {
    $pendiente = calcular_pendiente((int) $edificio['segundos'], (float) $edificio['ingreso_por_min']);
    $edificios[$i]['pendiente'] = $pendiente;
    $total_pendiente += $pendiente;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CITYbuilder - Mis edificios</title>
  <link rel="stylesheet" href="css/estilos.css">
  <link rel="icon" type="image/png" href="img/logo.png">
</head>
<body>

  <header class="encabezado">
    <h1>Mis edificios</h1>
    <p class="ciudad-info">
      <?= e($ciudad['nombre']) ?> · Número de ciudad: <?= $id_ciudad ?> ·
      Dinero: <span class="dinero"><?= formato_dinero((float) $ciudad['dinero']) ?></span>
    </p>
  </header>

  <?php construir_menu($id_ciudad, 'edificios'); ?>

  <main>

    <?php if ($mensaje !== null): ?>
      <p class="mensaje mensaje--<?= e($mensaje['tipo']) ?>" role="alert">
        <?= e($mensaje['texto']) ?>
      </p>
    <?php endif; ?>

    <?php if (count($edificios) === 0): ?>

      <section class="tarjeta">
        <h2>Aún no tienes edificios</h2>
        <p>Ve al <a href="mapa.php?id=<?= $id_ciudad ?>">mapa</a> para construir el primero.</p>
      </section>

    <?php else: ?>

      <section>
        <div class="tabla-contenedor">
          <table>
            <caption>Edificios de <?= e($ciudad['nombre']) ?></caption>
            <thead>
              <tr>
                <th scope="col">Nombre</th>
                <th scope="col">Tipo</th>
                <th scope="col">Posición</th>
                <th scope="col" class="numero">Ingreso pendiente</th>
                <th scope="col">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($edificios as $edificio): ?>
                <?php
                  $id_edificio = (int) $edificio['id_edificio'];
                  $pendiente   = $edificio['pendiente'];
                  // Solo para el texto de confirmación; vender.php recalcula el monto real.
                  // PORCENTAJE_VENTA vive en funciones.php: un solo lugar para cambiarlo.
                  $reembolso   = round((float) $edificio['costo'] * PORCENTAJE_VENTA, 2);
                ?>
                <tr>

                  <!-- Renombrar (U): un formulario por fila -->
                  <td>
                    <form class="form-fila" method="post" action="php/renombrar.php"
                          data-validar="nombre-edificio">
                      <input type="hidden" name="id_ciudad" value="<?= $id_ciudad ?>">
                      <input type="hidden" name="id_edificio" value="<?= $id_edificio ?>">
                      <label class="solo-lectores" for="nombre-<?= $id_edificio ?>">
                        Nuevo nombre para <?= e($edificio['nombre']) ?>
                      </label>
                      <input type="text" id="nombre-<?= $id_edificio ?>" name="nombre"
                             value="<?= e($edificio['nombre']) ?>"
                             required maxlength="40">
                      <button type="submit" class="boton boton--chico boton--secundario">Renombrar</button>
                    </form>
                  </td>

                  <td><?= e($edificio['tipo']) ?></td>
                  <td>(<?= (int) $edificio['pos_x'] ?>, <?= (int) $edificio['pos_y'] ?>)</td>
                  <td class="numero"><?= formato_dinero($pendiente) ?></td>

                  <td>
                    <div class="acciones">

                      <!-- Cobrar -->
                      <form method="post" action="php/cobrar.php"
                            data-mensaje="¿Cobrar <?= e(formato_dinero($pendiente)) ?> de «<?= e($edificio['nombre']) ?>»?">
                        <input type="hidden" name="id_ciudad" value="<?= $id_ciudad ?>">
                        <input type="hidden" name="id_edificio" value="<?= $id_edificio ?>">
                        <button type="submit" class="boton boton--chico"
                                <?= $pendiente > 0 ? '' : 'disabled' ?>>Cobrar</button>
                      </form>

                      <!-- Vender (D): devuelve el 50 % -->
                      <form method="post" action="php/vender.php"
                            data-mensaje="¿Vender «<?= e($edificio['nombre']) ?>» por <?= e(formato_dinero($reembolso)) ?>? No se puede deshacer.">
                        <input type="hidden" name="id_ciudad" value="<?= $id_ciudad ?>">
                        <input type="hidden" name="id_edificio" value="<?= $id_edificio ?>">
                        <button type="submit" class="boton boton--chico boton--peligro">Vender</button>
                      </form>
                      


                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="3">Total pendiente</td>
                <td class="numero"><?= formato_dinero($total_pendiente) ?></td>
                <td>
                    <form method="post" action="php/cobrar_todo.php"
                          data-mensaje="¿Cobrar <?= e(formato_dinero($total_pendiente)) ?> de todos tus negocios?">
                      <input type="hidden" name="id_ciudad" value="<?= $id_ciudad ?>">
                      <input type="hidden" name="origen" value="edificios">
                      <button type="submit" class="boton boton--chico"
                              <?= $total_pendiente > 0 ? '' : 'disabled' ?>>Cobrar todo</button>
                    </form>
                  </td>
              </tr>
            </tfoot>
          </table>
        </div>
        <p class="ayuda">
          El ingreso pendiente se calcula al cargar la página: recárgala para
          actualizarlo. Cada negocio acumula hasta <?= TOPE_MINUTOS ?> minutos.
        </p>
      </section>

    <?php endif; ?>

  </main>

  <footer class="pie">CITYbuilder - Proyecto CBTIS 94</footer>

  <script src="js/confirmar.js"></script>
  <script src="js/partida.js"></script>
  <script src="js/formularios.js"></script>
</body>
</html>