// partida.js
// Qué hace: guarda en localStorage el id de la ciudad (clave "citybuilder_id")
// y, en la portada, decide si se muestra el botón "Continuar partida".
// Por qué: sin login ni sesiones de PHP, localStorage es la única forma de
// recordar qué ciudad era la tuya. Se guarda solo QUIÉN eres (el id),
// nunca cuánto dinero tienes: eso solo lo calcula PHP.

var CLAVE = "citybuilder_id";

// Un id válido es un entero positivo sin ceros a la izquierda: 1, 25, 340.
// Es solo comodidad; PHP vuelve a validar todo.
function esIdValido(texto) {
  return typeof texto === "string" && /^[1-9][0-9]*$/.test(texto);
}

// Leer y escribir se envuelven en try/catch porque algunos navegadores
// (modo privado, almacenamiento bloqueado) lanzan error al usar localStorage.
function leerIdGuardado() {
  try {
    return localStorage.getItem(CLAVE);
  } catch (error) {
    return null;
  }
}

function guardarId(id) {
  try {
    localStorage.setItem(CLAVE, id);
  } catch (error) {
    // Si no se puede guardar, el juego sigue funcionando; solo no se recuerda.
  }
}

function borrarIdGuardado() {
  try {
    localStorage.removeItem(CLAVE);
  } catch (error) {
    // Sin almacenamiento no hay nada que borrar.
  }
}

// Lee el parámetro ?id= de la dirección actual (o null si no existe).
function leerIdDeLaUrl() {
  var parametros = new URLSearchParams(window.location.search);
  return parametros.get("id");
}

// Páginas de una ciudad (mapa, edificios...): si la URL trae un id válido, lo guarda.
// PHP ya comprobó con exigir_ciudad() que esa ciudad existe antes de dibujar
// la página, así que si este script corre aquí, el id es confiable.
function guardarIdDeLaPagina() {
  var id = leerIdDeLaUrl();
  if (esIdValido(id)) {
    guardarId(id);
  }
}

// Portada (index.php): muestra o esconde el botón Continuar.
function prepararPortada(bloque) {
  var principal = document.querySelector("main");
  var campo = document.getElementById("id-guardado");

  // Si PHP avisó que la ciudad no existe, se borra el id guardado.
  if (principal && principal.dataset.limpiarCiudad === "si") {
    borrarIdGuardado();
    return;
  }

  var guardado = leerIdGuardado();

  if (esIdValido(guardado)) {
    campo.value = guardado;   // el formulario enviará este id por POST
    bloque.hidden = false;    // muestra la tarjeta "Continuar partida"
  } else if (guardado !== null) {
    borrarIdGuardado();       // había basura guardada: se limpia
  }
}

// Punto de entrada. La portada es la única página que tiene #bloque-continuar.
function iniciar() {
  var bloque = document.getElementById("bloque-continuar");

  if (bloque !== null) {
    prepararPortada(bloque);
  } else {
    guardarIdDeLaPagina();
  }
}

// El <script> está al final del <body>, así que el HTML ya existe aquí.
iniciar();