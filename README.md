# CITYbuilder

Juego en el navegador para practicar la administración de recursos: construyes una ciudad, cobras lo que generan tus negocios y decides en qué gastar. Esta en github bajo el enlace https://github.com/alexanderere/citybuilder.git, público para clonar

## 1. Descripción y objetivo

Muchos jóvenes no practican cómo administrar dinero limitado; las decisiones de gasto, inversión y retorno suelen verse solo con teoría. CITYbuilder ofrece una práctica rápida: empiezas con **$5,000**, construyes edificios en un mapa de 10 x 10 casillas y los negocios generan dinero por minuto. Con $5,000 puedes abrir varios negocios baratos o ahorrar para uno grande. Esa decisión es el aprendizaje que busca el proyecto.

**Meta del juego:** juntar **$250,000**. El mapa muestra una barra de progreso y un reloj de partida; al alcanzar la meta, el tiempo se congela y aparece una felicitación.

## 2. Tecnologías

- HTML semántico
- CSS externo con Flexbox, Grid y media queries
- JavaScript básico (variables, funciones, eventos, DOM, validación y localStorage)
- PHP con **mysqli** y consultas preparadas (sin PDO)
- MySQL (InnoDB)
- XAMPP (Apache y MySQL) y phpMyAdmin
- VS Code y GitHub

Sin frameworks, sin librerías externas, sin `fetch`, sin sesiones de PHP y sin canvas. Toda la comunicación es por formularios POST con recarga.

## 3. Instalación con XAMPP

1. Instala XAMPP y abre su panel de control.
2. Copia la carpeta del proyecto a `C:\xampp\htdocs\` de modo que quede en `C:\xampp\htdocs\citybuilder\`.
3. En el panel de XAMPP, inicia **Apache** y **MySQL**.
4. Abre phpMyAdmin (`http://localhost/phpmyadmin`).
5. Pestaña **Importar**: importa primero `sql/schema.sql` (crea la base `citybuilder` y las 4 tablas) y después `sql/datos.sql` (catálogo de edificios).
   - **Aviso:** `schema.sql` borra las tablas antes de crearlas (`DROP TABLE`). Si lo importas de nuevo, pierdes los datos.
6. Abre `http://localhost/citybuilder/index.php`.

**Conexión a la base de datos** (`php/conexion.php`): servidor `127.0.0.1`, usuario `root`, **sin contraseña**, base `citybuilder`. Si tu MySQL tiene otra configuración, cámbiala en ese archivo. Si la conexión falla, el usuario ve un mensaje genérico y el detalle técnico se guarda en el log de errores de Apache (`xampp/apache/logs/error.log`).

Nota: las restricciones `CHECK` de `schema.sql` solo se aplican en MySQL 8.0.16 o superior y MariaDB 10.2.1 o superior. El rango 0 a 9 de las casillas también se valida en PHP.

## 4. Cómo se juega

1. **Crear ciudad:** en la portada escribe un nombre (obligatorio, máximo 40 caracteres) y presiona *Crear ciudad*. Empiezas con $5,000.
2. **Continuar:** si ya jugaste en ese navegador aparece *Continuar partida*. También puedes escribir tu **número de ciudad** (se ve en el encabezado de cada pantalla).
3. **Construir (Mapa):** haz clic en una casilla libre, elige el edificio en el panel y presiona *Construir*. Se descuenta su costo. Las casillas ocupadas no se pueden elegir.
4. **Ver un edificio:** haz clic en una casilla ocupada para ver su nombre, tipo e ingreso pendiente. Los negocios tienen botón *Cobrar*.
5. **Cobrar:** suma al dinero lo acumulado por ese edificio, hasta un máximo de **30 minutos** de acumulación. Se puede cobrar un edificio a la vez (desde el mapa o desde *Mis edificios*) o **todos a la vez** con el botón *Cobrar todo* de *Mis edificios*.
6. **Renombrar (Mis edificios):** cambia el nombre de un edificio (máximo 40 caracteres).
7. **Vender (Mis edificios):** devuelve el **50 %** del costo y borra el edificio. También se pueden vender los de relleno.
8. **Catálogo:** muestra costo, ingreso por minuto y minutos para recuperar la inversión de cada tipo.
9. **Meta:** en el mapa, junto al nombre y el dinero, ves el avance hacia $250,000 y el *Tiempo de partida*. Al juntar la meta (se detecta al cobrar) aparece un banner de felicitación y el tiempo queda congelado como *Meta lograda en*.
10. **Historial:** lista las compras, ingresos y ventas, del más reciente al más antiguo, con total gastado y total ganado.

El mapa se puede mover con las barras de scroll o arrastrando con el ratón.

## 5. Reglas de negocio y dónde se cumplen

| Regla | Dónde se cumple |
|---|---|
| PHP calcula el dinero, nunca JavaScript | `php/funciones.php` (`calcular_pendiente`, reembolso con `PORCENTAJE_VENTA`); lo usan `php/cobrar.php`, `php/vender.php` y las vistas |
| Una casilla no puede tener dos edificios | `php/construir.php` (consulta antes de insertar) y restricción `UNIQUE (id_ciudad, pos_x, pos_y)` en `sql/schema.sql` |
| No se construye sin saldo | `php/construir.php` compara el dinero con el costo leído de la base (JS solo avisa) |
| Compra y descuento en una transacción | `php/construir.php`: `begin_transaction`, `FOR UPDATE`, `commit` y `rollback` ante cualquier error |
| Cobrar, cobrar todo y vender también son atómicos | `php/cobrar.php`, `php/cobrar_todo.php` y `php/vender.php` usan transacción |
| La meta la decide PHP, una sola vez | `marcar_meta_si_corresponde()` en `php/funciones.php`, llamada dentro de la transacción de `cobrar.php` y `cobrar_todo.php` (`UPDATE ... WHERE meta_alcanzada_en IS NULL AND dinero >= meta`) |
| El tiempo de partida lo calcula MySQL | `TIMESTAMPDIFF` en `mapa.php`; `js/reloj.js` solo mueve el reloj visual |
| Solo se tocan edificios de la ciudad activa | `cobrar.php`, `cobrar_todo.php`, `vender.php` y `renombrar.php` filtran por `id_edificio` **y** `id_ciudad` |
| El costo nunca sale del formulario | `construir.php` lo lee de `tipos_edificio` |
| Mensajes por código, no por texto libre | `php/funciones.php` (lista `MENSAJES`); la URL solo lleva `?msg=codigo` |
| Después de cada POST hay redirect 303 | `redirigir()` en `php/funciones.php`; evita reenviar el formulario con F5 |

La validación de JavaScript (`js/mapa.js`, `js/formularios.js`) es solo comodidad. Toda validación importante se repite en PHP.

## 6. Estructura de carpetas

```
citybuilder/
├── index.php          Portada: nueva ciudad, continuar, número de ciudad
├── mapa.php           Mapa 10x10, panel del edificio y formulario Construir
├── edificios.php      Tabla de edificios: renombrar, cobrar, vender
├── catalogo.php       Catálogo de tipos de edificio
├── historial.php      Transacciones y totales
├── README.md
├── css/
│   └── estilos.css
├── js/
│   ├── partida.js     localStorage: id de la ciudad
│   ├── mapa.js        Selección de casillas, panel, validación, arrastre
│   ├── formularios.js Validación de nombres y bloqueo de doble envío
│   ├── reloj.js       Reloj visual del tiempo de partida
│   └── confirmar.js   Confirmación antes de cobrar y vender
├── php/
│   ├── conexion.php   Conexión mysqli
│   ├── funciones.php  Mensajes, escape, cálculos, validaciones
│   ├── nav.php        Menú con ?id=
│   ├── crear_ciudad.php
│   ├── cargar_ciudad.php
│   ├── construir.php
│   ├── cobrar.php
│   ├── cobrar_todo.php
│   ├── renombrar.php
│   └── vender.php
├── img/               Logo y edificios
└── sql/
    ├── schema.sql
    └── datos.sql
```

## 7. Base de datos

Base `citybuilder`, motor InnoDB (necesario para transacciones y llaves foráneas).

| Tabla | Campos principales | Relaciones |
|---|---|---|
| `ciudades` | `id_ciudad`, `nombre`, `dinero` (DECIMAL 12,2, por defecto 5000), `creada_en`, `meta_alcanzada_en` (DATETIME, NULL hasta alcanzar la meta) | 1 ciudad tiene N edificios y N transacciones |
| `tipos_edificio` | `id_tipo`, `nombre`, `categoria` (negocio/relleno), `costo`, `ingreso_por_min`, `imagen` | 1 tipo se usa en N edificios |
| `edificios` | `id_edificio`, `id_ciudad`, `id_tipo`, `nombre`, `pos_x`, `pos_y`, `ultimo_cobro` | FK a ciudades (CASCADE) y a tipos (RESTRICT); `UNIQUE (id_ciudad, pos_x, pos_y)` |
| `transacciones` | `id_transaccion`, `id_ciudad`, `id_edificio` (NULL), `tipo` (compra/ingreso/venta), `monto`, `fecha` | FK a ciudades (CASCADE) y a edificios (SET NULL: al vender se conserva el historial) |

Si ya tenías la base creada antes de la meta, agrega la columna sin reimportar:

```sql
ALTER TABLE ciudades ADD COLUMN meta_alcanzada_en DATETIME NULL AFTER creada_en;
```

## 8. Uso de localStorage

| Clave | Qué guarda | Para qué |
|---|---|---|
| `citybuilder_id` | El número de la ciudad | Sin login ni sesiones, es la forma de retomar la partida |
| `citybuilder_scroll` | La posición del mapa (por ejemplo `120,85`) | El mapa vuelve a donde estabas |

**No se guarda dinero.** localStorage lo puede editar cualquiera desde la consola del navegador; guardar ahí el saldo violaría la regla de que solo PHP maneja el dinero. localStorage guarda quién eres, nunca cuánto tienes.

## 9. Limitaciones conocidas

- **El `?id=` es adivinable.** Sin sesiones de PHP, quien conozca o pruebe un número de ciudad puede ver y modificar esa ciudad. Es aceptable para un proyecto escolar, pero no para un sistema real.
- **El id de localStorage se pierde** si se borran los datos del navegador o se cambia de equipo. Por eso el número de ciudad se muestra en pantalla y se puede escribir a mano.
- **Un número de ciudad inválido escrito a mano puede borrar el id guardado.** Si el servidor responde que la ciudad no existe, `partida.js` limpia `citybuilder_id`, aunque el id bueno estuviera guardado. La ciudad sigue en la base de datos.
- **El ingreso pendiente se actualiza solo al recargar la página.** Lo calcula PHP al cargar; el panel del mapa y la tabla muestran el valor de ese momento. Al cobrar, el servidor siempre recalcula el monto real.
- **El arrastre del mapa funciona con ratón, no con el dedo.** En pantallas táctiles el mapa se mueve con el desplazamiento normal del navegador y con las barras de scroll.
- **El historial no tiene paginación.** Muestra todas las transacciones de la ciudad.
- **El nombre del edificio en el historial es el actual.** Si se vende, aparece como "Edificio vendido".
- **La meta solo se detecta al cobrar.** Si el jugador llega a $250,000 vendiendo edificios, la meta se marca en su siguiente cobro (con la hora de ese cobro). Las ciudades que ya tenían más de $250,000 antes de agregar la meta tampoco muestran el banner hasta cobrar.
- **La felicitación completa vive en el mapa.** En *Mis edificios* solo aparece el mensaje de una línea.
- **Las calles del mapa son solo decoración (CSS).** No son edificios ni bloquean casillas.

## 10. Pendientes u opcionales no implementados

- CRUD del catálogo de tipos de edificio (modo administrador).
- Filtros en el historial y mejoras de edificios.
- Página de ayuda con tutorial.
- Calles como mecánica del juego (comprarlas o bloquear casillas).
- Aviso visual de "ve a cobrar" en los negocios con ingreso pendiente.
- Arrastre del mapa con el dedo.

## 11. Autor

- **Alumno:** Alexander Urincho Tinoco
- **Grupo:** 5b prog
- **Plantel:** CBTIS 94
- **Fecha:** dic 2026

---

## Casos de prueba

| Tipo | Entrada | Resultado esperado | Dónde se valida |
|---|---|---|---|
| Válido | Ciudad "Morelia Nueva" | Ciudad creada con $5,000 | JS + PHP |
| Válido | Taco ($500) en casilla libre con saldo $5,000 | Se construye; saldo $4,500; transacción `compra` | PHP |
| Válido | Cobrar tras 10 min en un taco | Suma $300 | PHP |
| Válido | Cobrar tras 3 horas en un taco | Suma $900 (tope de 30 min) | PHP |
| Válido | Vender un taco ($500) | Devuelve $250, borra el edificio, transacción `venta` | PHP |
| Vacío | Nombre de ciudad vacío o solo espacios | "El nombre es obligatorio." | JS + PHP |
| Vacío | Construir sin elegir casilla o edificio | "Selecciona casilla y edificio." | JS + PHP |
| Vacío | Renombrar con nombre vacío | Error; conserva el nombre anterior | JS + PHP |
| Incorrecto | Construir en casilla ocupada | "Casilla ocupada."; sin cambios | PHP + UNIQUE |
| Incorrecto | Banco ($15,000) con saldo $1,000 | "Saldo insuficiente."; base sin cambios | JS + PHP |
| Incorrecto | `x = 99`, `x = -1` o `x = abc` (manipulado) | "Datos inválidos." | PHP |
| Incorrecto | `id_tipo` inexistente | "Tipo de edificio inválido." | PHP |
| Incorrecto | Nombre de más de 40 caracteres o con `<script>` | Se rechaza o se escapa con `e()` al imprimir | JS + PHP |
| Incorrecto | Cobrar, vender o renombrar un edificio de otra ciudad | "Acción no permitida." | PHP |
| Incorrecto | `mapa.php?id=9999` o sin id | Redirige a `index.php` y limpia localStorage | PHP + JS |
| Incorrecto | Cobrar un edificio de relleno | "Este edificio no tiene ingresos por cobrar." | PHP |
| Incorrecto | Doble clic en Construir o Cobrar | Una sola operación | JS + transacción con `FOR UPDATE` |
| Incorrecto | F5 después de construir, cobrar o vender | No se repite la acción (redirect 303) | PHP |
| Válido | Cobrar todo con varios negocios con tiempo pendiente | Suma el total y registra un `ingreso` por edificio | PHP |
| Válido | Cobro que lleva el dinero a $250,000 o más | Mensaje de meta, banner y tiempo congelado | PHP |
| Válido | Cobros posteriores a la meta | Sin repetir la felicitación; el tiempo no cambia | PHP |
| Válido | Dinero en $249,999 | Barra en 99.9 %, sin banner | PHP |
| Atomicidad | Forzar un error entre el INSERT y el UPDATE (por ejemplo, un nombre de columna mal escrito) | Rollback: ni edificio ni descuento | mysqli |
| Atomicidad | Forzar un error al cobrar justo cuando se cruzaría la meta | Rollback: el dinero no cambia y `meta_alcanzada_en` sigue en NULL | mysqli |

