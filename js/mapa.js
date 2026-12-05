// mapa.js
// Qué hace: deja elegir una casilla del mapa, llena los campos ocultos x e y,
// avisa si la casilla está ocupada y valida el formulario antes de enviarlo.
// Por qué: JS solo ayuda al jugador (comodidad). Las reglas de verdad
// (saldo, casilla libre, datos válidos) las vuelve a revisar PHP.

// ===== 1. Referencias a los elementos de la página =====
// Se buscan una sola vez al inicio para no repetir la búsqueda en cada clic.
var principal = document.querySelector("main.pagina-mapa");
var mapa = document.querySelector(".mapa");
var formulario = document.getElementById("form-construir");
var campoX = document.getElementById("campo-x");
var campoY = document.getElementById("campo-y");
var selectTipo = document.getElementById("tipo");
var textoCasilla = document.getElementById("casilla-elegida");
var aviso = document.getElementById("aviso-construir");

// Casilla marcada actualmente (null = ninguna).
var casillaSeleccionada = null;

// ===== 2. Avisos en la página (sin alert) =====
// Escribe un mensaje en el párrafo #aviso-construir y lo muestra.
function mostrarAviso(texto) {
  aviso.textContent = texto; // textContent no interpreta HTML: es seguro
  aviso.hidden = false;
}

// Esconde el aviso y borra su texto.
function ocultarAviso() {
  aviso.textContent = "";
  aviso.hidden = true;
}

// ===== 3. Seleccionar y deseleccionar casillas =====
// Quita la marca de la casilla anterior y limpia los campos ocultos.
function limpiarSeleccion() {
  if (casillaSeleccionada !== null) {
    casillaSeleccionada.classList.remove("seleccionada");
  }
  casillaSeleccionada = null;
  campoX.value = "";
  campoY.value = "";
  textoCasilla.textContent = "Haz clic en una casilla libre del mapa.";
}

// Marca una casilla nueva, llena x e y y lo dice en el panel.
function seleccionarCasilla(casilla) {
  limpiarSeleccion(); // primero se quita la marca anterior

  casillaSeleccionada = casilla;
  casilla.classList.add("seleccionada");

  // dataset.x y dataset.y leen los atributos data-x y data-y del HTML.
  campoX.value = casilla.dataset.x;
  campoY.value = casilla.dataset.y;
  textoCasilla.textContent =
    "Casilla (" + casilla.dataset.x + ", " + casilla.dataset.y + ")";
}

// ===== 4. Clic en el mapa =====
// Un solo "oyente" en .mapa atiende las 100 casillas (delegación de eventos):
// es más corto que poner 100 oyentes y funciona igual.
function alHacerClicEnMapa(evento) {
  // closest sube desde lo que se tocó (por ejemplo la <img>) hasta la casilla.
  var casilla = evento.target.closest(".casilla");
  if (casilla === null) {
    return; // el clic fue en un hueco, no en una casilla
  }

  if (casilla.classList.contains("ocupada")) {
    // Casilla ocupada: se avisa y NO se selecciona. Si había otra
    // seleccionada, se conserva.
    mostrarAviso(
      "La casilla (" + casilla.dataset.x + ", " + casilla.dataset.y +
      ") ya tiene un edificio: " + casilla.dataset.nombre + "."
    );
    return;
  }

  ocultarAviso();
  seleccionarCasilla(casilla);
}

// ===== 5. Validación al enviar =====
// Devuelve un texto de error, o "" si todo está bien.
function revisarFormulario() {
  if (campoX.value === "" || campoY.value === "") {
    return "Selecciona casilla y edificio.";
  }
  if (selectTipo.value === "") {
    return "Selecciona casilla y edificio.";
  }

  // Comodidad: compara el costo de la opción con el saldo mostrado.
  // Un usuario puede cambiar estos datos desde F12; por eso PHP decide de verdad.
  var opcion = selectTipo.options[selectTipo.selectedIndex];
  var costo = parseFloat(opcion.dataset.costo);
  var dinero = parseFloat(principal.dataset.dinero);

  if (!isNaN(costo) && !isNaN(dinero) && costo > dinero) {
    return "Saldo insuficiente.";
  }

  return "";
}

function alEnviarFormulario(evento) {
  var error = revisarFormulario();

  if (error !== "") {
    evento.preventDefault(); // detiene el envío
    mostrarAviso(error);
    return;
  }

  ocultarAviso(); // todo bien: el formulario se envía a php/construir.php
}

// Al cambiar el edificio elegido, se borra el aviso anterior.
function alCambiarTipo() {
  ocultarAviso();
}

// ===== 6. Conectar los eventos =====
function iniciar() {
  // Si falta algo importante en la página, no se hace nada (evita errores).
  if (!mapa || !formulario || !campoX || !campoY || !selectTipo ||
      !textoCasilla || !aviso || !principal) {
    return;
  }

  mapa.addEventListener("click", alHacerClicEnMapa);
  formulario.addEventListener("submit", alEnviarFormulario);
  selectTipo.addEventListener("change", alCambiarTipo);
}

// El <script> está al final del <body>, así que el HTML ya existe aquí.
iniciar();

