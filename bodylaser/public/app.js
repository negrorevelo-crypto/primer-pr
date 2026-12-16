/* BodyLaser · comportamiento de la página */

// ── Datos de contacto: cámbialos aquí cuando estén confirmados ──
// Número de WhatsApp con indicativo de país y sin espacios ni «+» (ej.: 573001234567).
// Mientras esté vacío, los botones llevan al formulario de la sección «Agenda».
const WHATSAPP = "573102224422";

document.documentElement.classList.add("js");

const enlaceWhatsapp = (texto) =>
  WHATSAPP ? `https://wa.me/${WHATSAPP}?text=${encodeURIComponent(texto)}` : "#agenda";

// Botón flotante
document.querySelectorAll("[data-whatsapp]").forEach((a) => {
  if (!WHATSAPP) return;
  a.href = enlaceWhatsapp("Hola, quiero información sobre los tratamientos de BodyLaser.");
  a.target = "_blank";
  a.rel = "noopener";
});

// Año del pie
const anio = document.getElementById("anio");
if (anio) anio.textContent = new Date().getFullYear();

// ── Menú del celular ──
const menu = document.getElementById("menu");
const botonMenu = document.querySelector(".menu-boton");
let velo = null;

function cerrarMenu() {
  menu.classList.remove("abierto");
  botonMenu.setAttribute("aria-expanded", "false");
  botonMenu.setAttribute("aria-label", "Abrir menú");
  velo?.remove();
  velo = null;
  document.body.style.overflow = "";
}
function abrirMenu() {
  menu.classList.add("abierto");
  botonMenu.setAttribute("aria-expanded", "true");
  botonMenu.setAttribute("aria-label", "Cerrar menú");
  velo = document.createElement("div");
  velo.className = "velo";
  velo.addEventListener("click", cerrarMenu);
  document.body.append(velo);
  document.body.style.overflow = "hidden";
  menu.querySelector("a, button")?.focus();
}
botonMenu.addEventListener("click", () =>
  menu.classList.contains("abierto") ? cerrarMenu() : abrirMenu()
);
// Botón de cerrar dentro del panel
const cerrar = document.createElement("button");
cerrar.type = "button";
cerrar.className = "menu-boton cerrar-menu";
cerrar.setAttribute("aria-label", "Cerrar menú");
cerrar.innerHTML = '<svg><use href="#i-cerrar"/></svg>';
cerrar.addEventListener("click", () => { cerrarMenu(); botonMenu.focus(); });
menu.prepend(cerrar);

menu.addEventListener("click", (e) => {
  if (e.target.closest("a")) {
    cerrarMenu();
    subMenu.classList.remove("abierto");
    subBoton.setAttribute("aria-expanded", "false");
  }
});

// ── Submenú «Tratamientos» ──
const subMenu = document.querySelector(".con-sub");
const subBoton = subMenu.querySelector(".sub-boton");
subBoton.addEventListener("click", () => {
  const abierto = subMenu.classList.toggle("abierto");
  subBoton.setAttribute("aria-expanded", String(abierto));
});
document.addEventListener("click", (e) => {
  if (!subMenu.contains(e.target) && subMenu.classList.contains("abierto")) {
    subMenu.classList.remove("abierto");
    subBoton.setAttribute("aria-expanded", "false");
  }
});
document.addEventListener("keydown", (e) => {
  if (e.key !== "Escape") return;
  if (subMenu.classList.contains("abierto")) {
    subMenu.classList.remove("abierto");
    subBoton.setAttribute("aria-expanded", "false");
    subBoton.focus();
  } else if (menu.classList.contains("abierto")) {
    cerrarMenu();
    botonMenu.focus();
  }
});

// ── Formulario de cita → WhatsApp ──
const form = document.getElementById("form-cita");
const error = form.querySelector(".error");
form.addEventListener("submit", (e) => {
  e.preventDefault();
  const nombre = form.nombre.value.trim();
  if (!nombre) {
    error.hidden = false;
    form.nombre.setAttribute("aria-invalid", "true");
    form.nombre.focus();
    return;
  }
  error.hidden = true;
  form.nombre.removeAttribute("aria-invalid");
  const horario = form.horario.value.trim();
  const texto =
    `Hola, soy ${nombre}. Quiero agendar una valoración en BodyLaser` +
    ` (${form.tratamiento.value}).` +
    (horario ? ` Me queda bien: ${horario}.` : "");
  if (!WHATSAPP) {
    error.textContent = "Muy pronto podrás escribirnos desde aquí. Estamos configurando el WhatsApp del consultorio.";
    error.hidden = false;
    return;
  }
  window.open(enlaceWhatsapp(texto), "_blank", "noopener");
});
form.nombre.addEventListener("input", () => {
  if (form.nombre.value.trim()) {
    error.hidden = true;
    form.nombre.removeAttribute("aria-invalid");
  }
});
