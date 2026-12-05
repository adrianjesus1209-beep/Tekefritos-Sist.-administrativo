<?php

use Dompdf\Dompdf;

class AdminController {
    // ============================================================
    // MODULO: PANEL PRINCIPAL Y DASHBOARD (Inicio + Auto-Sync BCV)
    // ============================================================
    public static function handle() {
        Session::redirectIfNotAdmin();
        Session::start();

        $tasas = DivisasHelper::obtenerTasas();
        $tasa_cambio = $tasas['usd'];

        // Carga unificada de configuraciones del sistema
        $config_res = Database::query("SELECT config_key, config_value FROM system_config WHERE config_key IN ('tasa_iva', 'social_whatsapp', 'social_instagram', 'social_facebook', 'social_tiktok', 'tasa_sync_anterior')");
        $configs = [];
        foreach (Database::fetchAll($config_res) as $cfg) {
            $configs[$cfg['config_key']] = $cfg['config_value'];
        }

        $tasa_iva = isset($configs['tasa_iva']) ? floatval($configs['tasa_iva']) : 0;
        $redes = [
            'social_whatsapp'  => $configs['social_whatsapp'] ?? '',
            'social_instagram' => $configs['social_instagram'] ?? '',
            'social_facebook'  => $configs['social_facebook'] ?? '',
            'social_tiktok'    => $configs['social_tiktok'] ?? '',
        ];

        // Auto-sync precios y costos con tasa BCV
        $sync_anterior = isset($configs['tasa_sync_anterior']) ? floatval($configs['tasa_sync_anterior']) : 0;
        $precios_sincronizados = false;
        if ($sync_anterior > 0 && abs($sync_anterior - $tasa_cambio) > 0.01) {
            if ($tasa_cambio < $sync_anterior * 0.5) {
                self::logBitacora('Auto-sync', "Omitido: tasa Bs.$tasa_cambio es sospechosa vs anterior Bs.$sync_anterior", 'system_config');
            } else {
                $db = Database::getConnection();
                mysqli_begin_transaction($db);
                try {
                    Database::query("UPDATE products SET price = ROUND(price_usd * ?, 2), cost = ROUND(cost_usd * ?, 2) WHERE price_usd > 0 OR cost_usd > 0", [$tasa_cambio, $tasa_cambio]);
                    Database::query("UPDATE system_config SET config_value = ? WHERE config_key = 'tasa_sync_anterior'", [(string)$tasa_cambio]);
                    mysqli_commit($db);
                    $precios_sincronizados = true;
                } catch (Exception $e) {
                    mysqli_rollback($db);
                    self::logBitacora('Auto-sync', "Error en transacción: " . $e->getMessage(), 'system_config');
                }
            }
        } elseif ($sync_anterior == 0) {
            Database::query("UPDATE system_config SET config_value = ? WHERE config_key = 'tasa_sync_anterior'", [(string)$tasa_cambio]);
        }

        $vista = $_GET['vista'] ?? 'Inicio';
        $reporte = $_GET['reporte'] ?? '';
        $rol_usuario = Session::rol();
        $usuario_nombre = Session::nombre();
        $usuario_id = Session::id();
        $usuario_correo = Session::get('correo');
        $mensaje_exito = isset($_GET['exito']) && $_GET['exito'] == 1 ? 'Operacion realizada con exito.' : '';
        $mensaje_error = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';

        if ($vista === 'Personal' && $rol_usuario !== 'admin') {
            header("Location: index.php?action=admin&vista=Inicio");
            exit();
        }

        if ($rol_usuario === 'vendedor' && !in_array($vista, ['Inicio', 'Productos', 'Pedidos'])) {
            header("Location: index.php?action=admin&vista=Inicio");
            exit();
        }

        self::procesarAcciones($vista, $rol_usuario);

        $total_productos = Database::fetchColumn("SELECT COUNT(*) FROM products");
        $ventas_totales = Database::fetchColumn("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='Completado'");
        $res_alertas_productos = Database::query("SELECT name, stock, min_stock FROM products WHERE stock < min_stock AND status NOT IN ('Inactivo', 'Papelera')");
        $alertas_productos = Database::getResult($res_alertas_productos);
        $res_alertas_materia = Database::query("SELECT name, quantity, unit, min_quantity FROM raw_materials WHERE quantity < min_quantity AND status NOT IN ('Inactivo', 'Papelera')");
        $alertas_materia = Database::getResult($res_alertas_materia);
        $total_alertas = mysqli_num_rows($alertas_productos) + mysqli_num_rows($alertas_materia);

        $rentabilidad_total = Database::fetchColumn("SELECT COALESCE(SUM(price - cost), 0) FROM products WHERE status NOT IN ('Inactivo', 'Papelera') AND price > 0 AND cost > 0") ?? 0;

        $res_top = Database::query(
            "SELECT p.name, SUM(oi.quantity) as total_sales 
            FROM order_items oi JOIN products p ON oi.product_id = p.id 
            GROUP BY p.id ORDER BY total_sales DESC LIMIT 5"
        );
        $top_productos = Database::getResult($res_top);

        $hoy = date('Y-m-d');
        $res_hoy = Database::query(
            "SELECT COUNT(*) as total_orders, COALESCE(SUM(total),0) as total_sum 
             FROM orders WHERE DATE(order_date) = ? AND status != 'Cancelado'",
            [$hoy]
        );
        $ventas_hoy = Database::fetch($res_hoy) ?: ['total_orders' => 0, 'total_sum' => 0];

        $res_ultimos = Database::query(
            "SELECT o.id, o.total, o.status, o.order_date, c.name as customer_name 
             FROM orders o LEFT JOIN contacts c ON o.contact_id = c.id 
             ORDER BY o.id DESC LIMIT 5"
        );
        $ultimos_pedidos = Database::getResult($res_ultimos);

        // Query string for the table based on vista
        $reporte_map = ['clientes' => 'R. Clientes', 'bitacora' => 'Bitácora', 'iva' => 'R. IVA', 'perdidas' => 'R. Perdidas'];
        $vista_query = ($vista === 'Reportes' && $reporte) ? ($reporte_map[$reporte] ?? null) : $vista;
        $tabla_query = $vista_query ? self::getQueryForVista($vista_query) : null;
        $res_datos = null;
        $datos = null;
        $documentos_array = null;

        // ============================================================
        // MODULO: DOCUMENTOS (Listado y sincronizacion de PDFs)
        // ============================================================
        if ($vista === 'Documentos') {
            // Uploaded documents from DB
            $docs = [];
            $ruta_docs = __DIR__ . '/../../public/uploads/documentos/';
            $ruta_fact = __DIR__ . '/../../public/uploads/facturas_generadas/';
            $r_docs = Database::query("SELECT d.*, c.name as contact_name, u.name as user_name FROM documents d LEFT JOIN contacts c ON d.contact_id = c.id LEFT JOIN users u ON d.user_id = u.id WHERE d.status != 'Papelera' ORDER BY d.uploaded_at DESC");
            foreach (Database::fetchAll($r_docs) as $d) {
                $archivo = $d['stored_file'];
                if (!empty($archivo) && !file_exists($ruta_docs . $archivo) && !file_exists($ruta_fact . $archivo)) {
                    if (($d['status'] ?? '') !== 'Inactivo') {
                        Database::query("UPDATE documents SET status = 'Inactivo' WHERE id = ?", [$d['id']]);
                    }
                    $d['status'] = 'Inactivo';
                }
                if (!empty($archivo)) {
                    $d['doc_tipo'] = file_exists($ruta_fact . $archivo) ? 'Generado' : 'Subido';
                } else {
                    $d['doc_tipo'] = 'Impreso';
                }
                $docs[] = $d;
            }
            // Sincronizar PDFs de talonarios en disco que no estén en la BD para que tengan un ID real
            $r_todos_archivos = Database::query("SELECT stored_file FROM documents WHERE stored_file IS NOT NULL AND stored_file != ''");
            $archivos_en_db = [];
            foreach (Database::fetchAll($r_todos_archivos) as $row) {
                $archivos_en_db[] = $row['stored_file'];
            }
            $dir = __DIR__ . '/../../public/uploads/facturas_generadas';
            if (is_dir($dir)) {
                $files = scandir($dir);
                foreach ($files as $f) {
                    if (pathinfo($f, PATHINFO_EXTENSION) === 'pdf' && !in_array($f, $archivos_en_db)) {
                        $mtime = filemtime("$dir/$f");
                        $fecha_sub = date('Y-m-d H:i:s', $mtime);
                        $tipo_f = str_starts_with($f, 'nota_') ? 'Nota de Entrega' : 'Factura';
                        Database::query(
                            "INSERT INTO documents (file_name, stored_file, type, user_id, uploaded_at, status) VALUES (?, ?, ?, ?, ?, 'Activo')",
                            [$f, $f, $tipo_f, $usuario_id, $fecha_sub]
                        );
                        $new_doc_id = Database::insertId();
                        $docs[] = [
                            'id' => $new_doc_id,
                            'file_name' => $f,
                            'stored_file' => $f,
                            'contact_name' => null,
                            'type' => $tipo_f,
                            'user_name' => $usuario_nombre,
                            'uploaded_at' => $fecha_sub,
                            'status' => 'Activo',
                            'doc_tipo' => 'Generado',
                        ];
                    }
                }
            }
            usort($docs, function ($a, $b) {
                return strtotime($b['uploaded_at']) - strtotime($a['uploaded_at']);
            });
            $documentos_array = $docs;
        } elseif ($tabla_query) {
            $res_datos = Database::query($tabla_query['sql'], $tabla_query['params'] ?? []);
            $datos = Database::getResult($res_datos);
        }

        require_once __DIR__ . '/../../public/views/layouts/admin.php';
    }

    // ============================================================
    // MODULO: ENDPOINTS AJAX (Detalle Pedido, Tasa BCV, Seguridad)
    // ============================================================
    public static function ajaxDetallePedido() {
        Session::redirectIfNotAdmin();
        $id_ped = intval($_GET['id'] ?? 0);
        if (!$id_ped) { echo json_encode([]); exit(); }

        $res = Database::query(
            "SELECT oi.*, p.name as product_name, p.type, p.code
            FROM order_items oi JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = ?",
            [$id_ped]
        );
        $items = Database::fetchAll($res);
        header('Content-Type: application/json');
        echo json_encode($items);
        exit();
    }

    public static function ajaxTasa() {
        header('Content-Type: application/json');
        if (!Session::isLoggedIn() || !in_array(Session::rol(), ['admin', 'trabajador', 'vendedor'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Sesión expirada. Recarga la página.']);
            exit();
        }
        $tasas = DivisasHelper::obtenerTasas(true);
        if (ob_get_length()) ob_clean();
        echo json_encode($tasas);
        exit();
    }

    public static function ajaxVerificarClave() {
        Session::redirectIfNotAdmin();
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => 'Método no permitido.']);
            exit();
        }

        $clave = trim($_POST['clave'] ?? '');
        if ($clave === '') {
            echo json_encode(['success' => false, 'error' => 'Por favor, ingresa tu contraseña.']);
            exit();
        }

        $usuario_id = Session::id();
        if (!$usuario_id) {
            echo json_encode(['success' => false, 'error' => 'Sesión expirada. Inicia sesión nuevamente.']);
            exit();
        }

        $res = Database::query("SELECT password FROM users WHERE id = ?", [$usuario_id]);
        $user = Database::fetch($res);

        if ($user && password_verify($clave, $user['password'])) {
            $_SESSION['clave_confirmada_tiempo'] = time();
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Contraseña incorrecta. Inténtalo de nuevo.']);
        }
        exit();
    }

    // ============================================================
    // MODULO: TALONARIO DIGITAL (Facturas y Notas de Entrega)
    // ============================================================
    public static function llenarTalonario() {
        Session::redirectIfNotAdmin();
        if (Session::rol() === 'vendedor') {
            header("Location: index.php?action=admin");
            exit();
        }
        Session::start();

        $tipo_param = $_GET['tipo'] ?? '';
        $tipo_documento = ($tipo_param === 'Nota de Entrega') ? 'Nota de Entrega' : 'Factura';
        $id_documento = intval($_GET['id_documento'] ?? 0);
        $id_pedido = intval($_GET['id_pedido'] ?? 0);
        $id_contacto_origen = null;

        if ($id_documento > 0) {
            // Cargar datos desde la BD para editar
            $doc = Documento::getById($id_documento);
            if ($doc && $doc['data']) {
                $saved = json_decode($doc['data'], true);
                $datos = [];
                foreach ($saved as $k => $v) {
                    if (str_starts_with($k, 'f_')) {
                        $datos[$k] = $v;
                    }
                }
                $tipo_documento = $saved['_tipo_documento'] ?? $doc['type'] ?? $tipo_documento;
                $id_contacto_origen = $doc['contact_id'] ?? null;
            } else {
                // Sin datos guardados: formulario vacío
                $datos = self::datosVacios();
            }
            $modo = 'editar';
            $id_factura = 0;
            $numero = intval($_GET['numero'] ?? 0);
            $num_formateado = str_pad($numero, 6, '0', STR_PAD_LEFT);
        } elseif ($id_pedido > 0) {
            // Cargar datos a partir del Pedido
            $res_ped = Database::query(
                "SELECT o.*, c.id as contact_ref_id, c.name as cli_name, c.id_number as cli_rif, c.phone as cli_tel, c.address as cli_dir 
                FROM orders o 
                LEFT JOIN contacts c ON o.contact_id = c.id 
                WHERE o.id = ?",
                [$id_pedido]
            );
            $pedido = Database::fetch($res_ped);
            $datos = self::datosVacios();

            if ($pedido) {
                $id_contacto_origen = $pedido['contact_ref_id'] ?? null;

                // Datos de cliente
                $cli_nombre = !empty($pedido['cli_name']) ? $pedido['cli_name'] : 'Mostrador (General)';
                $cli_rif    = !empty($pedido['cli_rif']) ? $pedido['cli_rif'] : '';
                $cli_tel    = !empty($pedido['cli_tel']) ? $pedido['cli_tel'] : '';
                $cli_dir    = !empty($pedido['address']) ? $pedido['address'] : (!empty($pedido['cli_dir']) ? $pedido['cli_dir'] : 'Valencia, Edo. Carabobo');

                $datos['f_cliente_nombre']    = $cli_nombre;
                $datos['f_cliente_rif']       = $cli_rif;
                $datos['f_cliente_tel']       = $cli_tel;
                $datos['f_cliente_domicilio'] = $cli_dir;
                $datos['f_domicilio_fiscal']  = $cli_dir;

                // Fechas
                $ts = !empty($pedido['order_date']) ? strtotime($pedido['order_date']) : time();
                $datos['f_lugar']          = 'Valencia';
                $datos['f_dia']            = date('d', $ts);
                $datos['f_mes']            = date('m', $ts);
                $datos['f_anio']           = date('Y', $ts);
                $datos['f_fecha_completa'] = date('d/m/Y', $ts);
                $datos['f_fecha_emision']  = date('d/m/Y', $ts);
                $datos['f_fecha_escrita']  = date('d/m/Y', $ts);
                $datos['f_fecha_venc']     = date('d/m/Y', strtotime('+15 days', $ts));

                // Condiciones y vendedor
                $datos['f_condiciones_pago'] = ($pedido['delivery_type'] === 'Local') ? 'Contado' : 'Contra entrega';
                $datos['f_credito']          = 'Contado';
                $datos['f_vendedor']         = Session::nombre() ?? 'Admin';

                // Si es Nota de Entrega, sugerir el ID del pedido
                $datos['f_nota_numero_val']  = str_pad($id_pedido, 6, '0', STR_PAD_LEFT);
                $datos['f_mpago']            = 'efectivo';

                // Cargar detalles de productos del pedido
                $res_items = Database::query(
                    "SELECT oi.*, pr.code, pr.name as product_name, pr.weight, pr.tax_applicable 
                    FROM order_items oi 
                    LEFT JOIN products pr ON oi.product_id = pr.id 
                    WHERE oi.order_id = ? 
                    ORDER BY oi.id ASC",
                    [$id_pedido]
                );
                $items = Database::fetchAll($res_items);

                $renglon = 1;
                $subtotal_base = 0;
                $total_iva = 0;
                $tasa_iva_aplicada = 0;

                foreach ($items as $item) {
                    if ($renglon > 8) break; // Límite del formato físico de 8 renglones

                    $cant = floatval($item['quantity']);
                    $pu = floatval($item['unit_price']);
                    $ttl_renglon = round($cant * $pu, 2);
                    $iva_pct = floatval($item['applied_tax'] ?? 0);

                    if ($iva_pct > 0) {
                        $tasa_iva_aplicada = $iva_pct;
                        $total_iva += round($ttl_renglon * ($iva_pct / 100), 2);
                    }
                    $subtotal_base += $ttl_renglon;

                    $codigo = !empty($item['code']) ? $item['code'] : ('PROD-' . $item['product_id']);
                    $desc   = !empty($item['product_name']) ? $item['product_name'] : 'Producto';

                    $datos['f_codigo_' . $renglon]   = $codigo;
                    $datos['f_concepto_' . $renglon] = $desc;
                    $datos['f_cant_' . $renglon]     = $cant;
                    $datos['f_unidad_' . $renglon]   = 'uds';
                    $datos['f_vlr_' . $renglon]      = number_format($pu, 2, '.', '');
                    $datos['f_nvl_' . $renglon]      = number_format($pu, 2, '.', '');
                    $datos['f_ttl_' . $renglon]      = number_format($ttl_renglon, 2, '.', '');

                    $renglon++;
                }

                $total_final = floatval($pedido['total']);
                if ($total_final <= 0) {
                    $total_final = $subtotal_base + $total_iva;
                }

                $datos['f_ssub']     = number_format($subtotal_base, 2, '.', '');
                $datos['f_bimp']     = number_format($subtotal_base, 2, '.', '');
                $datos['f_sst_nota'] = number_format($subtotal_base, 2, '.', '');
                $datos['f_nfn_nota'] = number_format($total_final, 2, '.', '');
                $datos['f_ivat']     = ($tasa_iva_aplicada > 0) ? (rtrim(rtrim(number_format($tasa_iva_aplicada, 2), '0'), '.') . '%') : '0%';
                $datos['f_ivam']     = number_format($total_iva, 2, '.', '');
                $datos['f_ttl']      = number_format($total_final, 2, '.', '');
            }
            $modo = 'nuevo';
            $id_factura = 0;
            $numero = 0;
            $num_formateado = '000000';
        } else {
            if ($tipo_documento === 'Nota de Entrega') {
                $datos = self::datosVacios();
            } else {
                $datos = self::datosVacios();
            }
            $modo = 'nuevo';
            $id_factura = 0;
            $numero = 0;
            $num_formateado = '000000';
        }

        require __DIR__ . '/../../public/views/layouts/talonario.php';
        exit();
    }

    private static function datosVacios() {
        $campos = [
            'f_cliente_nombre', 'f_cliente_rif', 'f_cliente_tel', 'f_cliente_domicilio',
            'f_domicilio_fiscal', 'f_condiciones_pago', 'f_col_extra',
            'f_vendedor', 'f_control', 'f_factura', 'f_nota_numero_val',
            'f_fecha_emision', 'f_fecha_venc', 'f_credito',
            'f_lugar', 'f_dia', 'f_mes', 'f_anio', 'f_fecha_completa', 'f_fecha_escrita',
            'f_mpago', 'f_refnro', 'f_refbco', 'f_igtfb', 'f_igtfp',
            'f_ssub', 'f_otros', 'f_ajustes', 'f_bimp', 'f_ivat', 'f_ivam', 'f_ttl',
            'f_sst_nota', 'f_nfn_nota'
        ];
        $res = array_fill_keys($campos, '');
        for ($i = 1; $i <= 8; $i++) {
            foreach (['codigo', 'concepto', 'cant', 'unidad', 'vlr', 'nvl', 'ttl'] as $c) {
                $res["f_{$c}_{$i}"] = '';
            }
        }
        return $res;
    }

    public static function generarPDFTalonario() {
        Session::redirectIfNotAdmin();
        if (Session::rol() === 'vendedor') {
            header("Location: index.php?action=admin");
            exit();
        }
        Session::start();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('HTTP/1.0 405 Method Not Allowed');
            exit();
        }

        $datos = $_POST;
        $modo = $datos['_modo'] ?? 'nuevo';
        $id_existente = intval($datos['_id'] ?? 0);
        $id_documento = intval($datos['_id_documento'] ?? 0);
        $numero_recibido = intval($datos['_numero'] ?? 0);
        $tipo_documento = $datos['_tipo_documento'] ?? 'Factura';

        // Guardar/actualizar datos del formulario en documentos
        $id_usuario = $_SESSION['usuario_id'] ?? null;
        $datos_json = json_encode($_POST, JSON_UNESCAPED_UNICODE);

        if ($tipo_documento === 'Nota de Entrega') {
            $nota_val = trim($datos['f_nota_numero_val'] ?? '');
            if ($nota_val !== '') {
                $identificador = preg_replace('/[^A-Za-z0-9\-_\.]/', '_', $nota_val);
                $identificador = substr($identificador, 0, 50);
            } else {
                $identificador = str_pad($numero_recibido, 6, '0', STR_PAD_LEFT);
            }
            $nombre_archivo_db = 'Nota de Entrega #' . $identificador;
        } else {
            $num_formateado = str_pad($numero_recibido, 6, '0', STR_PAD_LEFT);
            $nombre_archivo_db = 'Factura #' . $num_formateado;
        }

        $id_contacto = !empty($datos['_id_contacto']) ? intval($datos['_id_contacto']) : null;

        if ($id_documento > 0) {
            Database::query(
                "UPDATE documents SET file_name = ?, type = ?, data = ?, contact_id = COALESCE(?, contact_id) WHERE id = ?",
                [$nombre_archivo_db, $tipo_documento, $datos_json, $id_contacto, $id_documento]
            );
        } else {
            Database::query(
                "INSERT INTO documents (contact_id, file_name, stored_file, type, user_id, status, data) VALUES (?, ?, '', ?, ?, 'Activo', ?)",
                [$id_contacto, $nombre_archivo_db, $tipo_documento, $id_usuario, $datos_json]
            );
            $id_documento = Database::insertId();
        }

        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'id_documento' => $id_documento]);
        exit();
    }

    // ============================================================
    // MODULO: CONSULTAS SQL CENTRALIZADAS POR VISTA Y REPORTE
    // ============================================================
    private static function getQueryForVista(string $vista) {
        $queries = [
            'Productos'   => ['sql' => "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status != 'Papelera' ORDER BY p.id DESC"],
            'Categorias'  => ['sql' => "SELECT c.*, COUNT(p.id) as total_products FROM categories c LEFT JOIN products p ON p.category_id = c.id AND p.status != 'Papelera' GROUP BY c.id ORDER BY c.sort_order ASC, c.id ASC"],
            'Clientes'    => ['sql' => "SELECT * FROM contacts WHERE type='Cliente' AND status != 'Papelera' ORDER BY id DESC"],
            'Proveedores' => ['sql' => "SELECT * FROM contacts WHERE type='Proveedor' AND status != 'Papelera' ORDER BY id DESC"],
            'Pedidos'     => ['sql' => "SELECT o.*, c.name as customer_name, (SELECT GROUP_CONCAT(CONCAT('[', COALESCE(pr.code, ''), '] ', pr.name, ' (', oi.quantity, ')') SEPARATOR ', ') FROM order_items oi JOIN products pr ON oi.product_id = pr.id WHERE oi.order_id = o.id) as items FROM orders o LEFT JOIN contacts c ON o.contact_id = c.id WHERE o.status != 'Papelera' ORDER BY o.id DESC"],
            'Perdidas'    => ['sql' => "SELECT l.*, pr.name as product_name, pr.code as product_code, pr.cost as product_cost, pr.cost_usd as product_cost_usd, pr.price as product_price FROM losses l JOIN products pr ON l.product_id = pr.id WHERE l.status != 'Papelera' ORDER BY l.recorded_at DESC"],
            'MateriaPrima'=> ['sql' => "SELECT rm.*, c.name as supplier_name, c.id_number as supplier_id_number FROM raw_materials rm LEFT JOIN contacts c ON rm.supplier_id = c.id WHERE rm.status != 'Papelera' ORDER BY rm.name ASC"],
            'Personal'    => ['sql' => "SELECT id, name, id_number, phone, email, role, status, bank, bank_account, mobile_payment_bank, mobile_payment_phone, mobile_payment_id, registered_at FROM users WHERE status != 'Papelera' ORDER BY role DESC, name ASC"],
            'R. Clientes' => ['sql' => "SELECT c.id, c.name, c.phone, c.email, COUNT(o.id) as total_orders, COALESCE(SUM(CASE WHEN o.status = 'Completado' THEN o.total ELSE 0 END), 0) as total_spent, MAX(o.order_date) as last_purchase, COALESCE(AVG(CASE WHEN o.status = 'Completado' THEN o.total END), 0) as avg_ticket FROM contacts c LEFT JOIN orders o ON c.id = o.contact_id WHERE c.type = 'Cliente' AND c.status != 'Papelera' GROUP BY c.id ORDER BY total_spent DESC"],
            'R. IVA' => ['sql' => "SELECT 
                DATE_FORMAT(o.order_date, '%Y-%m') as month_period,
                COUNT(DISTINCT o.id) as order_count,
                COALESCE(SUM(CASE WHEN oi.applied_tax > 0 THEN oi.quantity * oi.unit_price ELSE 0 END), 0) as taxed_sales,
                COALESCE(SUM(CASE WHEN oi.applied_tax = 0 THEN oi.quantity * oi.unit_price ELSE 0 END), 0) as exempt_sales,
                COALESCE(SUM(CASE WHEN oi.applied_tax > 0 THEN ROUND(oi.quantity * oi.unit_price * oi.applied_tax / 100, 2) ELSE 0 END), 0) as tax_generated,
                COALESCE(SUM(oi.quantity * oi.unit_price + CASE WHEN oi.applied_tax > 0 THEN (oi.quantity * oi.unit_price * oi.applied_tax / 100) ELSE 0 END), 0) as total
            FROM orders o
            JOIN order_items oi ON o.id = oi.order_id
            JOIN products pr ON oi.product_id = pr.id
            WHERE o.status = 'Completado'
            GROUP BY DATE_FORMAT(o.order_date, '%Y-%m')
            ORDER BY month_period DESC"],
            'R. Perdidas' => ['sql' => "SELECT l.id, pr.name as product_name, pr.cost as product_cost, l.quantity, (l.quantity * pr.cost) as total_cost, l.reason, DATE_FORMAT(l.recorded_at, '%d/%m/%Y %H:%i') as date_fmt FROM losses l JOIN products pr ON l.product_id = pr.id WHERE l.status != 'Inactivo' AND l.status != 'Papelera' ORDER BY l.recorded_at DESC"],
            'Bitácora'    => ['sql' => "SELECT a.*, COALESCE(u.name, 'Sistema') as user_name FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 500"],

        ];
        return $queries[$vista] ?? null;
    }

    // ============================================================
    // MODULO: SEGURIDAD, BITACORA Y CONTROL DE STOCK
    // ============================================================
    private static function verificarClaveConfirmada(string $redir, string $mensaje = 'Se requiere confirmación con contraseña para autorizar esta operación.') {
        $tiempo_confirmado = $_SESSION['clave_confirmada_tiempo'] ?? 0;
        if (time() - $tiempo_confirmado > 300) {
            header("Location: index.php?action=admin&vista=$redir&exito=0&error=" . urlencode($mensaje));
            exit();
        }
        unset($_SESSION['clave_confirmada_tiempo']);
    }

    private static function logBitacora(string $accion, string $descripcion, ?string $tabla = null, ?int $id_registro = null) {
        $id_usuario = Session::id();
        Database::query(
            "INSERT INTO audit_logs (action, description, user_id, table_name, record_id) VALUES (?, ?, ?, ?, ?)",
            [$accion, $descripcion, $id_usuario, $tabla, $id_registro]
        );
    }

    private static function ajustarStockPedido(int $pedido_id, string $operacion) {
        $items = Database::fetchAll(Database::query(
            "SELECT product_id, quantity FROM order_items WHERE order_id = ?", [$pedido_id]
        ));
        foreach ($items as $it) {
            $pid = intval($it['product_id']);
            $cant = intval($it['quantity']);
            if ($pid <= 0 || $cant <= 0) continue;
            if ($operacion === 'restar') {
                Database::query("UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?", [$cant, $pid]);
            } elseif ($operacion === 'sumar') {
                Database::query("UPDATE products SET stock = stock + ? WHERE id = ?", [$cant, $pid]);
            }
        }
    }

    // ============================================================
    // MODULO: PROCESAMIENTO DE ACCIONES CRUD (Guardar / Desactivar)
    // ============================================================
    private static function procesarAcciones(string $vista, string $rol_usuario) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $accion = $_POST['accion'] ?? '';
        $modulo_post = $_POST['modulo'] ?? ($_POST['modulo_orig'] ?? $vista);

        // Verificación de seguridad: Todas las acciones de desactivación requieren confirmación previa de contraseña
        $acciones_requieren_clave = [
            'desactivar',
            'eliminar_perdida',
            'eliminar_documento'
        ];

        if (in_array($accion, $acciones_requieren_clave) && $rol_usuario !== 'vendedor') {
            self::verificarClaveConfirmada($modulo_post);
        }

        // -------------------- MODULO: DESACTIVAR REGISTROS (Borrado Logico) --------------------
        if ($accion === 'desactivar' && $rol_usuario !== 'vendedor') {
            $id = intval($_POST['id']);
            $tabla = '';
            if (in_array($modulo_post, ['Productos'])) $tabla = 'products';
            if (in_array($modulo_post, ['Clientes', 'Proveedores'])) $tabla = 'contacts';
            if ($modulo_post === 'MateriaPrima') $tabla = 'raw_materials';
            if ($modulo_post === 'Perdidas') $tabla = 'losses';
            if ($modulo_post === 'Personal') $tabla = 'users';
            if ($modulo_post === 'Pedidos') $tabla = 'orders';
            if ($modulo_post === 'Documentos') $tabla = 'documents';
            if ($modulo_post === 'Categorias') $tabla = 'categories';

            if ($tabla) {
                if ($modulo_post === 'Personal' && ($id === Session::id() || $id === 1)) {
                    header("Location: index.php?action=admin&vista=$modulo_post&exito=0&error=" . urlencode('No puedes desactivar o eliminarte a ti mismo.'));
                    exit();
                }
                
                if ($tabla === 'losses') {
                    $p_res = Database::query("SELECT product_id, quantity, status FROM losses WHERE id = ?", [$id]);
                    $p_row = Database::fetch($p_res);
                    if ($p_row && ($p_row['status'] ?? 'Disponible') !== 'Inactivo') {
                        Database::query("UPDATE products SET stock = stock + ? WHERE id = ?", [intval($p_row['quantity']), intval($p_row['product_id'])]);
                    }
                } elseif ($tabla === 'orders') {
                    $ped_res = Database::query("SELECT status FROM orders WHERE id = ?", [$id]);
                    $ped_row = Database::fetch($ped_res);
                    if ($ped_row && ($ped_row['status'] ?? '') === 'Completado') {
                        self::ajustarStockPedido($id, 'sumar');
                    }
                }

                $col_nom = ($tabla === 'orders') ? 'id' : (($tabla === 'documents') ? 'file_name' : (($tabla === 'losses') ? 'reason' : 'name'));
                $nom_res = Database::query("SELECT $col_nom FROM $tabla WHERE id=?", [$id]);
                $nom_fila = Database::fetch($nom_res);
                $nombre_reg = $nom_fila ? ($tabla === 'orders' ? "Pedido #" . $nom_fila[$col_nom] : $nom_fila[$col_nom]) : "ID $id";
                
                Database::query("UPDATE $tabla SET status = 'Inactivo' WHERE id = ?", [$id]);
                self::logBitacora('Desactivar', "Desactivó $nombre_reg ($modulo_post)", $tabla, $id);
                
                header("Location: index.php?action=admin&vista=$modulo_post&exito=1");
                exit();
            }
        }

        // -------------------- MODULO: PRODUCTOS (Crear y Editar) --------------------
        if ($accion === 'guardar_producto' && $rol_usuario !== 'vendedor') {
            $id = intval($_POST['id'] ?? 0);
            $nombre = trim($_POST['nombre']);
            $descripcion = trim($_POST['descripcion'] ?? '');
            $stock = intval($_POST['stock'] ?? 0);
            $stock_minimo = intval($_POST['stock_minimo'] ?? 10);
            $cat_id = !empty($_POST['categoria_id']) ? intval($_POST['categoria_id']) : null;
            $val_p = trim($_POST['val_peso'] ?? '0');
            $uni_p = $_POST['unidad_peso'] ?? 'g';
            $peso = $val_p . ' ' . $uni_p;
            $costo = floatval($_POST['costo'] ?? 0);
            $costo_usd = floatval($_POST['costo_usd'] ?? 0);
            $aplica_iva = intval($_POST['aplica_iva'] ?? 0);
            $codigo = !empty(trim($_POST['codigo'] ?? '')) ? trim($_POST['codigo']) : null;
            $precio_usd = floatval($_POST['precio_usd'] ?? 0);
            $precio_in = floatval($_POST['precio'] ?? 0);
            // precio (Bs.) y costo (Bs.) se sincronizan bidireccionalmente segun tasa actual
            $tasa_actual = 0;
            $tasa_res = Database::query("SELECT config_value FROM system_config WHERE config_key = 'tasa_sync_anterior'");
            $tasa_row = Database::fetch($tasa_res);
            if ($tasa_row) $tasa_actual = floatval($tasa_row['config_value']);
            if ($tasa_actual <= 0) $tasa_actual = DivisasHelper::obtenerTasas()['usd'];
            if ($precio_usd > 0) {
                $precio_bs = round($precio_usd * $tasa_actual, 2);
            } elseif ($precio_in > 0) {
                $precio_bs = $precio_in;
                $precio_usd = round($precio_in / $tasa_actual, 2);
            } else {
                $precio_bs = 0;
            }
            if ($costo_usd > 0) {
                $costo = round($costo_usd * $tasa_actual, 2);
            } elseif ($costo > 0) {
                $costo_usd = round($costo / $tasa_actual, 2);
            }

            $img_ruta = $_POST['img_actual'] ?? 'placeholder.png';
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
                $max_size = 5 * 1024 * 1024;
                if ($_FILES['imagen']['size'] > $max_size) {
                    header("Location: index.php?action=admin&vista=$modulo_post&exito=0&error=" . urlencode("La imagen supera el tamaño máximo de 5MB."));
                    exit();
                }
                $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = 'application/octet-stream';
                if ($finfo !== false) {
                    $mime = finfo_file($finfo, $_FILES['imagen']['tmp_name']);
                } else {
                    $mime = mime_content_type($_FILES['imagen']['tmp_name']);
                }
                if (!in_array($mime, $allowed_mimes)) {
                    header("Location: index.php?action=admin&vista=$modulo_post&exito=0&error=" . urlencode("Solo se permiten imágenes JPG, PNG, GIF o WebP."));
                    exit();
                }
                $nombre_img = time() . '_' . uniqid() . '.webp';
                $destino = __DIR__ . '/../../public/uploads/productos/' . $nombre_img;
                if (move_uploaded_file($_FILES['imagen']['tmp_name'], $destino)) {
                    $img_ruta = $nombre_img;
                }
            }

            if ($codigo !== null) {
                $dup_count = Database::fetchColumn("SELECT COUNT(*) FROM products WHERE code = ? AND id != ?", [$codigo, $id]);
                if ($dup_count > 0) {
                    header("Location: index.php?action=admin&vista=$modulo_post&exito=0&error=" . urlencode("El código '$codigo' ya está en uso por otro producto."));
                    exit();
                }
            }

            $tipo = $_POST['tipo'] ?? 'Elaboracion';
            $estado_auto = $stock > 0 ? 'Disponible' : 'Agotado';

            if ($id > 0) {
                // Obtener stock anterior para decidir estado
                $old_res = Database::query("SELECT stock FROM products WHERE id=?", [$id]);
                $old_row = Database::fetch($old_res);
                $old_stock = $old_row ? intval($old_row['stock']) : 0;
                $estado = $_POST['estado'] ?? null;
                if ($estado === null) {
                    $cur_res = Database::query("SELECT status FROM products WHERE id=?", [$id]);
                    $cur_row = Database::fetch($cur_res);
                    $estado = $cur_row ? $cur_row['status'] : 'Disponible';
                }
                // Solo auto-asignar si el stock cruza la frontera de 0
                if (($old_stock <= 0 && $stock > 0) || ($old_stock > 0 && $stock <= 0)) {
                    $estado = $stock > 0 ? 'Disponible' : 'Agotado';
                }
                if ($img_ruta !== $_POST['img_actual'] && $_POST['img_actual'] && $_POST['img_actual'] !== 'placeholder.png') {
                    $old_path = __DIR__ . '/../../public/uploads/productos/' . $_POST['img_actual'];
                    if (file_exists($old_path)) { @unlink($old_path); }
                }
                Database::query(
                    "UPDATE products SET name=?, description=?, code=?, price=?, price_usd=?, tax_applicable=?, cost=?, cost_usd=?, stock=?, min_stock=?, type=?, status=?, category_id=?, weight=?, image=? WHERE id=?",
                    [$nombre, $descripcion, $codigo, $precio_bs, $precio_usd, $aplica_iva, $costo, $costo_usd, $stock, $stock_minimo, $tipo, $estado, $cat_id, $peso, $img_ruta, $id]
                );
                self::logBitacora('Editar producto', "Editó producto $nombre (ID $id)", 'products', $id);
            } else {
                Database::query(
                    "INSERT INTO products (name, description, code, price, price_usd, tax_applicable, cost, cost_usd, stock, min_stock, type, status, category_id, weight, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$nombre, $descripcion, $codigo, $precio_bs, $precio_usd, $aplica_iva, $costo, $costo_usd, $stock, $stock_minimo, $tipo, $estado_auto, $cat_id, $peso, $img_ruta]
                );
                $nuevo_id = Database::insertId();
                self::logBitacora('Crear producto', "Creó producto $nombre", 'products', $nuevo_id);
            }
            header("Location: index.php?action=admin&vista=$modulo_post&exito=1");
            exit();
        }

        // -------------------- MODULO: CLIENTES Y PROVEEDORES (Contactos) --------------------
        if ($accion === 'guardar_contacto' && $rol_usuario !== 'vendedor') {
            $id = intval($_POST['id']);
            $nombre = trim($_POST['nombre']);
            $tipo = $_POST['tipo'];
            $cedula = trim($_POST['cedula'] ?? '');
            $tel = trim($_POST['telefono'] ?? '');
            $correo = trim($_POST['correo'] ?? '');
            $direccion = trim($_POST['direccion'] ?? '');
            $categoria = ($tipo === 'Cliente') ? ($_POST['categoria'] ?? 'Regular') : null;
            $banco = trim($_POST['banco'] ?? '');
            $cuenta_bancaria = trim($_POST['cuenta_bancaria'] ?? '');
            $pago_movil_banco = trim($_POST['pago_movil_banco'] ?? '');
            $pago_movil_telefono = trim($_POST['pago_movil_telefono'] ?? '');
            $pago_movil_cedula = trim($_POST['pago_movil_cedula'] ?? '');

            // Verificación de contraseña al registrar o guardar cliente/proveedor
            if (in_array($tipo, ['Cliente', 'Proveedor'])) {
                self::verificarClaveConfirmada($modulo_post, "Se requiere confirmación con contraseña para guardar " . strtolower($tipo) . "s.");
            }

            if ($id > 0) {
                Database::query(
                    "UPDATE contacts SET name=?, type=?, category=?, id_number=?, phone=?, email=?, address=?, bank=?, bank_account=?, mobile_payment_bank=?, mobile_payment_phone=?, mobile_payment_id=? WHERE id=?", 
                    [$nombre, $tipo, $categoria, $cedula, $tel, $correo, $direccion, $banco, $cuenta_bancaria, $pago_movil_banco, $pago_movil_telefono, $pago_movil_cedula, $id]
                );
                self::logBitacora('Editar contacto', "Editó $tipo $nombre (ID $id)", 'contacts', $id);
            } else {
                Database::query(
                    "INSERT INTO contacts (name, type, category, id_number, phone, email, address, bank, bank_account, mobile_payment_bank, mobile_payment_phone, mobile_payment_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 
                    [$nombre, $tipo, $categoria, $cedula, $tel, $correo, $direccion, $banco, $cuenta_bancaria, $pago_movil_banco, $pago_movil_telefono, $pago_movil_cedula]
                );
                $nuevo_id = Database::insertId();
                self::logBitacora('Crear contacto', "Creó $tipo $nombre", 'contacts', $nuevo_id);
            }
            header("Location: index.php?action=admin&vista=$modulo_post&exito=1");
            exit();
        }

        // -------------------- MODULO: MATERIA PRIMA (Insumos) --------------------
        if ($accion === 'guardar_materiaprima') {
            $id = intval($_POST['id']);
            $nombre = trim($_POST['nombre']);
            $cantidad = floatval($_POST['cantidad']);
            $unidad = $_POST['unidad'];
            $minimo = floatval($_POST['minimo'] ?? 5);
            $id_proveedor = !empty($_POST['id_proveedor']) ? intval($_POST['id_proveedor']) : null;
            if ($id > 0) {
                Database::query("UPDATE raw_materials SET name=?, quantity=?, unit=?, min_quantity=?, supplier_id=? WHERE id=?", [$nombre, $cantidad, $unidad, $minimo, $id_proveedor, $id]);
                self::logBitacora('Editar insumo', "Editó insumo $nombre (ID $id)", 'raw_materials', $id);
            } else {
                Database::query("INSERT INTO raw_materials (name, quantity, unit, min_quantity, supplier_id) VALUES (?, ?, ?, ?, ?)", [$nombre, $cantidad, $unidad, $minimo, $id_proveedor]);
                $nuevo_id = Database::insertId();
                self::logBitacora('Crear insumo', "Creó insumo $nombre", 'raw_materials', $nuevo_id);
            }
            header("Location: index.php?action=admin&vista=MateriaPrima&exito=1");
            exit();
        }

        // -------------------- MODULO: PERSONAL (Usuarios y Roles) --------------------
        if ($accion === 'guardar_usuario' && $rol_usuario === 'admin') {
            self::verificarClaveConfirmada('Personal', 'Se requiere confirmación con contraseña para guardar personal.');

            $id = intval($_POST['id']);
            $nombre = trim($_POST['nombre']);
            $cedula = trim($_POST['cedula'] ?? '');
            $telefono = trim($_POST['telefono'] ?? '');
            $correo = trim($_POST['correo']);
            $rol = $_POST['rol'];
            $clave = $_POST['clave'] ?? '';
            $banco = trim($_POST['banco'] ?? '');
            $cuenta_bancaria = trim($_POST['cuenta_bancaria'] ?? '');
            $pago_movil_banco = trim($_POST['pago_movil_banco'] ?? '');
            $pago_movil_telefono = trim($_POST['pago_movil_telefono'] ?? '');
            $pago_movil_cedula = trim($_POST['pago_movil_cedula'] ?? '');

            if ($correo !== '') {
                $dup_email = Database::fetchColumn("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?", [$correo, $id]);
                if ($dup_email > 0) {
                    header("Location: index.php?action=admin&vista=Personal&exito=0&error=" . urlencode("El correo '$correo' ya está registrado por otro usuario."));
                    exit();
                }
            }

            if ($id > 0) {
                if ($clave) {
                    $clave_hash = password_hash($clave, PASSWORD_DEFAULT);
                    Database::query(
                        "UPDATE users SET name=?, id_number=?, phone=?, email=?, password=?, role=?, bank=?, bank_account=?, mobile_payment_bank=?, mobile_payment_phone=?, mobile_payment_id=? WHERE id=?", 
                        [$nombre, $cedula, $telefono, $correo, $clave_hash, $rol, $banco, $cuenta_bancaria, $pago_movil_banco, $pago_movil_telefono, $pago_movil_cedula, $id]
                    );
                } else {
                    Database::query(
                        "UPDATE users SET name=?, id_number=?, phone=?, email=?, role=?, bank=?, bank_account=?, mobile_payment_bank=?, mobile_payment_phone=?, mobile_payment_id=? WHERE id=?", 
                        [$nombre, $cedula, $telefono, $correo, $rol, $banco, $cuenta_bancaria, $pago_movil_banco, $pago_movil_telefono, $pago_movil_cedula, $id]
                    );
                }
                self::logBitacora('Editar usuario', "Editó usuario $nombre (ID $id)", 'users', $id);
            } elseif ($nombre && $correo && $clave) {
                $clave_hash = password_hash($clave, PASSWORD_DEFAULT);
                Database::query(
                    "INSERT INTO users (name, id_number, phone, email, password, role, bank, bank_account, mobile_payment_bank, mobile_payment_phone, mobile_payment_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$nombre, $cedula, $telefono, $correo, $clave_hash, $rol, $banco, $cuenta_bancaria, $pago_movil_banco, $pago_movil_telefono, $pago_movil_cedula]
                );
                $nuevo_id = Database::insertId();
                self::logBitacora('Crear usuario', "Creó usuario $nombre (rol: $rol)", 'users', $nuevo_id);
            } else {
                header("Location: index.php?action=admin&vista=Personal&exito=0&error=" . urlencode("Completa nombre, correo y contraseña para registrar el usuario."));
                exit();
            }
            header("Location: index.php?action=admin&vista=Personal&exito=1");
            exit();
        }

        // -------------------- MODULO: PEDIDOS Y DETALLES DE VENTA --------------------
        if ($accion === 'guardar_pedido') {
            $id = intval($_POST['id']);
            $id_cont = intval($_POST['id_contacto']);
            $estado = $_POST['estado'];
            $tipo_entrega = $_POST['tipo_entrega'] ?? 'Local';
            $direccion = $_POST['direccion'] ?? null;
            if ($direccion === '') $direccion = null;
            $id_cont_val = ($id_cont > 0) ? $id_cont : null;
            $user_id = Session::id();
            $items_json = $_POST['items_json'] ?? '[]';
            $items = json_decode($items_json, true) ?: [];
            $valid_items = array_filter($items, fn($it) => intval($it['id_producto'] ?? 0) > 0 && intval($it['cantidad'] ?? 0) > 0);
            if (empty($valid_items)) {
                header("Location: index.php?action=admin&vista=Pedidos&exito=0&error=" . urlencode("Debes agregar al menos un producto al pedido."));
                exit();
            }
            // Determinar estado anterior si es edición
            $ant_estado = null;
            $old_items = [];
            if ($id > 0) {
                $anterior_res = Database::query("SELECT status FROM orders WHERE id=?", [$id]);
                $anterior = Database::getResult($anterior_res);
                $ant_estado = ($anterior && $f = mysqli_fetch_assoc($anterior)) ? $f['status'] : null;
                $old_res = Database::query("SELECT product_id, quantity FROM order_items WHERE order_id = ?", [$id]);
                $old_items = Database::fetchAll($old_res);
            }
            // Validar stock disponible (solo si no es edición de pedido ya Completado)
            if ($id === 0 || $ant_estado !== 'Completado') {
                foreach ($items as $it) {
                    $pid = intval($it['id_producto'] ?? 0);
                    $cant = intval($it['cantidad'] ?? 0);
                    if ($pid <= 0 || $cant <= 0) continue;
                    $stock_res = Database::query("SELECT stock FROM products WHERE id = ?", [$pid]);
                    $stock_row = Database::fetch($stock_res);
                    $stock_actual = $stock_row ? intval($stock_row['stock']) : 0;
                    if ($cant > $stock_actual) {
                        header("Location: index.php?action=admin&vista=$modulo_post&exito=0&error=" . urlencode("Stock insuficiente para uno de los productos. Disponible: $stock_actual, solicitado: $cant."));
                        exit();
                    }
                }
            }
            // Calcular total desde los items (precio_unitario es base, IVA se suma)
            $total = 0;
            foreach ($items as $it) {
                $subBase = floatval($it['cantidad'] ?? 0) * floatval($it['precio_unitario'] ?? 0);
                $ivaRate = floatval($it['iva'] ?? 0);
                $total += $ivaRate > 0 ? round($subBase * (1 + $ivaRate / 100), 2) : $subBase;
            }
            if ($id > 0) {
                Database::query("UPDATE orders SET total=?, contact_id=?, status=?, delivery_type=?, address=? WHERE id=?", [$total, $id_cont_val, $estado, $tipo_entrega, $direccion, $id]);
                // Reemplazar detalles
                Database::query("DELETE FROM order_items WHERE order_id = ?", [$id]);
                foreach ($items as $it) {
                    $id_prod = intval($it['id_producto'] ?? 0);
                    $cantidad = intval($it['cantidad'] ?? 0);
                    $precio = floatval($it['precio_unitario'] ?? 0);
                    $iva_it = floatval($it['iva'] ?? 0);
                    if ($id_prod > 0 && $cantidad > 0) {
                        Database::query("INSERT INTO order_items (order_id, product_id, quantity, unit_price, applied_tax) VALUES (?, ?, ?, ?, ?)", [$id, $id_prod, $cantidad, $precio, $iva_it]);
                    }
                }
                // Ajustar stock según cambio de estado
                if ($ant_estado !== 'Completado' && $estado === 'Completado') {
                    self::ajustarStockPedido($id, 'restar');
                } elseif ($ant_estado === 'Completado' && $estado !== 'Completado') {
                    // Restaurar stock usando los items viejos
                    foreach ($old_items as $oit) {
                        $pid = intval($oit['product_id']);
                        $cant = intval($oit['quantity']);
                        if ($pid > 0 && $cant > 0) {
                            Database::query("UPDATE products SET stock = stock + ? WHERE id = ?", [$cant, $pid]);
                        }
                    }
                } elseif ($ant_estado === 'Completado' && $estado === 'Completado') {
                    // Delta: comparar items viejos vs nuevos para ajustar stock
                    $old_map = [];
                    foreach ($old_items as $oit) {
                        $pid = intval($oit['product_id']);
                        $old_map[$pid] = ($old_map[$pid] ?? 0) + intval($oit['quantity']);
                    }
                    $new_map = [];
                    foreach ($items as $it) {
                        $pid = intval($it['id_producto'] ?? 0);
                        $qty = intval($it['cantidad'] ?? 0);
                        if ($pid > 0 && $qty > 0) {
                            $new_map[$pid] = ($new_map[$pid] ?? 0) + $qty;
                        }
                    }
                    $all_pids = array_unique(array_merge(array_keys($old_map), array_keys($new_map)));
                    foreach ($all_pids as $pid) {
                        $old_qty = $old_map[$pid] ?? 0;
                        $new_qty = $new_map[$pid] ?? 0;
                        $delta = $new_qty - $old_qty;
                        if ($delta > 0) {
                            Database::query("UPDATE products SET stock = stock - ? WHERE id = ?", [$delta, $pid]);
                        } elseif ($delta < 0) {
                            Database::query("UPDATE products SET stock = stock + ? WHERE id = ?", [-$delta, $pid]);
                        }
                    }
                }
                self::logBitacora('Editar pedido', "Editó pedido #$id (total: Bs.$total, estado: $estado, entrega: $tipo_entrega)", 'orders', $id);
            } else {
                Database::query("INSERT INTO orders (total, contact_id, status, delivery_type, address) VALUES (?, ?, ?, ?, ?)", [$total, $id_cont_val, $estado, $tipo_entrega, $direccion]);
                $nuevo_id = Database::insertId();
                foreach ($items as $it) {
                    $id_prod = intval($it['id_producto'] ?? 0);
                    $cantidad = intval($it['cantidad'] ?? 0);
                    $precio = floatval($it['precio_unitario'] ?? 0);
                    $iva_it = floatval($it['iva'] ?? 0);
                    if ($id_prod > 0 && $cantidad > 0) {
                        Database::query("INSERT INTO order_items (order_id, product_id, quantity, unit_price, applied_tax) VALUES (?, ?, ?, ?, ?)", [$nuevo_id, $id_prod, $cantidad, $precio, $iva_it]);
                    }
                }
                if ($estado === 'Completado') {
                    self::ajustarStockPedido($nuevo_id, 'restar');
                }
                self::logBitacora('Crear pedido', "Creó pedido #$nuevo_id (total: Bs.$total, estado: $estado, entrega: $tipo_entrega)", 'orders', $nuevo_id);
            }
            header("Location: index.php?action=admin&vista=Pedidos&exito=1");
            exit();
        }

        if ($accion === 'toggle_estado_producto' && $rol_usuario !== 'vendedor') {
            $id = intval($_POST['id']);
            $actual = $_POST['estado_actual'];
            $nuevo = ($actual === 'Disponible') ? 'Agotado' : 'Disponible';
            if ($actual === 'Disponible') {
                self::verificarClaveConfirmada('Productos', 'Se requiere confirmación con contraseña para desactivar la disponibilidad del producto.');
            }
            Database::query("UPDATE products SET status=? WHERE id=?", [$nuevo, $id]);
            $nom_res = Database::query("SELECT name FROM products WHERE id=?", [$id]);
            $nom_fila = Database::fetch($nom_res);
            $nombre_prod = $nom_fila ? $nom_fila['name'] : "ID $id";
            self::logBitacora('Toggle producto', "Cambió $nombre_prod: $actual → $nuevo", 'products', $id);
            header("Location: index.php?action=admin&vista=Productos&exito=1");
            exit();
        }

        // -------------------- MODULO: CATEGORIAS (Crear y Editar) --------------------
        if ($accion === 'guardar_categoria' && $rol_usuario === 'admin') {
            $id = intval($_POST['id'] ?? 0);
            $nombre = trim($_POST['nombre']);
            $descripcion = trim($_POST['descripcion'] ?? '');
            $orden = intval($_POST['orden'] ?? 0);
            if ($id > 0) {
                Categoria::update($id, ['nombre' => $nombre, 'descripcion' => $descripcion, 'orden' => $orden]);
                self::logBitacora('Editar categoría', "Editó categoría $nombre (ID $id)", 'categories', $id);
            } else {
                Categoria::create(['nombre' => $nombre, 'descripcion' => $descripcion, 'orden' => $orden]);
                self::logBitacora('Crear categoría', "Creó categoría $nombre", 'categories');
            }
            header("Location: index.php?action=admin&vista=Categorias&exito=1");
            exit();
        }

        // -------------------- MODULO: REACTIVAR REGISTROS --------------------
        if ($accion === 'activar' && $rol_usuario !== 'vendedor') {
            $id = intval($_POST['id']);
            $modulo_orig = $_POST['modulo_orig'] ?? $vista;
            if ($modulo_orig === 'Productos') {
                $tabla = 'products';
                $estado_restaurar = 'Disponible';
                $columna_nombre = 'name';
            } elseif ($modulo_orig === 'Documentos') {
                $tabla = 'documents';
                $columna_nombre = 'file_name';
                $estado_restaurar = 'Activo';
            } elseif ($modulo_orig === 'MateriaPrima') {
                $tabla = 'raw_materials';
                $columna_nombre = 'name';
                $estado_restaurar = 'Disponible';
            } elseif ($modulo_orig === 'Perdidas') {
                $tabla = 'losses';
                $columna_nombre = 'reason';
                $estado_restaurar = 'Disponible';
            } elseif ($modulo_orig === 'Personal') {
                $tabla = 'users';
                $columna_nombre = 'name';
                $estado_restaurar = 'Activo';
            } elseif ($modulo_orig === 'Categorias') {
                $tabla = 'categories';
                $columna_nombre = 'name';
                $estado_restaurar = 'Activo';
            } elseif ($modulo_orig === 'Pedidos') {
                $tabla = 'orders';
                $columna_nombre = 'id';
                $estado_restaurar = 'Completado';
            } else {
                $tabla = 'contacts';
                $columna_nombre = 'name';
                $estado_restaurar = 'Activo';
            }

            if (!isset($columna_nombre)) $columna_nombre = 'name';
            $nom_res = Database::query("SELECT $columna_nombre, status FROM $tabla WHERE id=?", [$id]);
            $nom_fila = Database::fetch($nom_res);
            $est_prev = $nom_fila ? ($nom_fila['status'] ?? '') : '';
            $nombre_reg = $nom_fila ? ($modulo_orig === 'Pedidos' ? "Pedido #" . $nom_fila[$columna_nombre] : $nom_fila[$columna_nombre]) : "ID $id";

            if ($tabla === 'losses' && $est_prev === 'Inactivo') {
                $p_res = Database::query("SELECT product_id, quantity FROM losses WHERE id = ?", [$id]);
                $p_row = Database::fetch($p_res);
                if ($p_row) {
                    Database::query("UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?", [intval($p_row['quantity']), intval($p_row['product_id'])]);
                }
            } elseif ($tabla === 'orders' && $est_prev === 'Inactivo' && $estado_restaurar === 'Completado') {
                self::ajustarStockPedido($id, 'restar');
            }

            Database::query("UPDATE $tabla SET status = ? WHERE id = ?", [$estado_restaurar, $id]);
            self::logBitacora('Activar', "Habilitó $nombre_reg ($modulo_orig)", $tabla, $id);
            $redir = $modulo_orig === 'Cliente' ? 'Clientes' : ($modulo_orig === 'Proveedor' ? 'Proveedores' : $modulo_orig);
            header("Location: index.php?action=admin&vista=$redir&exito=1");
            exit();
        }

        // -------------------- MODULO: PERDIDAS E INVENTARIO --------------------
        if ($accion === 'guardar_perdida' && $rol_usuario !== 'vendedor') {
            $id = intval($_POST['id'] ?? 0);
            $id_producto = intval($_POST['id_producto'] ?? 0);
            $cantidad = intval($_POST['cantidad'] ?? 0);
            $motivo = trim($_POST['motivo'] ?? '');
            $fecha = trim($_POST['fecha'] ?? '');
            if ($fecha === '') $fecha = null;
            if ($id_producto > 0 && $cantidad > 0 && $motivo) {
                $nom_res = Database::query("SELECT name, stock FROM products WHERE id=?", [$id_producto]);
                $nom_fila = Database::fetch($nom_res);
                $nombre_prod = $nom_fila ? $nom_fila['name'] : "ID $id_producto";
                $stock_actual = $nom_fila ? intval($nom_fila['stock']) : 0;

                if ($id > 0) {
                    $old_res = Database::query("SELECT product_id, quantity, status FROM losses WHERE id = ?", [$id]);
                    $old_p = Database::fetch($old_res);
                    $est_actual = $old_p ? ($old_p['status'] ?? 'Disponible') : 'Disponible';
                    $old_prod_id = $old_p ? intval($old_p['product_id']) : 0;
                    $old_cant = $old_p ? intval($old_p['quantity']) : 0;

                    $stock_disp = $stock_actual + (($est_actual !== 'Inactivo' && $old_prod_id === $id_producto) ? $old_cant : 0);
                    if ($est_actual !== 'Inactivo' && $cantidad > $stock_disp) {
                        header("Location: index.php?action=admin&vista=Perdidas&exito=0&error=" . urlencode("La cantidad perdida ($cantidad) supera el stock disponible ($stock_disp) de $nombre_prod."));
                        exit();
                    }
                    if ($est_actual !== 'Inactivo' && $old_prod_id > 0 && $old_cant > 0) {
                        Database::query("UPDATE products SET stock = stock + ? WHERE id = ?", [$old_cant, $old_prod_id]);
                    }
                    if ($fecha) {
                        Database::query("UPDATE losses SET product_id=?, quantity=?, reason=?, recorded_at=? WHERE id=?", [$id_producto, $cantidad, $motivo, $fecha . ' 12:00:00', $id]);
                    } else {
                        Database::query("UPDATE losses SET product_id=?, quantity=?, reason=? WHERE id=?", [$id_producto, $cantidad, $motivo, $id]);
                    }
                    if ($est_actual !== 'Inactivo') {
                        Database::query("UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?", [$cantidad, $id_producto]);
                    }
                    self::logBitacora('Editar pérdida', "Editó pérdida #$id: $cantidad uds de $nombre_prod ($motivo)", 'losses', $id);
                } else {
                    if ($cantidad > $stock_actual) {
                        header("Location: index.php?action=admin&vista=Perdidas&exito=0&error=" . urlencode("La cantidad perdida ($cantidad) supera el stock actual ($stock_actual) de $nombre_prod."));
                        exit();
                    }
                    if ($fecha) {
                        Database::query(
                            "INSERT INTO losses (product_id, quantity, reason, recorded_at) VALUES (?, ?, ?, ?)",
                            [$id_producto, $cantidad, $motivo, $fecha . ' 12:00:00']
                        );
                    } else {
                        Database::query(
                            "INSERT INTO losses (product_id, quantity, reason) VALUES (?, ?, ?)",
                            [$id_producto, $cantidad, $motivo]
                        );
                    }
                    $nuevo_id = Database::insertId();
                    Database::query(
                        "UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?",
                        [$cantidad, $id_producto]
                    );
                    self::logBitacora('Registrar pérdida', "Registró pérdida: $cantidad uds de $nombre_prod ($motivo)", 'losses', $nuevo_id);
                }
            }
            header("Location: index.php?action=admin&vista=Perdidas&exito=1");
            exit();
        }

        // -------------------- MODULO: CONFIGURACION DEL SISTEMA (IVA y Redes) --------------------
        if ($accion === 'guardar_config' && $rol_usuario !== 'vendedor') {
            self::verificarClaveConfirmada(urlencode('Configuración'), 'Se requiere confirmación con contraseña para guardar la configuración.');
            $nueva_tasa = floatval($_POST['tasa_iva'] ?? 0);
            if ($nueva_tasa < 0) $nueva_tasa = 0;
            if ($nueva_tasa > 100) $nueva_tasa = 100;
            
            Database::query("INSERT INTO system_config (config_key, config_value) VALUES ('tasa_iva', ?) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)", [(string)$nueva_tasa]);
            
            $campos_redes = ['social_whatsapp', 'social_instagram', 'social_facebook', 'social_tiktok'];
            foreach($campos_redes as $c) {
                $v = $_POST[$c] ?? '';
                Database::query("INSERT INTO system_config (config_key, config_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)", [$c, $v]);
            }

            self::logBitacora('Configurar', "Actualizó la configuración general", 'system_config');
            header("Location: index.php?action=admin&vista=" . urlencode('Configuración') . "&exito=1");
            exit();
        }

        if ($accion === 'eliminar_perdida' && $rol_usuario !== 'vendedor') {
            $id = intval($_POST['id']);
            $p_res = Database::query("SELECT l.product_id, l.quantity, l.status, CONCAT(pr.name, ' (', l.quantity, ' uds)') as label FROM losses l JOIN products pr ON l.product_id = pr.id WHERE l.id=?", [$id]);
            $p_fila = Database::fetch($p_res);
            $nombre_ref = $p_fila ? $p_fila['label'] : "ID $id";
            if ($p_fila && ($p_fila['status'] ?? 'Disponible') !== 'Inactivo') {
                Database::query("UPDATE products SET stock = stock + ? WHERE id = ?", [intval($p_fila['quantity']), intval($p_fila['product_id'])]);
            }
            Database::query("UPDATE losses SET status = 'Inactivo' WHERE id = ?", [$id]);
            self::logBitacora('Desactivar', "Desactivó pérdida: $nombre_ref", 'losses', $id);
            header("Location: index.php?action=admin&vista=Perdidas&exito=1");
            exit();
        }

        // -------------------- MODULO: DOCUMENTOS (Subir y Desactivar Archivos) --------------------
        if ($accion === 'guardar_documento' && $rol_usuario !== 'vendedor') {
            $id_contacto = !empty($_POST['id_contacto']) ? intval($_POST['id_contacto']) : null;
            $nombre_archivo = trim($_POST['nombre_archivo']);
            $tipo = $_POST['tipo'] ?? 'Otro';
            $id_usuario = Session::id();
            $archivo_real = '';

            if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK) {
                $max_size = 10 * 1024 * 1024;
                if ($_FILES['archivo']['size'] > $max_size) {
                    header("Location: index.php?action=admin&vista=Documentos&exito=0&error=" . urlencode("El archivo supera el tamaño máximo de 10MB."));
                    exit();
                }
                $ext = strtolower(pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['xlsx', 'xls', 'pdf', 'png', 'jpg', 'jpeg'])) {
                    header("Location: index.php?action=admin&vista=Documentos&exito=0&error=" . urlencode("Solo se permiten archivos Excel (.xlsx, .xls), PDF o imágenes."));
                    exit();
                }
                $archivo_real = time() . '_' . uniqid() . '.' . $ext;
                $destino = __DIR__ . '/../../public/uploads/documentos/' . $archivo_real;
                if (!move_uploaded_file($_FILES['archivo']['tmp_name'], $destino)) {
                    header("Location: index.php?action=admin&vista=Documentos&exito=0&error=" . urlencode("Error al subir el archivo."));
                    exit();
                }
            } else {
                header("Location: index.php?action=admin&vista=Documentos&exito=0&error=" . urlencode("Debes seleccionar un archivo."));
                exit();
            }

            $data = [
                'id_contacto' => $id_contacto,
                'nombre_archivo' => $nombre_archivo,
                'archivo_real' => $archivo_real,
                'tipo' => $tipo,
                'id_usuario' => $id_usuario,
            ];
            $nuevo_id = Documento::create($data);
            self::logBitacora('Subir documento', "Subió documento $nombre_archivo ($tipo)", 'documents', $nuevo_id);
            header("Location: index.php?action=admin&vista=Documentos&exito=1");
            exit();
        }

        if ($accion === 'eliminar_documento' && $rol_usuario !== 'vendedor') {
            $id = intval($_POST['id']);
            $doc = Documento::getById($id);
            $nombre_doc = $doc ? $doc['file_name'] : "ID $id";
            Documento::delete($id);
            self::logBitacora('Desactivar documento', "Desactivó documento $nombre_doc", 'documents', $id);
            header("Location: index.php?action=admin&vista=Documentos&exito=1");
            exit();
        }

        // -------------------- MODULO: MI PERFIL --------------------
        if ($accion === 'guardar_perfil') {
            $id = Session::id();
            if ($id) {
                $nombre = trim($_POST['nombre']);
                $correo = trim($_POST['correo']);
                $clave = $_POST['clave'] ?? '';
                $dup_email = Database::fetchColumn("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?", [$correo, $id]);
                if ($dup_email > 0) {
                    header("Location: index.php?action=admin&exito=0&error=" . urlencode("El correo '$correo' ya está registrado por otro usuario."));
                    exit();
                }
                if ($clave) {
                    $clave_hash = password_hash($clave, PASSWORD_DEFAULT);
                    Database::query("UPDATE users SET name=?, email=?, password=? WHERE id=?", [$nombre, $correo, $clave_hash, $id]);
                } else {
                    Database::query("UPDATE users SET name=?, email=? WHERE id=?", [$nombre, $correo, $id]);
                }
                Session::set('nombre', $nombre);
                Session::set('correo', $correo);
                self::logBitacora('Editar perfil', "Editó su propio perfil (ID $id)", 'users', $id);
            }
            header("Location: index.php?action=admin&exito=1");
            exit();
        }

    }

    // ============================================================
    // MODULO: REPORTES EN PDF (Dompdf)
    // ============================================================
    public static function descargarPDF() {
        Session::redirectIfNotAdmin();
        if (Session::rol() === 'vendedor') {
            header("Location: index.php?action=admin");
            exit();
        }
        $tipo = $_GET['tipo'] ?? '';
        require_once __DIR__ . '/../../vendor/autoload.php';

        $reportes = [
            'R. Clientes' => [
                'titulo'  => 'Reporte de Clientes',
                'headers' => ['Cliente', 'Teléfono', 'Correo', 'Pedidos', 'Total Gastado', 'Ticket Prom.', 'Última Compra'],
                'fila'    => fn($r) => [
                    $r['name'] ?? '', $r['phone'] ?? '', $r['email'] ?? '', $r['total_orders'] ?? 0,
                    'Bs. ' . number_format($r['total_spent'] ?? 0, 2),
                    'Bs. ' . number_format($r['avg_ticket'] ?? 0, 2),
                    !empty($r['last_purchase']) ? date('d/m/Y', strtotime($r['last_purchase'])) : 'N/A',
                ],
            ],
            'R. IVA' => [
                'titulo'  => 'Reporte de IVA',
                'headers' => ['Período', 'Pedidos', 'Ventas Gravadas', 'Ventas Exentas', 'IVA Generado', 'Total Facturado'],
                'fila'    => fn($r) => [
                    $r['month_period'] ?? '', $r['order_count'] ?? 0,
                    'Bs. ' . number_format($r['taxed_sales'] ?? 0, 2),
                    'Bs. ' . number_format($r['exempt_sales'] ?? 0, 2),
                    'Bs. ' . number_format($r['tax_generated'] ?? 0, 2),
                    'Bs. ' . number_format($r['total'] ?? 0, 2),
                ],
            ],
            'Bitácora' => [
                'titulo'  => 'Bitácora del Sistema',
                'headers' => ['Fecha', 'Acción', 'Descripción', 'Usuario'],
                'fila'    => fn($r) => [
                    !empty($r['created_at']) ? date('d/m/Y H:i', strtotime($r['created_at'])) : 'N/A',
                    $r['action'] ?? '', $r['description'] ?? '', $r['user_name'] ?? 'Sistema',
                ],
            ],
            'R. Perdidas' => [
                'titulo'  => 'Reporte de Perdidas',
                'headers' => ['Producto', 'Cantidad', 'Costo Pérdida', 'Motivo', 'Fecha'],
                'fila'    => fn($r) => [
                    $r['product_name'] ?? '', intval($r['quantity'] ?? 0) . ' uds',
                    'Bs. ' . number_format($r['total_cost'] ?? 0, 2),
                    $r['reason'] ?? '', $r['date_fmt'] ?? '',
                ],
            ],
        ];

        $seleccion = ($tipo === 'todos') ? ['R. Clientes', 'R. IVA', 'Bitácora'] : (isset($reportes[$tipo]) ? [$tipo] : []);
        if (empty($seleccion)) {
            header('Content-Type: text/plain');
            echo 'Tipo de reporte no válido.';
            exit();
        }

        $titulo_doc = ($tipo === 'todos') ? 'Reporte Unificado' : $reportes[$tipo]['titulo'];
        $html = '<html><head><meta charset="UTF-8"><style>
            body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#111}
            h1{font-size:16px;margin:0 0 4px}
            h2{font-size:12px;margin:16px 0 6px;border-bottom:1px solid #333;padding-bottom:2px}
            .meta{font-size:9px;color:#555;margin:0 0 12px}
            table{width:100%;border-collapse:collapse;margin-top:6px}
            th,td{border:1px solid #ccc;padding:5px 7px;text-align:left;font-size:9px}
            th{background:#eee;font-weight:bold}
            .total{font-weight:bold;margin-top:8px;font-size:10px}
            .pb{page-break-before:always}
        </style></head><body>';
        $html .= "<h1>$titulo_doc</h1><p class=\"meta\">Generado: " . date('d/m/Y H:i') . '</p>';

        foreach ($seleccion as $idx => $clave) {
            $conf = $reportes[$clave];
            $rows = Database::fetchAll(Database::query(self::getQueryForVista($clave)['sql']));
            if ($idx > 0) $html .= '<div class="pb"></div>';
            if ($tipo === 'todos') $html .= '<h2>' . $conf['titulo'] . '</h2>';
            $html .= '<table><thead><tr>';
            foreach ($conf['headers'] as $h) $html .= "<th>$h</th>";
            $html .= '</tr></thead><tbody>';
            foreach ($rows as $r) {
                $html .= '<tr>';
                foreach (($conf['fila'])($r) as $v) $html .= '<td>' . htmlspecialchars((string)$v) . '</td>';
                $html .= '</tr>';
            }
            $html .= '</tbody></table><p class="total">Total de registros: ' . count($rows) . '</p>';
        }
        $html .= '</body></html>';

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $dompdf->stream("$titulo_doc.pdf", ['Attachment' => false]);
        exit();
    }
}