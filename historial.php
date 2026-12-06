<?php
// historial.php: lista de transacciones de la ciudad (compras, ingresos, ventas).
// Qué hace: muestra de la más reciente a la más antigua cada movimiento de
// dinero, y al final el total gastado y el total ganado.
// Por qué: el jugador revisa en qué gastó y cuánto ha ganado. Todos los
// números salen de la base de datos (SUM en SQL); JavaScript no calcula nada.

require_once __DIR__ . '/php/conexion.php';
require_once __DIR__ . '/php/funciones.php';
require_once __DIR__ . '/php/nav.php';

// 1) Ciudad activa (si el id no es válido o no existe, redirige a index.php).
$ciudad    = exigir_ciudad($conexion);
$id_ciudad = (int) $ciudad['id_ciudad'];
$mensaje   = mensaje_desde_url();

// 2) Transacciones de la ciudad, de la más reciente a la más antigua.
//    LEFT JOIN: trae la transacción aunque su edificio ya no exista
//    (un INNER JOIN la ocultaría). Si el edificio se vendió, e.nombre llega NULL.
//    DATE_FORMAT deja la fecha lista como "05/12/2026 14:30".
$sql = "SELECT t.tipo, t.monto, t.id_edificio, e.nombre AS edificio,
               DATE_FORMAT(t.fecha, '%d/%m/%Y %H:%i') AS fecha_texto
        FROM transacciones t
        LEFT JOIN edificios e ON e.id_edificio = t.id_edificio
        WHERE t.id_ciudad = ?
        ORDER BY t.fecha DESC, t.id_transaccion DESC";
$consulta = $conexion->prepare($sql);
$consulta->bind_param('i', $id_ciudad);
$consulta->execute();
$transacciones = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
$consulta->close();

// 3) Totales calculados por MySQL con SUM (una sola consulta).
//    Gastado = compras. Ganado = ingresos + ventas.
$sql_totales = "SELECT
                  COALESCE(SUM(CASE WHEN tipo = 'compra' THEN monto END), 0) AS gastado,
                  COALESCE(SUM(CASE WHEN tipo IN ('ingreso', 'venta') THEN monto END), 0) AS ganado
                FROM transacciones
                WHERE id_ciudad = ?";
$consulta = $conexion->prepare($sql_totales);
$consulta->bind_param('i', $id_ciudad);
$consulta->execute();
$totales = $consulta->get_result()->fetch_assoc();
$consulta->close();

$total_gastado = (float) $totales['gastado'];
$total_ganado  = (float) $totales['ganado'];

// Textos fijos para mostrar el tipo (lista propia: nunca se imprime tal cual
// un valor desconocido sin pasar por e()).
$nombres_tipo = [
    'compra'  => 'Compra',
    'ingreso' => 'Ingreso',
    'venta'   => 'Venta',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CITYbuilder - Historial</title>
  <link rel="stylesheet" href="css/estilos.css">
  <link rel="icon" type="image/png" href="img/logo.png">
</head>
<body>

  <header class="encabezado">
    <h1>Historial</h1>
    <p class="ciudad-info">
      <?= e($ciudad['nombre']) ?> · Número de ciudad: <?= $id_ciudad ?> ·
      Dinero: <span class="dinero"><?= e(formato_dinero((float) $ciudad['dinero'])) ?></span>
    </p>
  </header>

  <?php construir_menu($id_ciudad, 'historial'); ?>

  <main>

    <?php if ($mensaje !== null): ?>
      <p class="mensaje mensaje--<?= e($mensaje['tipo']) ?>" role="alert">
        <?= e($mensaje['texto']) ?>
      </p>
    <?php endif; ?>

    <?php if (count($transacciones) === 0): ?>

      <section class="tarjeta">
        <h2>Aún no hay movimientos</h2>
        <p>
          Cuando construyas, cobres o vendas un edificio aparecerá aquí.
          Ve al <a href="mapa.php?id=<?= $id_ciudad ?>">mapa</a> para empezar.
        </p>
      </section>

    <?php else: ?>

      <section>
        <div class="tabla-contenedor">
          <table>
            <caption>Transacciones de <?= e($ciudad['nombre']) ?></caption>
            <thead>
              <tr>
                <th scope="col">Fecha</th>
                <th scope="col">Tipo</th>
                <th scope="col">Edificio</th>
                <th scope="col" class="numero">Monto</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($transacciones as $fila): ?>
                <?php
                  $tipo = $fila['tipo'];
                  $es_compra = ($tipo === 'compra');
                  $monto_texto = formato_dinero((float) $fila['monto']);
                  // Las compras son dinero que sale: se muestran con signo menos.
                  if ($es_compra) {
                      $monto_texto = '-' . $monto_texto;
                  }
                ?>
                <tr>
                  <td><?= e($fila['fecha_texto']) ?></td>
                  <td><?= e($nombres_tipo[$tipo] ?? $tipo) ?></td>
                  <td>
                    <?php if ($fila['id_edificio'] === null): ?>
                      <?= e('Edificio vendido') ?>
                    <?php else: ?>
                      <?= e($fila['edificio']) ?>
                    <?php endif; ?>
                  </td>
                  <td class="numero <?= $es_compra ? 'monto--sale' : 'monto--entra' ?>">
                    <?= e($monto_texto) ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="3">Total gastado</td>
                <td class="numero monto--sale"><?= e(formato_dinero($total_gastado)) ?></td>
              </tr>
              <tr>
                <td colspan="3">Total ganado</td>
                <td class="numero monto--entra"><?= e(formato_dinero($total_ganado)) ?></td>
              </tr>
            </tfoot>
          </table>
        </div>
        <p class="ayuda">
          Total ganado = ingresos cobrados + ventas de edificios.
          El nombre del edificio es el actual; si ya lo vendiste, aparece
          "Edificio vendido".
        </p>
      </section>

    <?php endif; ?>

  </main>

  <footer class="pie">CITYbuilder - Proyecto CBTIS 94</footer>

  <script src="js/partida.js"></script>
</body>
</html>