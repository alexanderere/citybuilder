// mapa.js
// Qué hace: deja elegir una casilla del mapa, llena los campos ocultos x e y,
// muestra el panel del edificio al hacer clic en una casilla ocupada, valida
// los formularios Construir y Cobrar, y permite arrastrar el mapa con el ratón.
// Por qué: JS solo ayuda al jugador (comodidad). Las reglas de verdad
// (saldo, casilla libre, datos válidos, ingresos) las revisa y calcula PHP.

// ===== 1. Referencias a los elementos de la página =====
// Se buscan una sola vez al inicio para no repetir la búsqueda en cada clic.
var principal = document.querySelector("main.pagina-mapa");
var contenedor = document.querySelector(".mapa-contenedor");
var mapa = document.querySelector(".mapa");
var formulario = document.getElementById("form-construir");
var campoX = document.getElementById("campo-x");
var campoY = document.getElementById("campo-y");
var selectTipo = document.getElementById("tipo");
var textoCasilla = document.getElementById("casilla-elegida");
var aviso = document.getElementById("aviso-construir");
// Panel del edificio (se muestra al hacer clic en una casilla ocupada).
var panelEdificio = document.getElementById("panel-edificio");
var edificioNombre = document.getElementById("edificio-nombre");
var edificioTipo = document.getElementById("edificio-tipo");
var edificioCasilla = document.getElementById("edificio-casilla");
var edificioPendiente = document.getElementById("edificio-pendiente");
var edificioSinIngreso = document.getElementById("edificio-sin-ingreso");
var formCobrar = document.getElementById("form-cobrar");
var campoIdEdificio = document.getElementById("cobrar-id-edificio");
var botonCobrar = document.getElementById("boton-cobrar");

// Casilla marcada actualmente (null = ninguna).
var casillaSeleccionada = null;

// ¿Existen TODOS los elementos del panel del edificio?
// Así, si falta uno, solo se pierde el panel y no todo el mapa.
function panelDisponible() {
  return panelEdificio !== null && edificioNombre !== null &&
         edificioTipo !== null && edificioCasilla !== null &&
         edificioPendiente !== null && edificioSinIngreso !== null &&
         formCobrar !== null && campoIdEdificio !== null &&
         botonCobrar !== null;
}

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

// ===== 3B. Panel del edificio =====
// Esconde el panel del edificio (cuando se elige una casilla libre).
function ocultarPanelEdificio() {
  if (panelEdificio !== null) {
    panelEdificio.hidden = true;
  }
}

// Muestra los datos de una casilla ocupada. JS SOLO LEE los data-* que PHP
// dejó escritos (incluido el ingreso pendiente): aquí no se calcula dinero.
function mostrarPanelEdificio(casilla) {
  edificioNombre.textContent = casilla.dataset.nombre;
  edificioTipo.textContent = casilla.dataset.tipo;
  edificioCasilla.textContent =
    "(" + casilla.dataset.x + ", " + casilla.dataset.y + ")";

  if (casilla.dataset.categoria === "negocio") {
    // Negocio: se muestra el pendiente que calculó PHP y el botón Cobrar.
    edificioPendiente.textContent = casilla.dataset.pendienteTexto;
    edificioSinIngreso.hidden = true;
    campoIdEdificio.value = casilla.dataset.idEdificio;
    // Comodidad: sin nada que cobrar, el botón se deshabilita. PHP lo valida igual.
    botonCobrar.disabled = !(parseFloat(casilla.dataset.pendiente) > 0);
    formCobrar.hidden = false;
  } else {
    // Relleno: no genera dinero, así que no hay botón.
    edificioPendiente.textContent = "No aplica";
    edificioSinIngreso.hidden = false;
    campoIdEdificio.value = "";
    formCobrar.hidden = true;
  }

  panelEdificio.hidden = false;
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
    if (panelDisponible()) {
      // Se muestra el panel del edificio. Se limpia la selección de
      // construcción para no dejar dos cosas activas a la vez.
      ocultarAviso();
      limpiarSeleccion();
      mostrarPanelEdificio(casilla);
    } else {
      // Plan B: si falta el panel en la página, al menos se avisa.
      mostrarAviso(
        "La casilla (" + casilla.dataset.x + ", " + casilla.dataset.y +
        ") ya tiene un edificio: " + casilla.dataset.nombre + "."
      );
    }
    return;
  }

  // Casilla libre: se esconde el panel del edificio y se selecciona como antes.
  ocultarPanelEdificio();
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

// Formulario Cobrar: comprueba que haya un edificio elegido (id entero positivo).
// Es solo comodidad; cobrar.php vuelve a validar y calcula el monto.
function alEnviarCobro(evento) {
  if (!/^[1-9][0-9]*$/.test(campoIdEdificio.value)) {
    evento.preventDefault();
    mostrarAviso("Elige un edificio.");
  }
}

// Al cambiar el edificio elegido, se borra el aviso anterior.
function alCambiarTipo() {
  ocultarAviso();
}

// ===== 7. Arrastre del mapa con el ratón =====
// Umbral: si el ratón se mueve menos que esto, es un clic normal.
var UMBRAL_ARRASTRE = 5; // píxeles
var CLAVE_SCROLL = "citybuilder_scroll"; // guarda solo "x,y" de posición, nunca dinero

var presionado = false;   // ¿el botón izquierdo está apretado sobre el mapa?
var arrastrando = false;  // ¿ya se superó el umbral y el mapa se está moviendo?
var inicioX = 0;          // dónde estaba el ratón al presionar
var inicioY = 0;
var scrollInicialX = 0;   // cuánto scroll tenía el mapa al presionar
var scrollInicialY = 0;
var ignorarClic = false;  // para que soltar tras arrastrar no cuente como clic
var temporizadorScroll = null;

// ¿El clic cayó sobre una barra de scroll? Entonces no se arrastra:
// la barra la maneja el navegador. Las barras están fuera del área
// "clientWidth / clientHeight" del contenedor.
function clicEnBarraDeScroll(evento) {
  var caja = contenedor.getBoundingClientRect();
  var x = evento.clientX - caja.left;
  var y = evento.clientY - caja.top;
  return x >= contenedor.clientLeft + contenedor.clientWidth ||
         y >= contenedor.clientTop + contenedor.clientHeight;
}

// mousedown: solo se anota dónde empezó todo. Todavía no se mueve nada.
function alPresionar(evento) {
  if (evento.button !== 0 || clicEnBarraDeScroll(evento)) {
    return; // solo botón izquierdo y fuera de las barras
  }
  presionado = true;
  arrastrando = false;
  inicioX = evento.clientX;
  inicioY = evento.clientY;
  scrollInicialX = contenedor.scrollLeft;
  scrollInicialY = contenedor.scrollTop;
}

// mousemove (en document): decide si ya es arrastre y mueve el scroll.
function alMoverRaton(evento) {
  if (!presionado) {
    return;
  }

  // Si el botón ya se soltó (por ejemplo, fuera de la ventana), se termina.
  if (evento.buttons === 0) {
    terminarArrastre();
    return;
  }

  var dx = evento.clientX - inicioX;
  var dy = evento.clientY - inicioY;

  if (!arrastrando) {
    // Todavía dentro del umbral: se sigue considerando un posible clic.
    if (Math.abs(dx) < UMBRAL_ARRASTRE && Math.abs(dy) < UMBRAL_ARRASTRE) {
      return;
    }
    arrastrando = true;
    contenedor.classList.add("arrastrando");    // cursor "grabbing"
    document.body.classList.add("sin-seleccion"); // evita seleccionar texto
  }

  // Arrastrar a la derecha = ver lo que hay a la izquierda, por eso se RESTA.
  contenedor.scrollLeft = scrollInicialX - dx;
  contenedor.scrollTop = scrollInicialY - dy;
  evento.preventDefault();
}

// mouseup (en document): termina el arrastre aunque sueltes fuera del contenedor.
function terminarArrastre() {
  if (!presionado) {
    return;
  }

  if (arrastrando) {
    // Después de soltar, el navegador puede disparar un "click". Se marca para
    // ignorarlo y se apaga la marca enseguida, por si ese clic nunca llega.
    ignorarClic = true;
    window.setTimeout(function () {
      ignorarClic = false;
    }, 0);
  }

  presionado = false;
  arrastrando = false;
  contenedor.classList.remove("arrastrando");
  document.body.classList.remove("sin-seleccion");
}

// Clic en fase de CAPTURA sobre el contenedor: llega antes que el oyente de
// las casillas. Si fue el final de un arrastre, se detiene aquí.
function alCapturarClic(evento) {
  if (ignorarClic) {
    evento.stopPropagation();
    evento.preventDefault();
    ignorarClic = false;
  }
}

// ----- Recordar la posición del mapa (opcional) -----
function guardarScroll() {
  try {
    localStorage.setItem(CLAVE_SCROLL,
      Math.round(contenedor.scrollLeft) + "," + Math.round(contenedor.scrollTop));
  } catch (error) {
    // Sin almacenamiento, el mapa funciona igual; solo no recuerda la posición.
  }
}

// Se guarda un instante después de dejar de moverse, no en cada píxel.
function alHacerScroll() {
  window.clearTimeout(temporizadorScroll);
  temporizadorScroll = window.setTimeout(guardarScroll, 200);
}

function restaurarScroll() {
  var texto = null;
  try {
    texto = localStorage.getItem(CLAVE_SCROLL);
  } catch (error) {
    return;
  }
  if (texto === null) {
    return;
  }

  // Se valida el formato: dos números enteros no negativos separados por coma.
  var partes = /^([0-9]+),([0-9]+)$/.exec(texto);
  if (partes === null) {
    return; // valor raro en localStorage: se ignora
  }
  contenedor.scrollLeft = parseInt(partes[1], 10);
  contenedor.scrollTop = parseInt(partes[2], 10);
}

function iniciarArrastre() {
  if (!contenedor) {
    return;
  }

  contenedor.addEventListener("mousedown", alPresionar);
  // mousemove y mouseup van en document: así el arrastre sigue y termina
  // aunque el ratón salga del contenedor.
  document.addEventListener("mousemove", alMoverRaton);
  document.addEventListener("mouseup", terminarArrastre);
  // Si la ventana pierde el foco a mitad del arrastre, también se termina.
  window.addEventListener("blur", terminarArrastre);

  // El tercer argumento true = fase de captura (llega antes que las casillas).
  contenedor.addEventListener("click", alCapturarClic, true);

  contenedor.addEventListener("scroll", alHacerScroll);
  restaurarScroll();
}

// ===== 6. Conectar los eventos =====
function iniciar() {
  // El arrastre no depende de lo demás: va primero y por separado.
  iniciarArrastre();

  // Lo indispensable para construir. Si falta algo de esto, no se hace nada.
  if (!mapa || !formulario || !campoX || !campoY || !selectTipo ||
      !textoCasilla || !aviso || !principal) {
    return;
  }

  mapa.addEventListener("click", alHacerClicEnMapa);
  formulario.addEventListener("submit", alEnviarFormulario);
  selectTipo.addEventListener("change", alCambiarTipo);

  // Lo del panel del edificio solo se conecta si el panel existe completo.
  if (panelDisponible()) {
    formCobrar.addEventListener("submit", alEnviarCobro);
  }
}

// El <script> está al final del <body>, así que el HTML ya existe aquí.
iniciar();

