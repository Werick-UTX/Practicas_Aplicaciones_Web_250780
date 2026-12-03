/* ===== ARRANQUE: une datos + componentes + movimiento ===== */
(function () {
  const modal = $("#modal");
  Header(CONGRESO);

  const open = ev => { modal.replaceChildren(Modal(ev)); modal.showModal(); };
  modal.addEventListener("click", e => { if (e.target === modal || e.target.closest(".m__close")) modal.close(); });

  const track = $("#track"), nav = $("#dayNav");
  CONGRESO.dias.forEach(dia => {
    track.append(DayPanel(dia, open));
    const b = el("button", "", dia.etiqueta);
    b.addEventListener("click", () => goToDay(dia.id));
    nav.append(b);
  });

  Motion($("#stage"));
})();
