<!DOCTYPE html>
<?php
// Inicializacion de variables inyectadas por AdminController::handle().
// Se definen aquí con valores por defecto para satisfacer el análisis estático del
// En tiempo de ejecucion, el controlador siempre les asigna el valor real antes de incluir este archivo.
$rol_usuario          = $rol_usuario          ?? '';
$vista                = $vista                ?? '';
$registros            = $registros            ?? [];
$usuario              = $usuario              ?? [];
$config               = $config               ?? [];
$proveedores          = $proveedores          ?? [];
$usuario_nombre       = $usuario_nombre       ?? '';
$mensaje_exito        = $mensaje_exito        ?? '';
$mensaje_error        = $mensaje_error        ?? '';
$tasas                = $tasas                ?? ['usd' => 0, 'eur' => 0, 'fecha' => ''];
$tasa_cambio          = $tasa_cambio          ?? 0;
$tasa_iva             = $tasa_iva             ?? 0;
$precios_sincronizados = $precios_sincronizados ?? false;
$total_productos      = $total_productos      ?? 0;
$ventas_totales       = $ventas_totales       ?? 0;
$ventas_hoy           = $ventas_hoy           ?? ['suma' => 0, 'total_pedidos' => 0];
$rentabilidad_total   = $rentabilidad_total   ?? 0;
$total_alertas        = $total_alertas        ?? 0;
$alertas_productos    = $alertas_productos    ?? null;
$alertas_materia      = $alertas_materia      ?? null;
$top_productos        = $top_productos        ?? null;
$ultimos_pedidos      = $ultimos_pedidos      ?? null;
$reporte              = $reporte              ?? '';
$datos                = $datos                ?? null;
$documentos_array     = $documentos_array     ?? null;
$redes                = $redes                ?? [];
$usuario_id           = $usuario_id           ?? 0;
$usuario_correo       = $usuario_correo       ?? '';

if (!function_exists('renderBadgeEstado')) {
function renderBadgeEstado(string $estado, string $activoLabel = 'Activo'): string {
    if ($estado === 'Inactivo') {
        return '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25" style="font-size:0.75rem;">Inactivo</span>';
    }
    if ($estado === 'Agotado') {
        return '<span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25" style="font-size:0.75rem;">Agotado</span>';
    }
    return '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size:0.75rem;">' . htmlspecialchars($activoLabel) . '</span>';
}
}

if (!function_exists('renderAccionEstado')) {
function renderAccionEstado(string $modulo, int $id, bool $esInactivo, string $accionDesactivar = 'desactivar', string $msgDesactivar = ''): string {
    if ($esInactivo) {
        return '<form method="POST" style="display:inline" onsubmit="confirmarForm(event, \'¿Reactivar este registro?\')">'
            . '<input type="hidden" name="accion" value="activar">'
            . '<input type="hidden" name="modulo_orig" value="' . htmlspecialchars($modulo) . '">'
            . '<input type="hidden" name="id" value="' . $id . '">'
            . '<button type="submit" class="btn-action btn-action-activar" title="Reactivar"><i class="bi bi-arrow-counterclockwise"></i></button></form>';
    }
    $msg = $msgDesactivar ?: '¿Desactivar este registro? Quedará inactivo en la lista y podrás reactivarlo cuando lo necesites.';
    return '<form method="POST" style="display:inline" class="form-confirmar" data-msg="' . htmlspecialchars($msg, ENT_QUOTES) . '">'
        . '<input type="hidden" name="accion" value="' . htmlspecialchars($accionDesactivar) . '">'
        . '<input type="hidden" name="modulo" value="' . htmlspecialchars($modulo) . '">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<button type="submit" class="btn-action btn-action-desactivar" title="Desactivar"><i class="bi bi-ban"></i></button></form>';
}
}
?>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teke'fritos</title>
    <link href="public/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="public/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="public/css/estilos_admin.css?v=16">
    <link rel="icon" type="image/webp" href="data:image/webp;base64,<?php echo base64_encode(file_get_contents(__DIR__ . '/../../../public/img/logo-circular.webp')); ?>">
</head>
<body>

<div class="d-flex vh-100 overflow-hidden">

    <!-- Sidebar (Offcanvas) -->
    <nav class="offcanvas offcanvas-start text-white" tabindex="-1" id="adminSidebar" aria-label="Navegación" style="width:250px;background:#15161D;">
        <div class="offcanvas-header border-bottom border-secondary py-1">
            <div>
                <a href="index.php" class="text-white text-decoration-none fw-bold fs-5">
                    <img src="public/img/logo-circular.webp" alt="Teke'fritos" style="height:46px;width:auto;vertical-align:middle;margin-right:8px;">Teke'fritos
                </a>
                <div class="small text-white fw-bold text-capitalize mt-1"><?php echo htmlspecialchars($rol_usuario); ?></div>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body p-2 d-flex flex-column overflow-hidden">
            <?php $items = [
                ['Inicio', 'bi-house-door'],
                ['Productos', 'bi-box-seam'],
                ['Pedidos', 'bi-cart3'],
            ];
            if ($rol_usuario !== 'vendedor') {
                $items[] = ['Clientes', 'bi-people'];
            }
            if ($rol_usuario === 'admin') {
                $items[] = ['Personal', 'bi-person-badge'];
            }
            if ($rol_usuario !== 'vendedor') {
                $items = array_merge($items, [
                    ['Proveedores', 'bi-truck'],
                    ['MateriaPrima', 'bi-database'],
                    ['Perdidas', 'bi-exclamation-triangle'],
                    ['Documentos', 'bi-file-earmark-text'],
                    ['Configuración', 'bi-gear'],
                    ['Reportes', 'bi-graph-up'],
                ]);
            } ?>
            <?php foreach ($items as $it): ?>
                <?php $url = 'index.php?action=admin&vista=' . urlencode($it[0]); ?>
                <a href="<?php echo $url; ?>"
                class="d-flex align-items-center gap-1 px-3 py-1 rounded text-decoration-none mb-1
                <?php echo ($vista === $it[0]) ? 'bg-marca text-white' : 'text-white-50 hover-bg' ?>">
                    <i class="bi <?php echo $it[1]; ?>"></i>
                    <span><?php echo $it[0]; ?></span>
                </a>
            <?php endforeach; ?>
            <div class="mt-auto pt-1 border-top border-secondary">
                <a href="#" id="btn-perfil-top" class="d-flex align-items-center gap-1 mb-1 text-white text-decoration-none">
                    <i class="bi bi-person-circle fs-5"></i>
                    <span><?php echo htmlspecialchars($usuario_nombre); ?></span>
                </a>
                <a href="index.php?action=logout" class="btn btn-outline-light btn-sm w-100">
                    <i class="bi bi-box-arrow-right me-1"></i>Salir
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="flex-grow-1 d-flex flex-column overflow-hidden main-area">

        <!-- Topbar -->
        <header class="topbar-admin border-bottom px-4 py-2 d-flex justify-content-between align-items-center flex-shrink-0">
            <div class="d-flex align-items-center gap-2">
                <button class="btn d-md-none p-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-label="Menú" style="font-size:1.5rem;line-height:1;border:none;background:none;color:#1e293b;">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="mb-0 fw-bold"><?php echo htmlspecialchars($vista); ?></h5>
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <!-- Desktop: badges individuales -->
                <div class="tasa-badge topbar-badge d-none d-md-flex" id="badge-usd">
                    <span style="font-weight:800;font-size:0.85rem;">$</span>
                    <span style="font-size:0.6rem;font-weight:600;text-transform:uppercase;">USD</span>
                    <span class="tasa-valor" style="font-weight:700;font-size:0.9rem;"><?php echo number_format($tasas['usd'], 2); ?></span>
                    <span style="font-size:0.65rem;">Bs</span>
                </div>
                <div class="tasa-badge-eur topbar-badge d-none d-md-flex" id="badge-eur">
                    <span style="font-weight:800;font-size:0.85rem;">€</span>
                    <span style="font-size:0.6rem;font-weight:600;text-transform:uppercase;">EUR</span>
                    <span class="tasa-valor" style="font-weight:700;font-size:0.9rem;"><?php echo number_format($tasas['eur'], 2); ?></span>
                    <span style="font-size:0.65rem;">Bs</span>
                </div>
                <!-- Mobile: badge combinado -->
                <div class="tasa-badge-mobile d-md-none">
                    <span id="badge-mobile-usd" style="font-weight:700;font-size:0.7rem;">$<?php echo number_format($tasas['usd'], 2); ?></span>
                    <span style="color:var(--color-muted);font-size:0.6rem;">/</span>
                    <span id="badge-mobile-eur" style="font-weight:700;font-size:0.7rem;">€<?php echo number_format($tasas['eur'], 2); ?></span>
                    <span style="color:var(--color-muted);font-size:0.6rem;">Bs</span>
                    <button class="btn p-0 ms-1" onclick="refrescarTasa()" style="font-size:0.65rem;line-height:1;border:none;background:none;color:var(--color-muted);" title="Actualizar">
                        <i class="bi bi-arrow-clockwise"></i>
                    </button>
                </div>
                <button id="btn-refresh-tasa" class="btn btn-sm btn-outline-secondary px-2 py-0" onclick="refrescarTasa()" title="Actualizar tasa">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
                <small class="text-muted d-none d-md-inline" id="tasa-timestamp" style="font-size:0.65rem;">
                    <?php if (!empty($tasas['_desactualizado'])): ?><i class="bi bi-exclamation-triangle text-warning" title="Dato desactualizado"></i><?php endif; ?>
                    <?php if (!empty($tasas['_estimado'])): ?><i class="bi bi-exclamation-circle text-danger" title="Valor estimado"></i><?php endif; ?>
                    <?php echo $tasas['fecha'] ?? ''; ?>
                </small>
            </div>
        </header>

        <!-- Page Content -->
        <div class="page-content flex-grow-1 overflow-auto p-4 d-flex flex-column">

            <div class="page-alerts">
            <?php if ($mensaje_exito): ?>
                <div id="alerta-exito" class="alert alert-success alerta-success fade show d-flex align-items-center">
                    <?php echo $mensaje_exito; ?>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" style="font-size:0.7rem;"></button>
                </div>
                <script>setTimeout(function(){var e=document.getElementById('alerta-exito');if(e){var btn=e.querySelector('.btn-close');if(btn)btn.click();}},3000);</script>
            <?php endif; ?>
            <?php if ($mensaje_error): ?>
                <div class="alert alert-danger alerta-error fade show d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-circle"></i> <?php echo $mensaje_error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" style="font-size:0.7rem;"></button>
                </div>
            <?php endif; ?>
            <?php if (!empty($precios_sincronizados)): ?>
                <div id="alerta-sync" class="alert alert-info alerta-info fade show d-flex align-items-center gap-2">
                    <i class="bi bi-arrow-repeat"></i> Precios y costos sincronizados con la tasa BCV: <strong>$1 = Bs. <?php echo number_format($tasa_cambio, 2); ?></strong>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" style="font-size:0.7rem;"></button>
                </div>
                <script>setTimeout(function(){var e=document.getElementById('alerta-sync');if(e){var btn=e.querySelector('.btn-close');if(btn)btn.click();}},5000);</script>
            <?php endif; ?>

            <script>if(window.location.search.match(/[?&](exito|error|info)=/)){var u=new URL(window.location);u.searchParams.delete('exito');u.searchParams.delete('error');u.searchParams.delete('info');window.history.replaceState({},document.title,u.pathname+u.search+u.hash);}</script>
            </div>

            <!-- ==================== MODULO: INICIO (DASHBOARD) ==================== -->
            <?php if ($vista === 'Inicio'): ?>
            <div class="page-section">

            <!-- Metric Cards -->
            <div class="row g-3 mb-4">
                <div class="col">
                    <div class="card metric-card h-100" style="background:#eef2ff;border:2px solid #b4bdf5;border-radius:var(--radio);">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="metric-icon metric-icon-blue"><i class="bi bi-box-seam fs-4"></i></div>
                            <div>
                                <div class="metric-label">Productos</div>
                                <div class="metric-value"><?php echo $total_productos; ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card metric-card h-100" style="background:#f0fdf4;border:2px solid #a7ecc3;border-radius:var(--radio);">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="metric-icon metric-icon-green"><i class="bi bi-currency-dollar fs-4"></i></div>
                            <div>
                                <div class="metric-label">Ventas Completadas</div>
                                <div class="metric-value" style="font-size:1.1rem;">Bs. <?php echo number_format($ventas_totales, 2); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card metric-card h-100" style="background:#fffbeb;border:2px solid #fde68a;border-radius:var(--radio);cursor:pointer;" onclick="window.location='index.php?action=admin&vista=Pedidos'">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="metric-icon" style="background:#fef3c7;color:#d97706;"><i class="bi bi-cash-stack fs-4"></i></div>
                            <div>
                                <div class="metric-label">Ventas de Hoy</div>
                                <div class="metric-value" style="font-size:1.3rem;">Bs. <?php echo number_format($ventas_hoy['total_sum'], 2); ?> <span style="font-size:0.8rem;color:var(--color-info);font-weight:400;">· <?php echo $ventas_hoy['total_orders']; ?> <?php echo $ventas_hoy['total_orders'] == 1 ? 'pedido' : 'pedidos'; ?></span></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card metric-card h-100" style="background:#f3e8ff;border:2px solid #c49df0;border-radius:var(--radio);">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="metric-icon" style="background:#e9d5ff;color:#9333ea;"><i class="bi bi-graph-up fs-4"></i></div>
                            <div>
                                <div class="metric-label">Rentabilidad</div>
                                <div class="metric-value" style="font-size:1.1rem;">Bs. <?php echo number_format($rentabilidad_total, 2); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card metric-card h-100" style="background:<?php echo $total_alertas > 0 ? '#fef2f2' : '#f8fafc'; ?>;border:2px solid <?php echo $total_alertas > 0 ? '#fdb8b8' : '#e2e8f0'; ?>;border-radius:var(--radio);">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="metric-icon <?php echo $total_alertas > 0 ? 'metric-icon-red' : 'metric-icon-gray'; ?>"><i class="bi bi-exclamation-triangle fs-4"></i></div>
                            <div>
                                <div class="metric-label">Alertas Stock</div>
                                <div class="metric-value" style="<?php echo $total_alertas > 0 ? 'color:var(--color-danger)' : 'color:var(--color-muted)'; ?>"><?php echo $total_alertas; ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Inventory + Top Products -->
            <div class="row g-3 mb-4">
                <div class="col-md-7">
                    <div class="card card-custom h-100">
                        <div class="card-custom-header">
                            <i class="bi bi-exclamation-circle" style="color:var(--color-danger);"></i>
                            Inventario Critico
                        </div>
                        <div class="card-body p-0">
                            <div class="d-flex gap-3 px-3 py-2 filter-bar-estado">
                                <span class="metric-sub d-flex align-items-center gap-1">
                                    <span style="width:8px;height:8px;border-radius:50%;background:var(--color-danger);display:inline-block;"></span>
                                    Productos (bajo stock)
                                </span>
                                <span class="metric-sub d-flex align-items-center gap-1">
                                    <span style="width:8px;height:8px;border-radius:50%;background:var(--color-warning);display:inline-block;"></span>
                                    Insumos (baja cantidad)
                                </span>
                            </div>
                            <?php if ($total_alertas > 0): ?>
                                <div class="list-scroll">
                                    <?php while($alertas_productos instanceof mysqli_result && ($p = mysqli_fetch_assoc($alertas_productos))): ?>
                                        <div class="list-item">
                                            <div class="list-item-label">
                                                <i class="bi bi-box" style="color:var(--color-muted);font-size:0.8rem;"></i>
                                                <span><?php echo htmlspecialchars($p['name']); ?></span>
                                            </div>
                                            <span class="badge" style="background:#fef2f2;color:var(--color-danger);font-size:0.75rem;font-weight:600;"><?php echo $p['stock']; ?>/<?php echo $p['min_stock']; ?> uds</span>
                                        </div>
                                    <?php endwhile; ?>
                                    <?php while($alertas_materia instanceof mysqli_result && ($m = mysqli_fetch_assoc($alertas_materia))): ?>
                                        <div class="list-item">
                                            <div class="list-item-label">
                                                <i class="bi bi-droplet" style="color:#3b82f6;font-size:0.8rem;"></i>
                                                <span><?php echo htmlspecialchars($m['name']); ?> <span class="metric-sub">(Insumo)</span></span>
                                            </div>
                                            <span class="badge" style="background:#fffbeb;color:var(--color-warning);font-size:0.75rem;font-weight:600;"><?php echo $m['quantity']; ?>/<?php echo $m['min_quantity']; ?> <?php echo htmlspecialchars($m['unit']); ?></span>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4" style="color:var(--color-muted);">
                                    <i class="bi bi-emoji-smile fs-2 d-block mb-2"></i>
                                    Todo el inventario esta saludable
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="card card-custom h-100">
                        <div class="card-custom-header">
                            <i class="bi bi-graph-up" style="color:var(--color-success);"></i>
                            Top Mas Vendidos
                        </div>
                        <div class="card-body p-0">
                            <?php
                            $rank = 0;
                            while($top_productos instanceof mysqli_result && ($top = mysqli_fetch_assoc($top_productos))):
                                $rank++;
                                $medalla = $rank . '.';
                            ?>
                                <div class="list-item">
                                    <div class="list-item-label">
                                        <span style="min-width:24px;color:var(--color-muted);font-weight:600;"><?php echo $medalla; ?></span>
                                        <span><?php echo htmlspecialchars($top['name']); ?></span>
                                    </div>
                                    <span class="fw-bold" style="color:var(--color-success);font-size:0.85rem;"><?php echo $top['total_sales']; ?> vendidos</span>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ultimos Pedidos -->
            <div class="row g-3 mb-4">
                <div class="col-md-12">
                    <div class="card card-custom h-100">
                        <div class="card-custom-header">
                            <i class="bi bi-receipt" style="color:#9333ea;"></i>
                            Ultimos Pedidos
                        </div>
                        <div class="card-body p-0" style="max-height:140px;overflow-y:auto;">
                            <?php while($ultimos_pedidos instanceof mysqli_result && ($u = mysqli_fetch_assoc($ultimos_pedidos))): ?>
                                <div class="list-item">
                                    <div class="list-item-label">
                                        <span style="font-weight:600;color:var(--color-muted);font-size:0.8rem;">#<?php echo $u['id']; ?></span>
                                        <span><?php echo htmlspecialchars($u['customer_name'] ?? 'Mostrador'); ?></span>
                                    </div>
                                    <span class="fw-bold list-item-value" style="color:var(--color-danger);">Bs. <?php echo number_format($u['total'], 2); ?></span>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div style="height:1rem;"></div>
            </div>

            <?php endif; ?>

            <!-- ==================== MODULO: REPORTES (TARJETAS PRINCIPALES) ==================== -->
            <?php if ($vista === 'Reportes' && !$reporte): ?>
            <div class="page-section">
            <div class="row g-3">
                <?php foreach ([
                    ['clientes', 'bi-people', 'R. Clientes', 'Compras, totales y frecuencia'],
                    ['bitacora', 'bi-clock-history', 'Bitácora', 'Últimos 500 eventos del sistema'],
                    ['iva', 'bi-receipt', 'R. IVA', 'Ventas gravadas, exentas e IVA por período'],
                    ['perdidas', 'bi-exclamation-triangle', 'R. Perdidas', 'Historial de productos perdidos o desechados'],
                ] as [$rk, $ri, $rt, $rd]): ?>
                <div class="col-md-6 col-lg-3">
                    <a href="?action=admin&vista=Reportes&reporte=<?php echo $rk; ?>" class="text-decoration-none text-dark">
                        <div class="card border h-100">
                            <div class="card-body text-center py-4">
                                <i class="bi <?php echo $ri; ?> fs-2 text-secondary"></i>
                                <h6 class="mt-2 mb-1 fw-bold"><?php echo $rt; ?></h6>
                                <p class="text-muted small mb-0"><?php echo $rd; ?></p>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
                <div class="col-12">
                    <a href="index.php?action=descargar-pdf&tipo=todos" target="_blank" class="btn btn-dark w-100 py-2">
                        <i class="bi bi-file-pdf me-2"></i> Descargar PDF Unificado (Clientes + Bitácora + IVA)
                    </a>
                </div>
            </div>
            <?php elseif ($vista !== 'Inicio' && ($datos || is_array($documentos_array))): ?>
            <?php
                $reporte_titulos = ['clientes' => 'Clientes', 'bitacora' => 'Bitácora', 'iva' => 'IVA', 'perdidas' => 'Perdidas'];
                $titulo_data = $reporte_titulos[$reporte] ?? $vista;
                $pdf_tipos = ['clientes' => 'R. Clientes', 'bitacora' => 'Bitácora', 'iva' => 'R. IVA', 'perdidas' => 'R. Perdidas'];
            ?>
            <div class="card card-custom">
                <div class="card-custom-header d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-bottom:1px solid var(--color-borde);">
                    <div class="d-flex align-items-center gap-3">
                        <h5 class="mb-0">Lista de <?php echo $titulo_data; ?></h5>
                        <?php if($vista !== 'Documentos'): ?>
                            <div class="input-group input-group-sm" style="width:250px">
                                <span class="input-group-text" style="background:#e8eaed;border-color:#a0a7b0;border-right:none;"><i class="bi bi-search text-muted" style="opacity:0.6;"></i></span>
                                <input type="text" id="buscador-productos" class="form-control form-control-sm" placeholder="Buscar..." style="background:#e8eaed;border-color:#a0a7b0;border-left:none;" onkeyup="filtrarTabla()">
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <?php if($reporte): ?>
                            <a href="?action=admin&vista=Reportes" class="btn btn-sm btn-outline-secondary">← Volver</a>
                            <?php foreach ($pdf_tipos as $rk => $rlabel): ?>
                                <a href="?action=admin&vista=Reportes&reporte=<?php echo $rk; ?>" class="btn btn-sm <?php echo $reporte === $rk ? 'btn-dark' : 'btn-outline-secondary'; ?>"><?php echo $rlabel; ?></a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php if($vista === 'Documentos'): ?>
                        <button class="btn btn-marca btn-sm" onclick="abrirModal('Documentos')"><i class="bi bi-upload"></i> Subir Archivo</button>
                        <a href="index.php?action=llenar-talonario&tipo=Factura" class="btn btn-outline-marca btn-sm"><i class="bi bi-plus-lg"></i> Nueva Factura</a>
                        <a href="index.php?action=llenar-talonario&tipo=Nota+de+Entrega" class="btn btn-outline-marca btn-sm"><i class="bi bi-plus-lg"></i> Nueva Nota de Entrega</a>
                    <?php elseif(in_array($vista, ['Productos', 'Categorias', 'Clientes', 'Proveedores', 'Pedidos', 'MateriaPrima', 'Perdidas', 'Personal'])): ?>
                        <?php if($vista === 'Categorias'): ?>
                            <a href="?action=admin&vista=Productos" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Volver a Productos</a>
                        <?php endif; ?>
                        <?php if(($vista !== 'Categorias' || $rol_usuario === 'admin') && !($rol_usuario === 'vendedor' && in_array($vista, ['Productos', 'Clientes']))): ?>
                        <button class="btn btn-marca btn-sm" onclick="abrirModal('<?php echo $vista; ?>')">
                            <i class="bi bi-plus-lg"></i> <?php echo match($vista) {
                                'Productos'   => 'Nuevo Producto',
                                'Categorias'  => 'Nueva Categoria',
                                'Clientes'    => 'Nuevo Cliente',
                                'Proveedores' => 'Nuevo Proveedor',
                                'Pedidos'     => 'Nuevo Pedido',
                                'MateriaPrima'=> 'Nuevo Insumo',
                                'Perdidas'    => 'Registrar Perdida',
                                'Personal'    => 'Nuevo Usuario',
                                default       => 'Nuevo Registro',
                            }; ?>
                        </button>
                        <?php endif; ?>
                        <?php if($vista === 'Productos' && $rol_usuario === 'admin'): ?>
                            <a href="?action=admin&vista=Categorias" class="btn btn-outline-marca btn-sm"><i class="bi bi-tags"></i> Categorias</a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if($reporte): ?>
                        <a href="index.php?action=descargar-pdf&tipo=<?php echo urlencode($pdf_tipos[$reporte]); ?>" class="btn btn-outline-dark btn-sm" target="_blank">
                            <i class="bi bi-file-pdf"></i> Descargar PDF
                        </a>
                    <?php endif; ?>
                    </div>
                </div>
                <div class="card-body p-0">
                    <?php if($vista === 'Documentos'): ?>
                    <div class="p-2 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2" style="background:#fff;">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <i class="bi bi-search text-muted"></i>
                            <input type="text" id="doc-search" class="form-control form-control-sm" placeholder="Buscar por nombre..." style="max-width:250px;" onkeyup="filtrarDocumentos()">
                            <span class="text-muted" style="font-size:0.8rem;">Desde:</span>
                            <input type="date" id="doc-date-from" class="form-control form-control-sm" style="max-width:160px;" onchange="filtrarDocumentos()">
                            <span class="text-muted" style="font-size:0.8rem;">Hasta:</span>
                            <input type="date" id="doc-date-to" class="form-control form-control-sm" style="max-width:160px;" onchange="filtrarDocumentos()">
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <span class="text-muted small me-2"><i class="bi bi-funnel me-1"></i>Filtrar:</span>
                            <button type="button" class="btn btn-sm btn-filtro-estado active" data-filtro="todos" onclick="filtrarTablaEstado('todos', this)">Todos</button>
                            <button type="button" class="btn btn-sm btn-filtro-estado" data-filtro="activos" onclick="filtrarTablaEstado('activos', this)">Activos</button>
                            <button type="button" class="btn btn-sm btn-filtro-estado" data-filtro="inactivos" onclick="filtrarTablaEstado('inactivos', this)">Inactivos</button>
                        </div>
                    </div>
                    <?php elseif(in_array($vista, ['Personal', 'Proveedores', 'Clientes', 'Productos', 'MateriaPrima', 'Categorias', 'Pedidos', 'Perdidas'])): ?>
                    <div class="p-2 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2 filter-bar-estado">
                        <div class="d-flex align-items-center gap-1">
                            <span class="text-muted small me-2"><i class="bi bi-funnel me-1"></i>Filtrar:</span>
                            <button type="button" class="btn btn-sm btn-filtro-estado active" data-filtro="todos" onclick="filtrarTablaEstado('todos', this)">Todos</button>
                            <button type="button" class="btn btn-sm btn-filtro-estado" data-filtro="activos" onclick="filtrarTablaEstado('activos', this)">Activos</button>
                            <button type="button" class="btn btn-sm btn-filtro-estado" data-filtro="inactivos" onclick="filtrarTablaEstado('inactivos', this)">Inactivos</button>
                        </div>
                        <div class="small text-muted" id="conteo-filtro-estado"></div>
                    </div>
                    <?php endif; ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 table-custom" id="tabla-datos">
                            <thead>
                                <tr>
                                    <!-- ==================== ENCABEZADOS DE TABLAS POR MODULO ==================== -->
                                    <?php if($vista === 'Documentos'): ?>
                                        <th>Archivo</th><th>Contacto</th><th>Tipo</th><th>Subido por</th><th>Estado</th><th>Fecha</th><th>Acciones</th>
                                    <?php elseif($vista === 'Productos'): ?>
                                        <th>Producto</th><th>Precio Venta</th><th>Rentabilidad</th><th>Stock</th><th>Estado</th><th>Acciones</th>
                                    <?php elseif($vista === 'Categorias'): ?>
                                        <th>Nombre</th><th>Descripcion</th><th>Productos</th><th>Orden</th><th>Estado</th><th>Fecha</th><th>Acciones</th>
                                    <?php elseif($vista === 'Clientes'): ?>
                                        <th>Cliente / Cédula</th><th>Telefono</th><th>Correo</th><th>Categoria</th><th>Direccion</th><th>Estado</th><th>Fecha</th><th>Acciones</th>
                                    <?php elseif($vista === 'Proveedores'): ?>
                                        <th>Proveedor / Cédula</th><th>Teléfono</th><th>Correo</th><th>Dirección</th><th>Estado</th><th>Fecha</th><th>Acciones</th>
                                    <?php elseif($vista === 'Pedidos'): ?>
                                        <th>ID</th><th>Cliente</th><th>Items</th><th>Total</th><th>Entrega</th><th>Estado</th><th>Fecha</th><th>Acciones</th>
                                    <?php elseif($vista === 'Perdidas'): ?>
                                        <th>Producto</th><th>Cantidad</th><th>Costo Pérdida</th><th>Motivo</th><th>Estado</th><th>Fecha</th><th>Acciones</th>
                                    <?php elseif($vista === 'MateriaPrima'): ?>
                                        <th>ID</th><th>Insumo</th><th>Stock / Mínimo</th><th>Proveedor</th><th>Estado</th><th>Fecha</th><th>Acciones</th>
                                    <?php elseif($vista === 'Personal'): ?>
                                        <th>ID</th><th>Personal / Cédula</th><th>Teléfono</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Fecha</th><th>Acciones</th>
                                    <?php elseif($reporte === 'clientes'): ?>
                                        <th>Cliente</th><th>Teléfono</th><th>Correo</th><th>Pedidos</th><th>Total Gastado</th><th>Ticket Prom.</th><th>Última Compra</th>
                                    <?php elseif($reporte === 'bitacora'): ?>
                                        <th>Fecha</th><th>Acción</th><th>Descripción</th><th>Usuario</th>
                                    <?php elseif($reporte === 'iva'): ?>
                                        <th>Período</th><th>Pedidos</th><th>Ventas Gravadas</th><th>IVA Generado</th><th>Ventas Exentas</th><th>Total Facturado</th>
                                    <?php elseif($reporte === 'perdidas'): ?>
                                        <th>Producto</th><th>Cantidad</th><th>Costo Pérdida</th><th>Motivo</th><th>Fecha</th>
                                    <?php else: ?>
                                        <th>Detalle</th><th>Informacion</th><th>Acciones</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- ==================== MODULO: TABLA DE DOCUMENTOS ==================== -->
                                <?php if($vista === 'Documentos'): ?>
                                    <?php if (is_array($documentos_array) && count($documentos_array) > 0): ?>
                                        <?php foreach((array)$documentos_array as $row): ?>
                                            <?php
                                            $doc_tipo = $row['type'] ?? 'Otro';
                                            $icono_doc = $doc_tipo === 'Factura' ? 'bi-file-earmark-pdf' : ($doc_tipo === 'Nota de Entrega' ? 'bi-file-earmark-text' : 'bi-file-earmark');
                                            $doc_path = ($row['doc_tipo'] === 'Generado') ? 'public/uploads/facturas_generadas/' : 'public/uploads/documentos/';
                                            $has_file = !empty($row['stored_file']);
                                            ?>
                                        <tr class="doc-row <?php echo (($row['status'] ?? '') === 'Inactivo') ? 'table-light' : ''; ?>" data-estado="<?php echo htmlspecialchars($row['status'] ?? 'Activo'); ?>">
                                            <td><?php if ($has_file): ?><a href="<?php echo $doc_path . $row['stored_file']; ?>" target="_blank" class="text-decoration-none fw-bold" style="color:var(--color-danger);"><i class="bi <?php echo $icono_doc; ?> me-1"></i> <?php echo htmlspecialchars($row['file_name']); ?></a><?php else: ?><span class="text-decoration-none fw-bold" style="color:var(--color-danger);"><i class="bi <?php echo $icono_doc; ?> me-1"></i> <?php echo htmlspecialchars($row['file_name']); ?></span><?php endif; ?></td>
                                            <td><?php echo htmlspecialchars($row['contact_name'] ?? '—'); ?></td>
                                            <td><span class="badge bg-light text-dark"><?php echo htmlspecialchars($doc_tipo); ?></span></td>
                                            <td class="metric-sub"><?php echo htmlspecialchars($row['user_name'] ?? '—'); ?></td>
                                            <td><?php echo renderBadgeEstado($row['status'] ?? 'Activo'); ?></td>
                                            <td class="metric-sub doc-fecha" style="white-space:nowrap;"><?php echo date('d/m/Y H:i', strtotime($row['uploaded_at'])); ?></td>
                                            <td>
                                                <div class="d-inline-flex gap-1 align-items-center">
                                                    <?php if ($has_file): ?>
                                                        <a href="<?php echo $doc_path . $row['stored_file']; ?>" target="_blank" class="btn-action btn-action-factura" title="Ver o Descargar Archivo"><i class="bi bi-eye"></i></a>
                                                    <?php endif; ?>
                                                    <?php if (($row['doc_tipo'] ?? '') !== 'Subido'): ?>
                                                        <a href="index.php?action=llenar-talonario&tipo=<?php echo urlencode($row['type']); ?>&id_documento=<?php echo $row['id']; ?>" class="btn-action btn-action-edit" title="Editar Talonario"><i class="bi bi-pencil-square"></i></a>
                                                    <?php endif; ?>
                                                    <?php echo renderAccionEstado('Documentos', intval($row['id']), ($row['status'] ?? 'Activo') === 'Inactivo', 'eliminar_documento', '¿Desactivar este documento? Quedará inactivo en la lista y podrás reactivarlo cuando lo necesites.'); ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="7" class="text-center text-muted py-3">No hay documentos.</td></tr>
                                    <?php endif; ?>
                                <?php elseif ($datos instanceof mysqli_result && mysqli_num_rows($datos) > 0): ?>
                                    <?php while($row = mysqli_fetch_assoc($datos)): ?>
                                    <tr data-estado="<?php echo htmlspecialchars($row['status'] ?? 'Activo'); ?>" class="<?php echo (($row['status'] ?? '') === 'Inactivo') ? 'table-light' : ''; ?>">
                                    <!-- ==================== MODULO: TABLA DE PRODUCTOS ==================== -->
                                    <?php if($vista === 'Productos'):
                                            $min = intval($row['min_stock']);
                                            $stock_val = intval($row['stock']);
                                            $cl_stock = ($stock_val <= 0 || $stock_val <= $min) ? 'stock-danger' : (($stock_val < $min * 1.10) ? 'stock-warning' : 'stock-ok');
                                            $img_src = ($row['image'] && $row['image'] !== 'placeholder.png') ? 'public/uploads/productos/'.$row['image'] : 'public/img/masa-tequenos.png';
                                            $ganancia = $row['price'] - $row['cost'];
                                            $cl_ganancia = ($ganancia > 0) ? 'text-success' : 'text-danger';
                                            $aplica_iva_row = intval($row['tax_applicable'] ?? 0);
                                            $tiene_iva = $aplica_iva_row > 0 && $tasa_iva > 0;
                                            $precio_total_iva = $tiene_iva ? $row['price'] * (1 + $tasa_iva / 100) : $row['price'];
                                            $margen_pct = $row['price'] > 0 ? round($ganancia / $row['price'] * 100, 1) : 0;
                                            $ganancia_usd = $tasa_cambio > 0 ? $ganancia / $tasa_cambio : 0;
                                        ?>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <img src="<?php echo $img_src; ?>" style="width:40px;height:40px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;flex-shrink:0;" onerror="this.src='public/img/logo-circular.webp'">
                                                    <div style="min-width:0;">
                                                        <div class="d-flex align-items-center gap-1">
                                                            <span class="fw-bold text-dark text-truncate" style="font-size:0.88rem;"><?php echo htmlspecialchars($row['name']); ?></span>
                                                            <?php if(!empty($row['code'])): ?>
                                                                <span class="text-muted" style="font-size:0.8rem;">/</span>
                                                                <code style="font-size:0.72rem;color:#d946ef;background:#fdf4ff;padding:1px 6px;border-radius:4px;border:1px solid #f5d0fe;font-weight:600;"><?php echo htmlspecialchars($row['code']); ?></code>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-1 flex-wrap" style="font-size:0.72rem;margin-top:2px;">
                                                            <span class="text-muted fw-semibold"><?php echo htmlspecialchars($row['category_name'] ?? 'Sin categoría'); ?></span>
                                                            <?php if(!empty($row['weight'])): ?>
                                                                <span class="text-muted">·</span>
                                                                <span class="text-muted"><?php echo htmlspecialchars($row['weight']); ?></span>
                                                            <?php endif; ?>
                                                            <span class="text-muted">·</span>
                                                            <span class="badge <?php echo ($row['type'] ?? 'Elaboracion') === 'Sin elaboracion' ? 'badge-tipo-sinelab' : 'badge-tipo-elab'; ?>" style="font-size:0.7rem;padding:2px 8px;border-radius:12px;">
                                                                <?php echo ($row['type'] ?? 'Elaboracion') === 'Sin elaboracion' ? 'Sin elab.' : 'Elaboración'; ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark" style="font-size:0.88rem;">Bs. <?php echo number_format($precio_total_iva, 2); ?></div>
                                                <div class="d-flex align-items-center gap-1" style="font-size:0.72rem;color:var(--color-info);">
                                                    <span>$<?php echo number_format($row['price_usd'] ?? 0, 2); ?></span>
                                                    <?php if ($tiene_iva): ?>
                                                        <span class="badge bg-secondary-subtle text-secondary border" style="font-size:0.6rem;padding:1px 4px;">+IVA</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-bold <?php echo $ganancia >= 0 ? 'ganancia-positiva' : 'ganancia-negativa'; ?>" style="font-size:0.85rem;">
                                                    <?php echo $ganancia >= 0 ? '+' : ''; ?>Bs. <?php echo number_format($ganancia, 2); ?>
                                                    <span class="text-muted fw-normal" style="font-size:0.72rem;">(<?php echo $margen_pct; ?>%)</span>
                                                </div>
                                                <div class="text-muted" style="font-size:0.7rem;">Costo: Bs. <?php echo number_format($row['cost'], 2); ?></div>
                                            </td>
                                            <td>
                                                <span class="<?php echo $cl_stock; ?>"><?php echo $row['stock']; ?> uds</span>
                                                <div class="text-muted" style="font-size:0.7rem;margin-top:2px;">Mín: <?php echo $row['min_stock']; ?></div>
                                            </td>
                                            <td><?php echo renderBadgeEstado($row['status'] ?? 'Disponible', 'Disponible'); ?></td>
                                        <!-- ==================== MODULO: TABLA DE CATEGORIAS ==================== -->
                                        <?php elseif($vista === 'Categorias'): ?>
                                            <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($row['description'] ?? ''); ?></td>
                                            <td><span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25" style="font-size:0.75rem;"><?php echo intval($row['total_products'] ?? 0); ?> <?php echo intval($row['total_products'] ?? 0) === 1 ? 'producto' : 'productos'; ?></span></td>
                                            <td><span class="badge bg-light text-secondary border font-monospace">#<?php echo intval($row['sort_order'] ?? 0); ?></span></td>
                                            <td><?php echo renderBadgeEstado($row['status'] ?? 'Activo'); ?></td>
                                            <td class="metric-sub" style="white-space:nowrap;"><?php echo !empty($row['created_at']) ? date('d/m/Y', strtotime($row['created_at'])) : '—'; ?></td>
                                        <!-- ==================== MODULO: TABLA DE CLIENTES ==================== -->
                                        <?php elseif($vista === 'Clientes'): ?>
                                            <td>
                                                <strong><?php echo htmlspecialchars($row['name']); ?></strong>
                                                <?php if(!empty($row['id_number'])): ?>
                                                    <br><span class="badge bg-light text-secondary border font-monospace" style="font-size:0.75rem;"><i class="bi bi-person-vcard me-1"></i><?php echo htmlspecialchars($row['id_number']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                                            <td><span class="badge bg-light text-dark"><?php echo htmlspecialchars($row['category'] ?? 'Regular'); ?></span></td>
                                            <td><?php echo htmlspecialchars($row['address']); ?></td>
                                            <td><?php echo renderBadgeEstado($row['status'] ?? 'Activo'); ?></td>
                                            <td class="metric-sub" style="white-space:nowrap;"><?php echo !empty($row['created_at']) ? date('d/m/Y', strtotime($row['created_at'])) : '—'; ?></td>
                                        <!-- ==================== MODULO: TABLA DE PROVEEDORES ==================== -->
                                        <?php elseif($vista === 'Proveedores'): ?>
                                            <td>
                                                <strong><?php echo htmlspecialchars($row['name']); ?></strong>
                                                <?php if(!empty($row['id_number'])): ?>
                                                    <br><span class="badge bg-light text-secondary border font-monospace" style="font-size:0.75rem;"><i class="bi bi-person-vcard me-1"></i><?php echo htmlspecialchars($row['id_number']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                                            <td><?php echo htmlspecialchars($row['address']); ?></td>
                                            <td><?php echo renderBadgeEstado($row['status'] ?? 'Activo'); ?></td>
                                            <td class="metric-sub" style="white-space:nowrap;"><?php echo !empty($row['created_at']) ? date('d/m/Y', strtotime($row['created_at'])) : '—'; ?></td>
                                        <!-- ==================== MODULO: TABLA DE PEDIDOS ==================== -->
                                        <?php elseif($vista === 'Pedidos'):
                                            $est_cl = match($row['status']) {
                                                'Completado' => 'estado-completado',
                                                'Cancelado' => 'estado-cancelado',
                                                'Inactivo' => 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25',
                                                default => 'estado-default',
                                            };
                                        ?>
                                            <td>#<?php echo $row['id']; ?></td>
                                            <td><strong><?php echo htmlspecialchars($row['customer_name'] ?? 'Mostrador'); ?></strong></td>
                                            <td class="metric-sub"><?php echo htmlspecialchars($row['items'] ?? ''); ?></td>
                                            <td>Bs. <?php echo number_format($row['total'], 2); ?></td>
                                            <td><span class="badge bg-light text-dark"><?php echo htmlspecialchars($row['delivery_type'] ?? 'Local'); ?></span></td>
                                            <td><span class="badge <?php echo $est_cl; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                                            <td class="metric-sub" style="white-space:nowrap;"><?php echo date('d/m/Y H:i', strtotime($row['order_date'])); ?></td>
                                        <!-- ==================== MODULO: TABLA DE PERDIDAS ==================== -->
                                        <?php elseif($vista === 'Perdidas'):
                                            $costo_p_bs = floatval($row['quantity']) * floatval($row['product_cost'] ?? 0);
                                            $costo_p_usd = $tasa_cambio > 0 ? ($costo_p_bs / $tasa_cambio) : 0;
                                        ?>
                                            <td>
                                                <strong><?php echo htmlspecialchars($row['product_name']); ?></strong>
                                                <?php if(!empty($row['product_code'])): ?>
                                                    <span class="text-muted mx-1">/</span>
                                                    <code style="font-size:0.7rem;color:#d946ef;background:#fdf4ff;padding:1px 5px;border-radius:4px;border:1px solid #f5d0fe;"><?php echo htmlspecialchars($row['product_code']); ?></code>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25"><?php echo intval($row['quantity']); ?> uds</span></td>
                                            <td>
                                                <div class="fw-bold text-danger" style="font-size:0.85rem;">-Bs. <?php echo number_format($costo_p_bs, 2); ?></div>
                                                <div style="font-size:0.7rem;color:var(--color-info);">-$<?php echo number_format($costo_p_usd, 2); ?></div>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['reason']); ?></td>
                                            <td><?php echo renderBadgeEstado($row['status'] ?? 'Disponible'); ?></td>
                                            <td class="metric-sub" style="white-space:nowrap;"><?php echo date('d/m/Y', strtotime($row['recorded_at'])); ?></td>
                                        <!-- ==================== MODULO: TABLA DE MATERIA PRIMA ==================== -->
                                        <?php elseif($vista === 'MateriaPrima'):
                                            $cant_mp = floatval($row['quantity']);
                                            $min_mp = floatval($row['min_quantity'] ?? 5);
                                            $cl_mp = ($cant_mp <= 0 || $cant_mp <= $min_mp) ? 'stock-danger' : (($cant_mp < $min_mp * 1.15) ? 'stock-warning' : 'stock-ok');
                                        ?>
                                            <td>#<?php echo $row['id']; ?></td>
                                            <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                            <td>
                                                <span class="<?php echo $cl_mp; ?>"><?php echo $row['quantity'] . ' ' . htmlspecialchars($row['unit']); ?></span>
                                                <div class="text-muted" style="font-size:0.7rem;margin-top:2px;">Mín: <?php echo $row['min_quantity'] . ' ' . htmlspecialchars($row['unit']); ?></div>
                                            </td>
                                            <td><?php echo !empty($row['supplier_name']) ? '<span class="badge bg-light text-dark border">' . htmlspecialchars($row['supplier_name']) . (!empty($row['supplier_id_number']) ? ' <small class="text-muted font-monospace">(' . htmlspecialchars($row['supplier_id_number']) . ')</small>' : '') . '</span>' : '<span class="text-muted" style="font-size:0.8rem;">Sin proveedor</span>'; ?></td>
                                            <td><?php echo renderBadgeEstado($row['status'] ?? 'Disponible', 'Disponible'); ?></td>
                                            <td class="metric-sub" style="white-space:nowrap;"><?php echo !empty($row['created_at']) ? date('d/m/Y', strtotime($row['created_at'])) : (!empty($row['updated_at']) ? date('d/m/Y', strtotime($row['updated_at'])) : '—'); ?></td>
                                        <!-- ==================== MODULO: TABLA DE PERSONAL ==================== -->
                                        <?php elseif($vista === 'Personal'):
                                            $badge_rol_cl = match($row['role']) {
                                                'admin' => 'bg-marca text-white',
                                                'trabajador' => 'bg-primary text-white',
                                                'vendedor' => 'bg-success text-white',
                                                default => 'bg-secondary text-white',
                                            };
                                        ?>
                                            <td>#<?php echo $row['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($row['name']); ?></strong>
                                                <?php if(!empty($row['id_number'])): ?>
                                                    <br><span class="badge bg-light text-secondary border font-monospace" style="font-size:0.75rem;"><i class="bi bi-person-vcard me-1"></i><?php echo htmlspecialchars($row['id_number']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo !empty($row['phone']) ? htmlspecialchars($row['phone']) : '<span class="text-muted" style="font-size:0.8rem;">-</span>'; ?></td>
                                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                                            <td><span class="badge <?php echo $badge_rol_cl; ?>"><?php echo htmlspecialchars(strtoupper($row['role'])); ?></span></td>
                                            <td><?php echo renderBadgeEstado($row['status'] ?? 'Activo'); ?></td>
                                            <td class="metric-sub" style="white-space:nowrap;"><?php echo !empty($row['registered_at']) ? date('d/m/Y', strtotime($row['registered_at'])) : '—'; ?></td>
                                        <!-- ==================== MODULO: TABLAS DE REPORTES (CLIENTES, BITACORA, IVA, PERDIDAS) ==================== -->
                                        <?php elseif($reporte === 'clientes'): ?>
                                            <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($row['phone'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($row['email'] ?? ''); ?></td>
                                            <td><?php echo $row['total_orders']; ?></td>
                                            <td class="fw-bold">Bs. <?php echo number_format($row['total_spent'], 2); ?></td>
                                            <td>Bs. <?php echo number_format($row['avg_ticket'], 2); ?></td>
                                            <td><?php echo $row['last_purchase'] ? date('d/m/Y', strtotime($row['last_purchase'])) : 'N/A'; ?></td>
                                        <?php elseif($reporte === 'bitacora'): ?>
                                            <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                            <td><strong><?php echo htmlspecialchars($row['action']); ?></strong></td>
                                            <td style="max-width:300px;white-space:normal;"><?php echo htmlspecialchars($row['description'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($row['user_name'] ?? 'Sistema'); ?></td>
                                        <?php elseif($reporte === 'iva'): ?>
                                            <td><strong><?php echo htmlspecialchars($row['month_period']); ?></strong></td>
                                            <td><?php echo $row['order_count']; ?></td>
                                            <td>Bs. <?php echo number_format($row['taxed_sales'], 2); ?></td>
                                            <td>Bs. <?php echo number_format($row['tax_generated'], 2); ?></td>
                                            <td>Bs. <?php echo number_format($row['exempt_sales'], 2); ?></td>
                                            <td class="fw-bold">Bs. <?php echo number_format($row['total'], 2); ?></td>
                                        <?php elseif($reporte === 'perdidas'): ?>
                                            <td><strong><?php echo htmlspecialchars($row['product_name']); ?></strong></td>
                                            <td><?php echo intval($row['quantity']); ?> uds</td>
                                            <td class="fw-bold">-Bs. <?php echo number_format($row['total_cost'] ?? 0, 2); ?></td>
                                            <td><?php echo htmlspecialchars($row['reason']); ?></td>
                                            <td class="text-muted"><?php echo htmlspecialchars($row['date_fmt']); ?></td>
                                        <?php endif; ?>

                                        <?php if($vista === 'Perdidas'): ?>
                                        <td>
                                            <div class="d-inline-flex gap-1 align-items-center">
                                                <button onclick='editarRegistro(<?php echo json_encode($row); ?>, "Perdidas")' class="btn-action btn-action-edit" title="Editar"><i class="bi bi-pencil-square"></i></button>
                                                <?php echo renderAccionEstado('Perdidas', intval($row['id']), ($row['status'] ?? 'Disponible') === 'Inactivo', 'eliminar_perdida', '¿Desactivar este registro de pérdida? Se devolverán las unidades al stock del producto y podrás reactivarlo cuando lo necesites.'); ?>
                                            </div>
                                        </td>
                                        <?php elseif(!$reporte): ?>
                                        <td>
                                            <?php if ($rol_usuario === 'vendedor' && in_array($vista, ['Productos', 'Clientes'])): ?>
                                            <?php else: ?>
                                                <div class="d-inline-flex gap-1 align-items-center">
                                                    <?php $es_inactivo_row = (isset($row['status']) && $row['status'] === 'Inactivo'); ?>
                                                    <?php if (array_key_exists('status', $row) && $rol_usuario !== 'vendedor' && $vista === 'Productos' && !$es_inactivo_row): ?>
                                                    <form method="POST" style="display:inline" title="Cambiar Disponibilidad" onsubmit="return confirmarToggle(event)">
                                                        <input type="hidden" name="accion" value="toggle_estado_producto">
                                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                        <input type="hidden" name="estado_actual" value="<?php echo htmlspecialchars($row['status']); ?>">
                                                        <button type="submit" class="btn-action <?php echo $row['status'] === 'Disponible' ? 'btn-action-toggle-on' : 'btn-action-toggle-off'; ?>">
                                                            <i class="bi bi-<?php echo $row['status'] === 'Disponible' ? 'toggle-on' : 'toggle-off'; ?>"></i>
                                                        </button>
                                                    </form>
                                                    <?php endif; ?>
                                                    <?php if(in_array($vista, ['Personal', 'Proveedores'])): ?>
                                                    <button type="button" onclick='verDatosPago(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8'); ?>, "<?php echo $vista; ?>")' class="btn-action btn-action-pago" title="Ver Datos de Pago y Bancarios">
                                                        <i class="bi bi-credit-card-2-front"></i>
                                                    </button>
                                                    <?php endif; ?>
                                                    <?php if($vista === 'Pedidos'): ?>
                                                    <a href="index.php?action=llenar-talonario&tipo=Factura&id_pedido=<?php echo $row['id']; ?>" class="btn-action btn-action-factura" title="Generar Factura de este pedido">
                                                        <i class="bi bi-file-earmark-text"></i>
                                                    </a>
                                                    <a href="index.php?action=llenar-talonario&tipo=Nota+de+Entrega&id_pedido=<?php echo $row['id']; ?>" class="btn-action btn-action-nota" title="Generar Nota de Entrega de este pedido">
                                                        <i class="bi bi-journal-text"></i>
                                                    </a>
                                                    <?php endif; ?>
                                                    <button onclick='editarRegistro(<?php echo json_encode($row); ?>, "<?php echo htmlspecialchars($vista, ENT_QUOTES); ?>")' class="btn-action btn-action-edit" title="Editar"><i class="bi bi-pencil-square"></i></button>
                                                    <?php echo renderAccionEstado($vista, intval($row['id']), $es_inactivo_row); ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                    <?php endwhile; ?>

                                <?php else: ?>
                                    <tr><td colspan="15" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>No hay datos registrados en esta seccion.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!-- ==================== MODULO: CONFIGURACION DEL SISTEMA ==================== -->
            <?php elseif ($vista === 'Configuración' || $vista === 'Configuracion'): ?>
            <div class="page-section">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0 fw-bold">Configuración del Sistema</h5>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" id="form-configuracion">
                            <input type="hidden" name="accion" value="guardar_config">
                            <div class="row g-4">
                                <div class="col-md-5">
                                    <h6 class="fw-bold text-uppercase text-muted small mb-3">Impuestos</h6>
                                    <label class="form-label fw-bold">Tasa de IVA (%)</label>
                                    <div class="input-group">
                                        <input type="number" name="tasa_iva" class="form-control" value="<?php echo (float)$tasa_iva > 0 ? $tasa_iva : ''; ?>" step="0.01" min="0" max="100" placeholder="Ej: 16" required>
                                        <span class="input-group-text">%</span>
                                    </div>
                                    <div class="form-text text-muted">Porcentaje de IVA vigente. Debes configurarlo manualmente según la tasa del SENIAT.</div>
                                </div>

                                <div class="col-md-7 border-start-md">
                                    <h6 class="fw-bold text-uppercase text-muted small mb-3">Redes Sociales y Contacto</h6>
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <label class="form-label fw-bold"><i class="bi bi-whatsapp text-success me-1"></i> WhatsApp</label>
                                            <input type="text" name="social_whatsapp" class="form-control" value="<?php echo htmlspecialchars($redes['social_whatsapp'] ?? ''); ?>">
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label fw-bold"><i class="bi bi-instagram text-danger me-1"></i> Instagram</label>
                                            <input type="url" name="social_instagram" class="form-control" value="<?php echo htmlspecialchars($redes['social_instagram'] ?? ''); ?>">
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label fw-bold"><i class="bi bi-facebook text-primary me-1"></i> Facebook</label>
                                            <input type="url" name="social_facebook" class="form-control" value="<?php echo htmlspecialchars($redes['social_facebook'] ?? ''); ?>">
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label fw-bold"><i class="bi bi-tiktok text-dark me-1"></i> TikTok</label>
                                            <input type="url" name="social_tiktok" class="form-control" value="<?php echo htmlspecialchars($redes['social_tiktok'] ?? ''); ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 pt-2 border-top">
                                    <button type="submit" class="btn btn-marca px-4">
                                        <i class="bi bi-save me-1"></i> Guardar Configuración
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php elseif ($vista !== 'Inicio' && !$datos && $documentos_array === null): ?>
                <div class="text-center py-5 text-muted"><i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>Selecciona una seccion del menu.</div>
            <?php endif; ?>

        </div>
    </main>
</div>

<!-- MODAL UNICO PARA CRUD -->
<div id="modal-crud" class="modal">
    <div class="modal-contenido">
        <div class="modal-header">
            <h2 id="modal-titulo">Nuevo Registro</h2>
            <button type="button" class="modal-close btn-cerrar-modal">&times;</button>
        </div>
        <form id="form-crud" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="accion" id="f-accion">
            <input type="hidden" name="id" id="f-id">
            <input type="hidden" name="modulo" id="f-modulo">

            <div id="campos-dinamicos"></div>

            <div class="botones-modal">
                <button type="button" class="btn-secundario btn-cerrar-modal">Cancelar</button>
                <button type="submit" class="btn-primario">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL CONFIRMACION -->
<div id="modal-confirmacion" class="modal">
    <div class="modal-contenido" style="max-width:400px;">
        <div class="modal-header">
            <h2>Confirmar</h2>
            <button type="button" class="btn-cerrar-confirmacion" style="background:none;border:none;font-size:1.2rem;line-height:1;cursor:pointer;color:#64748b;padding:2px 6px;">&times;</button>
        </div>
        <div class="campo-form">
            <p id="confirmacion-mensaje" style="font-size:0.9rem;color:#334155;margin:0.5rem 0;"></p>
        </div>
        <div class="botones-modal">
            <button type="button" class="btn-secundario btn-cerrar-confirmacion" style="flex:1;">Cancelar</button>
            <button type="button" id="btn-confirmar-aceptar" class="btn-primario" style="flex:1;">Aceptar</button>
        </div>
    </div>
</div>

<!-- MODAL CONFIRMACION DE CONTRASEÑA -->
<div id="modal-clave-seguridad" class="modal" style="z-index: 2200;">
    <div class="modal-contenido" style="max-width:380px;">
        <div class="modal-header">
            <h2>Confirmar con Contraseña</h2>
            <button type="button" class="modal-close btn-cerrar-clave">&times;</button>
        </div>
        <form id="form-clave-confirmacion" onsubmit="validarClaveConfirmacion(event)">
            <div class="campo-form" style="margin:0.5rem 0 1rem 0;">
                <p id="texto-clave-seguridad" style="font-size:0.85rem;color:#475569;margin-bottom:0.75rem;line-height:1.4;">
                    Por seguridad, ingresa tu contraseña de usuario para autorizar esta operación:
                </p>
                <div style="position:relative;">
                    <input type="password" id="input-clave-seguridad" placeholder="Contraseña de usuario" required
                        style="width:100%;padding-right:36px;box-sizing:border-box;">
                    <button type="button" id="btn-toggle-ver-clave" title="Mostrar/Ocultar contraseña"
                        style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;color:#64748b;cursor:pointer;padding:2px 4px;font-size:0.9rem;">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <div id="error-clave-mensaje" style="display:none;color:#dc3545;font-size:0.8rem;margin-top:6px;font-weight:600;">
                    <i class="bi bi-exclamation-circle-fill me-1"></i> <span id="error-clave-texto">Contraseña incorrecta.</span>
                </div>
            </div>
            <div class="botones-modal">
                <button type="button" class="btn-secundario btn-cerrar-clave" style="flex:1;">Cancelar</button>
                <button type="submit" id="btn-confirmar-clave" class="btn-primario" style="flex:1;">
                    <span id="btn-clave-texto">Confirmar</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL VER DATOS DE PAGO Y BANCARIOS -->
<div id="modal-ver-pago" class="modal" style="z-index: 2150;">
    <div class="modal-contenido" style="max-width: 480px;">
        <div class="modal-header pb-2 border-bottom">
            <h2 class="d-flex align-items-center gap-2 mb-0" style="font-size: 1.05rem;">
                <i class="bi bi-credit-card-2-front text-primary"></i> Datos de Pago y Bancarios
            </h2>
            <button type="button" class="modal-close btn-cerrar-ver-pago">&times;</button>
        </div>
        <div class="p-2" id="ver-pago-cuerpo">
            <!-- Se llena dinámicamente -->
        </div>
        <div class="botones-modal mt-3 pt-2 border-top">
            <button type="button" class="btn-secundario btn-cerrar-ver-pago" style="flex:1;">Cerrar</button>
        </div>
    </div>
</div>

<script src="public/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
<?php
// === Datos pre-computados para JS (evita PHP inline en funciones) ===

// Tasas y config
$iva_label = $tasa_iva > 0 ? $tasa_iva . '%' : '0% (config. en Ajustes)';
$doc_reload = ($vista === 'Documentos');

// Categorías (options HTML)
$cat_opts = '<option value="" disabled selected>Seleccionar</option>';
$cat_res = Database::query("SELECT id, name FROM categories WHERE status != 'Inactivo' ORDER BY id ASC");
$cats_r = Database::getResult($cat_res);
while ($c = mysqli_fetch_assoc($cats_r)) {
    $cat_opts .= '<option value="' . $c['id'] . '">' . htmlspecialchars($c['name'], ENT_QUOTES) . '</option>';
}

// Clientes para Pedidos (options HTML, Regular y Negocio)
$cs_res = Database::query("SELECT id, name, category FROM contacts WHERE type='Cliente' AND status!='Inactivo' ORDER BY category, name");
$cs_data = Database::fetchAll($cs_res);
$clientes_reg = '';
$clientes_neg = '';
foreach ($cs_data as $c) {
    $opt = '<option value="' . $c['id'] . '">' . htmlspecialchars($c['name']) . '</option>';
    if (($c['category'] ?? 'Regular') === 'Negocio') {
        $clientes_neg .= $opt;
    } else {
        $clientes_reg .= $opt;
    }
}

// Productos disponibles para Pedido (options HTML)
$prod_ped_res = Database::query("SELECT id, name, price, type, tax_applicable, stock, code FROM products WHERE status = 'Disponible' AND stock > 0 ORDER BY name");
$prod_ped_r = Database::getResult($prod_ped_res);
$prod_pedido_opts = '';
while ($p = mysqli_fetch_assoc($prod_ped_r)) {
    $prod_pedido_opts .= '<option value="' . $p['id'] . '" data-precio="' . $p['price'] . '" data-tipo="' . ($p['type'] ?? 'Elaboracion') . '" data-aplica-iva="' . intval($p['tax_applicable'] ?? 0) . '" data-stock="' . intval($p['stock']) . '" data-codigo="' . htmlspecialchars($p['code'] ?? '') . '">' . htmlspecialchars($p['name']) . '</option>';
}

// Productos para Pérdidas (options HTML)
$prod_perd_res = Database::query("SELECT id, name, stock FROM products WHERE status != 'Inactivo' ORDER BY name");
$prod_perd_r = Database::getResult($prod_perd_res);
$prod_perdida_opts = '';
while ($po = mysqli_fetch_assoc($prod_perd_r)) {
    $prod_perdida_opts .= '<option value="' . $po['id'] . '">' . htmlspecialchars($po['name']) . ' (Stock: ' . intval($po['stock']) . ')</option>';
}

// Contactos para Documentos (options HTML)
$cont_doc_res = Database::query("SELECT id, name, type, id_number FROM contacts WHERE status != 'Inactivo' ORDER BY type, name");
$contactos_doc_opts = '<option value="">-- Ninguno / General --</option>';
foreach (Database::fetchAll($cont_doc_res) as $cd) {
    $ced_txt = !empty($cd['id_number']) ? ' (' . htmlspecialchars($cd['id_number']) . ')' : '';
    $contactos_doc_opts .= '<option value="' . $cd['id'] . '">[' . htmlspecialchars($cd['type']) . '] ' . htmlspecialchars($cd['name']) . $ced_txt . '</option>';
}

// Proveedores (JSON array)
$_prov_res = Database::query("SELECT id, name, id_number FROM contacts WHERE type='Proveedor' AND status != 'Inactivo' ORDER BY name");
$_prov_list = Database::fetchAll($_prov_res);
?>
window.TASA_VAL = <?php echo $tasa_cambio; ?>;
window._tasaIva = <?php echo $tasa_iva; ?>;
window._CAT_OPTS = <?php echo json_encode($cat_opts); ?>;
window._CLIENTES_REG = <?php echo json_encode($clientes_reg); ?>;
window._CLIENTES_NEG = <?php echo json_encode($clientes_neg); ?>;
window._PROD_PEDIDO_OPTS = <?php echo json_encode($prod_pedido_opts); ?>;
window._PROD_PERDIDA_OPTS = <?php echo json_encode($prod_perdida_opts); ?>;
window._CONTACTOS_DOC_OPTS = <?php echo json_encode($contactos_doc_opts); ?>;
window._PROVEEDORES = <?php echo json_encode($_prov_list, JSON_UNESCAPED_UNICODE); ?>;
window._USUARIO_ID = <?php echo $usuario_id; ?>;
window._USUARIO_NOMBRE = <?php echo json_encode($usuario_nombre, JSON_UNESCAPED_UNICODE); ?>;
window._USUARIO_CORREO = <?php echo json_encode($usuario_correo, JSON_UNESCAPED_UNICODE); ?>;
window._IVA_LABEL = <?php echo json_encode($iva_label); ?>;
window._DOC_AUTO_RELOAD = <?php echo $doc_reload ? 'true' : 'false'; ?>;

</script>
<script src="public/js/admin.js?v=3"></script>
</body>
</html>
