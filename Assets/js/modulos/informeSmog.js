(function () {
  "use strict";
  document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("smogFiltros");
    if (!form) return;
    const inicio = document.getElementById("smogInicio");
    const fin = document.getElementById("smogFin");
    const cliente = document.getElementById("smogCliente");
    const total = document.getElementById("smogTotal");
    const estado = document.getElementById("smogEstado");
    const error = document.getElementById("smogError");
    const limpiar = document.getElementById("smogLimpiar");
    let aplicado = null;
    let pendiente = false;
    let solicitud = null;
    let tabla;

    const filtros = () => ({ inicio: inicio.value, fin: fin.value, cliente: cliente.value });
    const coinciden = () => aplicado !== null && JSON.stringify(filtros()) === JSON.stringify(aplicado);
    const mostrarError = (mensaje) => {
      error.textContent = mensaje || "";
      error.classList.toggle("d-none", !mensaje);
    };
    if (!window.jQuery || !$.fn.DataTable || !$.fn.dataTable.Buttons) {
      mostrarError("No se cargó DataTables con Buttons. Revisa los recursos del sistema.");
      return;
    }

    const textoSeguro = $.fn.dataTable.render.text();
    const texto = (data, type) => {
      const value = data == null ? "" : String(data);
      return type === "display" || type === "filter" ? textoSeguro.display(value) : value;
    };
    function fecha(data, type) {
      const value = data && /^\d{4}-\d{2}-\d{2}$/.test(data) && data !== "0000-00-00" ? data : "";
      if (type === "sort" || type === "type") return value;
      return value ? value.split("-").reverse().join("/") : "Sin fecha";
    }
    // Usar datos sin HTML para exportar. Todas las filas filtradas, no solo la página.
    const exportOptions = {
      columns: [0, 1, 2, 3, 4],
      orthogonal: "export",
      stripHtml: false,
      decodeEntities: false,
      trim: false,
      modifier: { search: "applied", order: "applied", page: "all", selected: null }
    };
    const nombreArchivo = () => "Informe_SMOG_" + (aplicado.inicio || "sin_inicio") + "_" + (aplicado.fin || "sin_fin");
    function resumen() {
      if (!aplicado) return "";
      const filtroCliente = cliente.options[cliente.selectedIndex].textContent.trim();
      const rango = (aplicado.inicio || "Sin inicio") + " a " + (aplicado.fin || "Sin fin");
      const busqueda = tabla.search();
      return "Periodo: " + rango + " | Cliente: " + filtroCliente +
        " | Total: " + tabla.rows({ search: "applied" }).count() +
        (busqueda ? " | Búsqueda: " + busqueda : "");
    }
    // DataTables 1.12 / Buttons 2.2.3 puede tratar VIN numérico como número.
    // Reemplazar cada celda de datos por texto explícito: conserva los 17
    // dígitos y ceros iniciales, y evita que un cliente se convierta en fórmula.
    function excelComoTexto(xlsx, config, dt) {
      const sheet = xlsx.xl.worksheets["sheet1.xml"];
      const ns = sheet.documentElement.namespaceURI;
      const rows = dt.buttons.exportData(exportOptions).body;
      const xmlRows = Array.from(sheet.getElementsByTagNameNS(ns, "row"));
      // Sin título ni mensaje en Excel: fila 1 encabezados, desde fila 2 datos.
      rows.forEach((values, index) => {
        const row = xmlRows[index + 1];
        if (!row) return;
        values.forEach((value, col) => {
          const ref = String.fromCharCode(65 + col) + row.getAttribute("r");
          let cell = Array.from(row.getElementsByTagNameNS(ns, "c")).find(c => c.getAttribute("r") === ref);
          if (!cell) {
            cell = sheet.createElementNS(ns, "c");
            cell.setAttribute("r", ref);
            const next = Array.from(row.getElementsByTagNameNS(ns, "c")).find(c => c.getAttribute("r") > ref);
            row.insertBefore(cell, next || null);
          }
          while (cell.firstChild) cell.removeChild(cell.firstChild);
          cell.removeAttribute("s");
          cell.setAttribute("t", "inlineStr");
          const inline = sheet.createElementNS(ns, "is");
          const t = sheet.createElementNS(ns, "t");
          t.setAttributeNS("http://www.w3.org/XML/1998/namespace", "xml:space", "preserve");
          t.textContent = String(value == null ? "" : value).replace(/[\x00-\x08\x0B\x0C\x0E-\x1F]/g, "");
          inline.appendChild(t);
          cell.appendChild(inline);
        });
      });
    }

    function actualizarEstado() {
      if (!tabla) return;
      const count = tabla.rows({ search: "applied" }).count();
      total.textContent = String(count);
      tabla.buttons().enable(!pendiente && coinciden() && count > 0);
      if (!pendiente && aplicado && !coinciden()) {
        estado.textContent = "Filtros modificados. Pulsa Aplicar filtros para actualizar y exportar.";
      } else if (!pendiente && aplicado) {
        estado.textContent = resumen();
      }
    }

    tabla = $("#tblInformeSmog").DataTable({
      data: [],
      columns: [
        { data: "cert_number", defaultContent: "", render: texto },
        { data: "vin", defaultContent: "", render: texto },
        { data: "fecha", defaultContent: "", render: fecha },
        { data: "cliente", defaultContent: "", render: texto },
        { data: "validacion", defaultContent: "", render: texto }
      ],
      language: Object.assign({}, typeof language !== "undefined" ? language : {}, { searchPlaceholder: "Certificado, VIN, cliente..." }),
      dom: "<'row'<'col-md-4'l><'col-md-4 text-center'B><'col-md-4'f>>" +
        "<'row'<'col-12'tr>><'row'<'col-md-5'i><'col-md-7'p>>",
      autoWidth: false,
      order: [[2, "desc"], [0, "desc"]],
      pageLength: 25,
      lengthMenu: [[25, 50, 100, -1], [25, 50, 100, "Todos"]],
      buttons: [
        {
          extend: "excelHtml5", text: "Excel", className: "btn-success",
          filename: nombreArchivo, title: null, messageTop: null, messageBottom: null,
          footer: false, exportOptions, customize: excelComoTexto
        },
        {
          extend: "pdfHtml5", text: "PDF", className: "btn-danger",
          filename: nombreArchivo, download: "download",
          title: "Informe de certificados SMOG", messageTop: resumen, messageBottom: null,
          orientation: "landscape", pageSize: "LETTER",
          footer: false, exportOptions,
          customize: function (doc) {
            doc.defaultStyle.fontSize = 9;
            doc.styles.tableHeader.fontSize = 10;
            const table = doc.content.find(item => item.table);
            if (table) table.table.widths = [105, 130, 80, "*", 150];
            doc.footer = (page, pages) => ({
              text: "Página " + page + " de " + pages, alignment: "right", margin: [0, 0, 30, 0]
            });
          }
        }
      ]
    });
    tabla.on("draw.dt", actualizarEstado);

    async function cargar() {
      if (!form.reportValidity()) return;
      const nuevos = filtros();
      if (nuevos.inicio && nuevos.fin && nuevos.inicio > nuevos.fin) {
        mostrarError("La fecha inicial no puede ser posterior a la final.");
        actualizarEstado();
        return;
      }
      if (solicitud) solicitud.abort();
      const actual = new AbortController();
      solicitud = actual;
      pendiente = true;
      aplicado = null;
      mostrarError("");
      estado.textContent = "Cargando certificados...";
      tabla.clear().draw();
      actualizarEstado();
      try {
        const params = new URLSearchParams(nuevos);
        const response = await fetch(base_url + "InformeSmog/listar?" + params, {
          signal: actual.signal, credentials: "same-origin", cache: "no-store",
          headers: { Accept: "application/json" }
        });
        if (response.redirected || !(response.headers.get("content-type") || "").includes("application/json")) {
          throw new Error("No se pudo consultar el informe. Comprueba tu sesión y recarga la página.");
        }
        const payload = await response.json();
        if (!response.ok || !Array.isArray(payload.data)) {
          throw new Error(payload.error || "No se pudo consultar el informe.");
        }
        if (solicitud !== actual) return;
        aplicado = nuevos;
        pendiente = false;
        tabla.clear().rows.add(payload.data).draw();
        actualizarEstado();
      } catch (e) {
        if (solicitud !== actual || e.name === "AbortError") return;
        pendiente = false;
        aplicado = null;
        tabla.clear().draw();
        estado.textContent = "Consulta no completada.";
        mostrarError(e.message || "Ocurrió un error al cargar los certificados.");
        actualizarEstado();
      }
    }
    form.addEventListener("submit", e => { e.preventDefault(); cargar(); });
    form.addEventListener("change", actualizarEstado);
    form.addEventListener("input", actualizarEstado);
    limpiar.addEventListener("click", () => {
      form.reset();
      tabla.search("");
      cargar();
    });
    cargar();
  });
})();
