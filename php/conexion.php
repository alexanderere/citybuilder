<?php
// conexion.php: crea la conexión a MySQL que usan todos los archivos.
// Qué hace: abre la conexión con mysqli y deja el objeto en $conexion.
// Por qué: la conexión se escribe una sola vez; si cambia el usuario o la
// contraseña, se cambia aquí y no en veinte archivos.

// Modo de errores por excepciones: si una consulta o la conexión falla,
// mysqli lanza una excepción en lugar de seguir como si nada pasara.
// Esto es lo que permite usar try/catch y hacer rollback en construir.php.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Parámetros: servidor, usuario, contraseña, base de datos.
    $conexion = new mysqli('127.0.0.1', 'root', '', 'citybuilder');

    // utf8mb4 hace que acentos, ñ y emojis se guarden y lean bien.
    $conexion->set_charset('utf8mb4');

} catch (mysqli_sql_exception $excepcion) {
    // El detalle técnico (usuario, servidor, error) solo va al registro
    // de errores de Apache (xampp/apache/logs/error.log), nunca a la pantalla.
    error_log('CITYbuilder - fallo de conexión: ' . $excepcion->getMessage());

    // Al usuario solo le damos un mensaje genérico.
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    exit('No se pudo conectar con el servidor. Intenta de nuevo más tarde.');
}