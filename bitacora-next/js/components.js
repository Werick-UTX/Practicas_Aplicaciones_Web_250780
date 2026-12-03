/* ===== COMPONENTES: cada función construye una pieza de la interfaz ===== */
const $ = (sel, root = document) => root.querySelector(sel);
function el(tag, cls = "", html = "") {
  const n = document.createElement(tag);
  if (cls) n.className = cls;
  if (html) n.innerHTML = html;
  return n;
}
const ETIQUETA_TIPO = { conferencia: "Conferencia", magistral: "Magistral", taller: "Taller", demo: "Demostración", clausura: "Clausura" };

/* Componente: encabezado */
function Header(c) {
  $("#titulo").textContent = c.titulo;
  $("#subtitulo").textContent = c.subtitulo;
  $("#autor").innerHTML = `<strong>${c.autor.nombre}</strong><br>${c.autor.grupo}${c.autor.equipo ? "<br>" + c.autor.equipo : ""}`;
}

/* Componente: tarjeta de evento */
function EventCard(ev) {
  const b = el("button", "card" + (ev.tipo === "magistral" || ev.tipo === "clausura" ? " card--magistral" : ""));
  b.innerHTML = `<span class="card__type">${ETIQUETA_TIPO[ev.tipo]}</span>
    <h2 class="card__title">${ev.titulo}</h2>
    <p class="card__speaker">${ev.ponente}</p>
    <p class="card__sum">${ev.resumen}</p>`;
  return b;
}

/* Componente: evento (nodo + hora + tarjeta) */
function EventItem(ev, i, onOpen) {
  const it = el("div", `event reveal event--${i % 2 ? "down" : "up"}`);
  if (ev.tipo === "receso") {
    it.className = "event event--break reveal";
    it.innerHTML = `<span class="event__time">${ev.hora}</span><span class="event__node"></span><span class="break-label">${ev.titulo}</span>`;
    return it;
  }
  it.append(EventCard(ev), el("span", "event__time", ev.hora), el("span", "event__node"));
  it.querySelector(".card").addEventListener("click", () => onOpen(ev));
  return it;
}

/* Componente: panel de un día */
function DayPanel(dia, onOpen) {
  const d = el("section", "day");
  d.id = dia.id;
  d.append(el("div", "day__head", `<span class="day__name">${dia.etiqueta}</span><span class="day__meta">${dia.fecha} · ${dia.modalidad}</span>`));
  const row = el("div", "day__events");
  dia.eventos.forEach((ev, i) => row.append(EventItem(ev, i, onOpen)));
  d.append(row);
  return d;
}

/* Componente: modal de detalle */
function Modal(ev) {
  const m = el("div", "m");
  m.innerHTML = `<button class="m__close" aria-label="Cerrar">✕</button>
    <span class="m__when">${ev.hora} · ${ev.lugar}</span>
    <h2 class="m__title">${ev.titulo}</h2>
    <p class="m__who">${ev.ponente}</p>
    <h3>Idea central</h3><p class="m__sum">${ev.resumen}</p>
    <h3>Puntos clave</h3><ul>${ev.puntos.map(p => `<li>${p}</li>`).join("")}</ul>
    <h3>Mi reflexión</h3>
    <p class="m__note ${ev.reflexion ? "" : "is-empty"}">${ev.reflexion || "Escribe aquí lo que aprendiste (campo «reflexion» en data.js)."}</p>`;
  return m;
}
