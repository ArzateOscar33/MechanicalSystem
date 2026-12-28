<?php include_once 'Views/Template/header-admin.php'; ?>

<div class="card">
    <div class="card-body">
        <h4 class="mb-3">Informe de certificados SMOG</h4>
        <form id="smogFiltros" class="row g-3 align-items-end mb-3">
            <div class="col-12 col-sm-6 col-lg-3">
                <label for="smogInicio" class="form-label">Fecha inicial</label>
                <input type="date" id="smogInicio" class="form-control">
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label for="smogFin" class="form-label">Fecha final</label>
                <input type="date" id="smogFin" class="form-control">
            </div>
            <div class="col-12 col-lg-3">
                <label for="smogCliente" class="form-label">Cliente</label>
                <select id="smogCliente" class="form-select">
                    <option value="">Todos los clientes</option>
                    <option value="sin_cliente">Sin cliente asignado</option>
                    <?php foreach (($data['clientes'] ?: []) as $cliente): ?>
                        <option value="<?= (int) $cliente['id_customer'] ?>">
                            <?= htmlspecialchars($cliente['nombre_cliente'] . ((int) $cliente['estatus'] !== 1 ? ' (inactivo)' : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-lg-3 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary">Aplicar filtros</button>
                <button type="button" id="smogLimpiar" class="btn btn-outline-secondary">Limpiar</button>
            </div>
        </form>
        <?php if ($data['clientes'] === false): ?>
            <div class="alert alert-warning">No se pudo cargar el catálogo de clientes. Recarga la página antes de filtrar por cliente.</div>
        <?php endif; ?>
        <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
            <strong>Total de certificados: <span id="smogTotal">0</span></strong>
            <span class="text-muted" id="smogEstado" role="status" aria-live="polite"></span>
        </div>
        <div id="smogError" class="alert alert-danger d-none" role="alert"></div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover align-middle" id="tblInformeSmog" style="width:100%">
                <thead>
                    <tr>
                        <th>Número de certificado</th>
                        <th>VIN</th>
                        <th>Fecha de realización</th>
                        <th>Cliente</th>
                        <th>Validación</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <p class="small text-muted mb-0 mt-3">La fecha corresponde a la prueba SMOG. Las pruebas simuladas no cuentan como validaciones reales. CAAREM aún no está integrado.</p>
    </div>
</div>

<?php include_once 'Views/Template/footer-admin.php'; ?>
<script src="<?= BASE_URL . 'Assets/js/modulos/informeSmog.js?v=SMOG.02' ?>"></script>
</body>
</html>
