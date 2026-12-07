<?php
// mapa.php: pantalla principal del juego.
// Qué hace: muestra el nombre y el dinero de la ciudad, la cuadrícula 10x10
// con los edificios ya construidos y el panel para construir uno nuevo.
// Por qué: toda la información sale de la base de datos y se dibuja desde
// PHP; JavaScript (mapa.js) solo ayuda a elegir la casilla y a validar.

require_once __DIR__ . '/php/conexion.php';
require_once __DIR__ . '/php/funciones.php';
require_once __DIR__ . '/php/nav.php';

// 1) Ciudad activa (si el id no es válido o no existe, redirige a index.php).
$ciudad    = exigir_ciudad($conexion);
$id_ciudad = (int) $ciudad['id_ciudad'];
$mensaje   = mensaje_desde_url();

// 2) Edificios de la ciudad con los datos de su tipo (consulta preparada).
//    Ahora también trae id_edificio, el ingreso por minuto y los segundos
//    desde el último cobro (calculados por MySQL, igual que en edificios.php).
$sql = 'SELECT e.id_edificio, e.nombre, e.pos_x, e.pos_y,
               t.nombre AS tipo, t.categoria, t.imagen, t.ingreso_por_min,
               TIMESTAMPDIFF(SECOND, e.ultimo_cobro, NOW()) AS segundos
        FROM edificios e
        INNER JOIN tipos_edificio t ON t.id_tipo = e.id_tipo
        WHERE e.id_ciudad = ?';
$consulta = $conexion->prepare($sql);
$consulta->bind_param('i', $id_ciudad);
$consulta->execute();
$edificios = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
$consulta->close();

// 3) Arreglo con clave "x,y". A cada edificio se le agrega el ingreso
//    pendiente calculado AQUÍ, en PHP, con la misma función que usa cobrar.php.
$ocupadas = [];
foreach ($edificios as $edificio) {
    $edificio['pendiente'] = calcular_pendiente(
        (int) $edificio['segundos'],
        (float) $edificio['ingreso_por_min']
    );
    $ocupadas[$edificio['pos_x'] . ',' . $edificio['pos_y']] = $edificio;
}

// 4) Catálogo para el <select> del panel (no lleva datos del usuario: query()).
$resultado = $conexion->query(
    'SELECT id_tipo, nombre, costo FROM tipos_edificio ORDER BY categoria, costo'
);
$tipos = $resultado->fetch_all(MYSQLI_ASSOC);
$resultado->free();
// 5) Meta: el tiempo de partida lo calcula MySQL (mismo reloj que creada_en).
//    Si la meta ya se alcanzó, se mide hasta ese momento (tiempo congelado).
$consulta = $conexion->prepare(
    'SELECT meta_alcanzada_en IS NOT NULL AS lograda,
            TIMESTAMPDIFF(SECOND, creada_en, COALESCE(meta_alcanzada_en, NOW())) AS segundos
     FROM ciudades WHERE id_ciudad = ?'
);
$consulta->bind_param('i', $id_ciudad);
$consulta->execute();
$fila_meta = $consulta->get_result()->fetch_assoc();
$consulta->close();

$meta_lograda     = ((int) ($fila_meta['lograda'] ?? 0) === 1);
$segundos_partida = max(0, (int) ($fila_meta['segundos'] ?? 0));
$tiempo_texto     = formatear_duracion($segundos_partida);

// Porcentaje: se recorta (no se redondea) a 1 decimal para que $249,999 no muestre 100 %.
$porcentaje       = porcentaje_meta((float) $ciudad['dinero']);
$porcentaje_valor = number_format(floor($porcentaje * 10) / 10, 1, '.', '');
$meta_texto       = '$' . number_format(META_DINERO);

$ocupadas = [];
$total_pendiente = 0.0; // suma de lo que se puede cobrar en toda la ciudad
foreach ($edificios as $edificio) {
    $edificio['pendiente'] = calcular_pendiente(
        (int) $edificio['segundos'],
        (float) $edificio['ingreso_por_min']
    );
    $total_pendiente += $edificio['pendiente'];
    $ocupadas[$edificio['pos_x'] . ',' . $edificio['pos_y']] = $edificio;
}

?>


<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CITYbuilder - Mapa</title>
  <link rel="stylesheet" href="css/estilos.css?v=2">
  <link rel="icon" type="image/png" href="img/logo.png">
</head>
<body>

  <header class="encabezado">
    <h1><?= e($ciudad['nombre']) ?></h1>
    <p class="ciudad-info">
      Número de ciudad: <?= $id_ciudad ?> ·
      Dinero: <span class="dinero"><?= formato_dinero((float) $ciudad['dinero']) ?></span>
    </p>
    <div class="meta-progreso">
  <p class="meta-texto">
    <?= e(formato_dinero((float) $ciudad['dinero'])) ?> de <?= e($meta_texto) ?>
    (<?= e($porcentaje_valor) ?> %)
  </p>
  <progress class="meta-barra" max="100" value="<?= e($porcentaje_valor) ?>"
            aria-label="Progreso hacia la meta de <?= e($meta_texto) ?>">
    <?= e($porcentaje_valor) ?> %
  </progress>
  <p class="meta-tiempo">
    <?= $meta_lograda ? 'Meta lograda en' : 'Tiempo de partida' ?>:
    <span id="reloj-partida"
          data-segundos="<?= $segundos_partida ?>"
          data-congelado="<?= $meta_lograda ? 'si' : 'no' ?>"><?= e($tiempo_texto) ?></span>
  </p>
</div>
  </header>

  <?php construir_menu($id_ciudad, 'mapa'); ?>

  <!-- data-dinero: solo para que JS avise si falta saldo; PHP decide de verdad. -->
  <main class="pagina-mapa" data-dinero="<?= e($ciudad['dinero']) ?>">

    <?php if ($mensaje !== null): ?>
      <p class="mensaje mensaje--<?= e($mensaje['tipo']) ?>" role="alert">
        <?= e($mensaje['texto']) ?>
      </p>
    <?php endif; ?>

    <div class="juego">

      <!-- Contenedor con overflow:auto: muestra barras de scroll aunque falle el JS. -->
      <section class="mapa-contenedor" aria-label="Mapa de la ciudad">
        <div class="mapa">
          <?php for ($y = 0; $y < 10; $y++): ?>
            <?php for ($x = 0; $x < 10; $x++): ?>
              <?php
                $clave   = $x . ',' . $y;
                $ocupada = isset($ocupadas[$clave]);
              ?>
              <?php if ($ocupada): ?>
                <?php $edif = $ocupadas[$clave]; ?>
                <button type="button"
                    class="casilla ocupada casilla--<?= e($edif['categoria']) ?>"
                    data-x="<?= $x ?>" data-y="<?= $y ?>"
                    data-id-edificio="<?= (int) $edif['id_edificio'] ?>"
                    data-nombre="<?= e($edif['nombre']) ?>"
                    data-tipo="<?= e($edif['tipo']) ?>"
                    data-categoria="<?= e($edif['categoria']) ?>"
                    data-pendiente="<?= (float) $edif['pendiente'] ?>"
                    data-pendiente-texto="<?= e(formato_dinero((float) $edif['pendiente'])) ?>"
                    title="<?= e($edif['nombre']) ?> (<?= $x ?>, <?= $y ?>)">
              <?php if (!empty($edif['imagen'])): ?>
                <img src="img/<?= e(basename($edif['imagen'])) ?>"
                    alt="<?= e($edif['tipo']) ?>" width="64" height="64">
              <?php endif; ?>
            </button>
              <?php else: ?>
                <button type="button" class="casilla"
                        data-x="<?= $x ?>" data-y="<?= $y ?>"
                        aria-label="Casilla libre (<?= $x ?>, <?= $y ?>)">
                </button>
              <?php endif; ?>
            <?php endfor; ?>
          <?php endfor; ?>
        </div>
      </section>

      <!-- Panel lateral: formulario Construir -->
      <aside class="panel">

      <!-- Panel del edificio: JS lo muestra al hacer clic en una casilla ocupada. -->
  <section id="panel-edificio" class="panel-edificio" hidden>
    <h2 id="edificio-nombre">Edificio</h2>
    <dl class="datos-edificio">
      <dt>Tipo</dt>
      <dd id="edificio-tipo"></dd>
      <dt>Casilla</dt>
      <dd id="edificio-casilla"></dd>
      <dt>Ingreso pendiente</dt>
      <dd id="edificio-pendiente"></dd>
    </dl>

    <p id="edificio-sin-ingreso" class="ayuda" hidden>
      Este edificio no genera ingresos.
    </p>

    <!-- Formulario Cobrar: solo se muestra para negocios. -->
    <form id="form-cobrar" method="post" action="php/cobrar.php" hidden>
      <input type="hidden" name="id_ciudad" value="<?= $id_ciudad ?>">
      <input type="hidden" id="cobrar-id-edificio" name="id_edificio" value="">
      <input type="hidden" name="origen" value="mapa">
      <button type="submit" id="boton-cobrar" class="boton">Cobrar</button>
    </form>

    <hr>
  </section>

        <h2>Construir</h2>
        <p id="casilla-elegida" class="ayuda">Haz clic en una casilla libre del mapa.</p>

        <form id="form-construir" method="post" action="php/construir.php">
          <input type="hidden" name="id_ciudad" value="<?= $id_ciudad ?>">
          <input type="hidden" id="campo-x" name="x" value="">
          <input type="hidden" id="campo-y" name="y" value="">

          <div class="campo">
            <label for="tipo">Edificio</label>
            <select id="tipo" name="id_tipo" required>
              <option value="">Selecciona un edificio</option>
              <?php foreach ($tipos as $tipo): ?>
                <option value="<?= (int) $tipo['id_tipo'] ?>"
                        data-costo="<?= e($tipo['costo']) ?>">
                  <?= e($tipo['nombre']) ?> - <?= formato_dinero((float) $tipo['costo']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- JS escribe aquí los avisos de validación. -->
          <p id="aviso-construir" class="mensaje mensaje--error" role="alert" hidden></p>

          <button type="submit" class="boton">Construir</button>
        </form>
              <!-- Cobrar todo: el total solo se muestra; cobrar_todo.php lo recalcula. -->
        <form style="margin-top: 10px; margin-bottom: 10px;" method="post" action="php/cobrar_todo.php"
              data-mensaje="¿Cobrar el dinero de todos tus negocios?">
          <input type="hidden" name="id_ciudad" value="<?= $id_ciudad ?>">
          <input type="hidden" name="origen" value="mapa">
          <button type="submit" class="boton boton--secundario"
                  <?= $total_pendiente > 0 ? '' : 'disabled' ?>>
            Cobrar todo
          </button>
        </form>
        <hr>
        
      </aside>

    </div>
  </main>
<?php if ($meta_lograda): ?>
  <section class="banner-meta" role="status">
    <h2>¡Felicidades! Juntaste <?= e($meta_texto) ?> en <?= e($tiempo_texto) ?></h2>
    <p>
      Lo lograste decidiendo en qué gastar, cuándo cobrar y cuándo esperar.
      Eso es administrar recursos: cada peso invertido a tiempo vuelve con ganancias.
    </p>
  </section>
<?php endif; ?>
  <footer class="pie">CITYbuilder - Proyecto CBTIS 94</footer>

  <script src="js/partida.js"></script>
  <script src="js/mapa.js"></script>
  <script src="js/reloj.js"></script>
  <script src="js/formularios.js"></script>
  <script src="js/confirmar.js"></script>

</body>
</html>
