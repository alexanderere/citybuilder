<?php
// funciones.php: funciones y constantes compartidas por todas las vistas.
// Qué hace: mensajes por código, escape de texto, cálculo del ingreso
// pendiente, formato de dinero y validación del id de ciudad.
// Por qué: cada regla se escribe una sola vez. Así lo que ves en pantalla
// (edificios.php) y lo que se cobra de verdad (cobrar.php) usan la misma
// fórmula y nunca se contradicen.

// ===== Constantes =====

// Máximo de minutos que un negocio acumula sin cobrar (enseña a planear).
const TOPE_MINUTOS = 30;

// Porcentaje del costo que se devuelve al vender un edificio (50 %).
const PORCENTAJE_VENTA = 0.5;
// Meta del juego: dinero que hay que juntar para ganar.
const META_DINERO = 250000;
// Lista fija de mensajes: código corto => tipo y texto.
// La URL solo lleva el código (?msg=construido); el texto real sale de aquí,
// así nadie puede inyectar texto propio en la página.
const MENSAJES = [
    // --- Éxito ---
    'ciudad_creada'       => ['tipo' => 'exito', 'texto' => '¡Ciudad creada! Empiezas con $5,000.'],
    'construido'          => ['tipo' => 'exito', 'texto' => 'Edificio construido correctamente.'],
    'cobrado'             => ['tipo' => 'exito', 'texto' => 'Ingresos cobrados correctamente.'],
    'renombrado'          => ['tipo' => 'exito', 'texto' => 'Edificio renombrado correctamente.'],
    'vendido'             => ['tipo' => 'exito', 'texto' => 'Edificio vendido. Se te devolvió el 50 % de su costo.'],
    'cobrado_todo' => ['tipo' => 'exito', 'texto' => 'Se cobraron los ingresos de todos tus negocios.'],
    'meta_alcanzada' => ['tipo' => 'exito', 'texto' => '¡Meta alcanzada! Juntaste $250,000. Entra al mapa para ver tu tiempo.'],
    // --- Error ---
    'ciudad_no_existe'    => ['tipo' => 'error', 'texto' => 'Esa ciudad no existe. Crea una nueva o escribe otro número.'],
    'nombre_ciudad_vacio' => ['tipo' => 'error', 'texto' => 'El nombre es obligatorio.'],
    'nombre_invalido'     => ['tipo' => 'error', 'texto' => 'El nombre no puede pasar de 40 caracteres.'],
    'seleccion_incompleta'=> ['tipo' => 'error', 'texto' => 'Selecciona casilla y edificio.'],
    'saldo_insuficiente'  => ['tipo' => 'error', 'texto' => 'Saldo insuficiente.'],
    'casilla_ocupada'     => ['tipo' => 'error', 'texto' => 'Casilla ocupada.'],
    'tipo_invalido'       => ['tipo' => 'error', 'texto' => 'Tipo de edificio inválido.'],
    'nada_que_cobrar'     => ['tipo' => 'error', 'texto' => 'Este edificio no tiene ingresos por cobrar.'],
    'accion_no_permitida' => ['tipo' => 'error', 'texto' => 'Acción no permitida.'],
    'datos_invalidos'     => ['tipo' => 'error', 'texto' => 'Datos inválidos.'],
    'error_servidor'      => ['tipo' => 'error', 'texto' => 'Ocurrió un error. Intenta de nuevo.'],
    'nombre_edificio_vacio' => ['tipo' => 'error', 'texto' => 'El nombre del edificio no puede estar vacío.'],
];

// ===== Mensajes =====

/**
 * Busca un código en la lista fija de mensajes.
 * Devuelve ['tipo' => ..., 'texto' => ...] o null si el código no existe.
 */
function obtener_mensaje($codigo): ?array
{
    // is_string evita problemas si alguien manda ?msg[]=algo (un arreglo).
    if (!is_string($codigo) || !isset(MENSAJES[$codigo])) {
        return null;
    }
    return MENSAJES[$codigo];
}

/**
 * Lee ?msg= de la URL y lo traduce a un mensaje fijo.
 * Si no hay código o no está en la lista, devuelve null (no se muestra nada).
 */
function mensaje_desde_url(): ?array
{
    return obtener_mensaje($_GET['msg'] ?? null);
}

// ===== Seguridad al imprimir =====

/**
 * Escapa un texto para imprimirlo en HTML sin riesgo (protege contra XSS).
 * Convierte < > & " ' en códigos seguros, así un <script> se ve como texto.
 */
function e($texto): string
{
    // (string) convierte números o null a texto antes de escapar.
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// ===== Dinero y cálculos =====

/**
 * Da formato de dinero: 1234.5 => "$1,234.50".
 */
function formato_dinero(float $monto): string
{
    return '$' . number_format($monto, 2);
}

/**
 * Calcula el ingreso pendiente de un edificio. Es la regla del tope de 30 min.
 *
 * @param int   $segundos Segundos desde el último cobro (los calcula MySQL).
 * @param float $ingreso  Ingreso por minuto del tipo de edificio.
 * @return float Pesos enteros acumulados (hacia abajo).
 */
function calcular_pendiente(int $segundos, float $ingreso): float
{
    // Sin tiempo o sin ingreso (edificios de relleno) no hay nada que cobrar.
    if ($segundos <= 0 || $ingreso <= 0) {
        return 0.0;
    }

    // Tope: nunca se cuentan más de TOPE_MINUTOS minutos (en segundos).
    $segundos_validos = min($segundos, TOPE_MINUTOS * 60);

    // Se multiplica primero y se divide al final para evitar errores de
    // redondeo de los decimales. Equivale a: minutos * ingreso_por_min.
    // floor() descarta los centavos: el jugador cobra pesos enteros.
    return floor($segundos_validos * $ingreso / 60);
}

/**
 * Minutos para recuperar la inversión: costo / ingreso por minuto.
 * Devuelve null si el edificio no genera dinero (no se recupera nunca).
 */
function minutos_recuperacion(float $costo, float $ingreso): ?int
{
    if ($ingreso <= 0) {
        return null; // evita dividir entre cero
    }
    return (int) round($costo / $ingreso);
}

// ===== Validación del id de ciudad =====

/**
 * Comprueba que un valor sea un entero positivo (1, 2, 3...).
 * Sirve para ?id= (GET) y para el campo oculto id_ciudad (POST).
 * Devuelve el entero o null si no es válido.
 */
function validar_id_ciudad($valor): ?int
{
    // filter_var devuelve false si no es un entero >= 1 (ej. "abc", "-3", "5x").
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return ($id === false) ? null : $id;
}

/**
 * Busca una ciudad en la base de datos por su id.
 * Devuelve la fila como arreglo, o null si no existe.
 */
function buscar_ciudad(mysqli $conexion, int $id_ciudad): ?array
{
    // Consulta preparada: el id va como parámetro (?), nunca pegado al texto SQL.
    $consulta = $conexion->prepare(
        'SELECT id_ciudad, nombre, dinero, creada_en FROM ciudades WHERE id_ciudad = ?'
    );
    $consulta->bind_param('i', $id_ciudad);
    $consulta->execute();
    $fila = $consulta->get_result()->fetch_assoc(); // null si no hay fila
    $consulta->close();

    return $fila;
}

// ===== Redirecciones =====

/**
 * Redirige con código 303 y termina el script.
 * 303 = "ya procesé tu POST, ahora ve a esta página con GET". Así, si el
 * jugador presiona F5, no se reenvía el formulario (patrón POST-Redirect-GET).
 * Debe llamarse antes de imprimir cualquier HTML.
 */
function redirigir(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit; // sin exit, el script seguiría ejecutándose después del redirect
}

/**
 * Pide una ciudad válida en la URL (?id=) y devuelve su fila.
 * Si el id falta, es inválido o la ciudad no existe, redirige a index.php
 * (ahí partida.js limpia el localStorage) y el script termina.
 * Solo se usa en las vistas de la raíz; por eso el destino es 'index.php'
 * sin '../'.
 */
function exigir_ciudad(mysqli $conexion): array
{
    $id_ciudad = validar_id_ciudad($_GET['id'] ?? null);

    $ciudad = null;
    if ($id_ciudad !== null) {
        $ciudad = buscar_ciudad($conexion, $id_ciudad);
    }

    if ($ciudad === null) {
        redirigir('index.php?msg=ciudad_no_existe');
    }

    return $ciudad;
}

/**
 * Lee un campo de $_POST y lo convierte a entero dentro de un rango.
 * Devuelve null si no es un entero válido (letras, decimales, vacío, arreglos).
 */
function leer_entero_post(string $campo, int $minimo, ?int $maximo = null): ?int
{
    $opciones = ['min_range' => $minimo];
    if ($maximo !== null) {
        $opciones['max_range'] = $maximo;
    }
    $valor = filter_var($_POST[$campo] ?? null, FILTER_VALIDATE_INT, ['options' => $opciones]);
    return ($valor === false) ? null : $valor;
}

// ===== Meta del juego =====

/**
 * Porcentaje de avance hacia la meta, de 0 a 100 (nunca pasa de 100).
 */
function porcentaje_meta($dinero): float
{
    $dinero = (float) $dinero;
    if ($dinero <= 0) {
        return 0.0;
    }
    return min(100.0, $dinero / META_DINERO * 100);
}

/**
 * Convierte segundos a texto: "1 h 05 min 12 s", "7 min 30 s" o "45 s".
 */
function formatear_duracion($segundos): string
{
    $segundos = max(0, (int) $segundos);
    $horas    = intdiv($segundos, 3600);
    $minutos  = intdiv($segundos % 3600, 60);
    $resto    = $segundos % 60;

    if ($horas > 0) {
        return sprintf('%d h %02d min %02d s', $horas, $minutos, $resto);
    }
    if ($minutos > 0) {
        return sprintf('%d min %02d s', $minutos, $resto);
    }
    return $resto . ' s';
}

/**
 * Marca la meta como alcanzada SOLO si el dinero ya llegó y nunca se había marcado.
 * Debe llamarse dentro de la transacción, después de sumar el dinero.
 * Devuelve true únicamente la primera vez (la fila afectada es exactamente 1).
 */
function marcar_meta_si_corresponde(mysqli $conexion, int $id_ciudad): bool
{
    $meta = (float) META_DINERO;
    $consulta = $conexion->prepare(
        'UPDATE ciudades SET meta_alcanzada_en = NOW()
         WHERE id_ciudad = ? AND meta_alcanzada_en IS NULL AND dinero >= ?'
    );
    $consulta->bind_param('id', $id_ciudad, $meta);
    $consulta->execute();
    $filas = $consulta->affected_rows;
    $consulta->close();

    return $filas === 1;
}