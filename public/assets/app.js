/* ModoPAESMate · Plataforma: tablas DataTables (procesamiento en el servidor), eliminar con confirmación, matriz de
   permisos y fórmulas con KaTeX. Todo el texto que llega del servidor se escapa antes de ponerlo en la página. */
(function () {
  'use strict';
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // Tablas CRUD
  document.querySelectorAll('table.tabla-crud').forEach((t) => {
    const d = t.dataset;
    const extra = JSON.parse(d.extra || '[]');
    const nCols = t.querySelectorAll('thead th').length;
    const columnas = [];
    for (let i = 0; i < nCols - 1; i++) {
      columnas.push({ render: (v) => esc(v) });
    }
    columnas.push({
      orderable: false, searchable: false, className: 'text-end text-nowrap',
      render: (v, tipo, fila) => {
        const id = encodeURIComponent(fila[nCols - 1]);
        let h = `<a class="btn btn-sm btn-outline-secondary" href="${d.base}/ver/${id}" title="Ver"><i class="bi bi-eye"></i></a> `;
        if (d.editar === '1') h += `<a class="btn btn-sm btn-outline-primary" href="${d.base}/editar/${id}" title="Editar"><i class="bi bi-pencil"></i></a> `;
        extra.forEach((x) => { h += `<a class="btn btn-sm btn-outline-dark" href="${x.url}/${id}">${esc(x.texto)}</a> `; });
        if (d.eliminar === '1') h += `<button class="btn btn-sm btn-outline-danger btn-eliminar" data-url="${d.base}/eliminar/${id}" title="Eliminar"><i class="bi bi-trash"></i></button>`;
        return h;
      }
    });
    new DataTable(t, {
      serverSide: true, processing: true, searchDelay: 400, pageLength: 25,
      lengthMenu: [10, 25, 50, 100, 200],
      order: [[parseInt(d.orden || '0', 10), d.dir || 'asc']],
      ajax: { url: d.url, type: 'GET' },
      columns: columnas,
      language: { url: 'https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-CL.json' }
    });
  });

  // Eliminar con confirmación (POST con token CSRF)
  document.addEventListener('click', (ev) => {
    const b = ev.target.closest('.btn-eliminar');
    if (!b) return;
    if (!window.confirm('¿Eliminar este registro? Esta acción no se puede deshacer.')) return;
    const f = document.getElementById('form-eliminar');
    f.action = b.dataset.url;
    f.submit();
  });

  // Matriz de permisos: marcar columnas y mantener «ver» cuando se marca otra acción
  document.querySelectorAll('.marcar-columna').forEach((c) => c.addEventListener('change', () => {
    document.querySelectorAll(`.permiso[data-accion="${c.dataset.accion}"]`).forEach((x) => {
      x.checked = c.checked; x.dispatchEvent(new Event('change'));
    });
  }));
  document.querySelectorAll('.permiso').forEach((x) => x.addEventListener('change', () => {
    const fila = x.closest('tr');
    if (x.checked && x.dataset.accion !== 'ver') fila.querySelector('.permiso[data-accion="ver"]').checked = true;
    if (!x.checked && x.dataset.accion === 'ver') fila.querySelectorAll('.permiso').forEach((y) => { y.checked = false; });
  }));

  // Fórmulas en las fichas (enunciados y soluciones del banco usan $…$ de LaTeX)
  if (window.renderMathInElement) {
    document.querySelectorAll('.matematica').forEach((el) => {
      el.innerHTML = el.innerHTML.replace(/\\ro\{/g, '\\textcolor{#b3261e}{'); // macro del banco
      window.renderMathInElement(el, { delimiters: [{ left: '$$', right: '$$', display: true }, { left: '$', right: '$', display: false }], throwOnError: false });
    });
  }
})();
