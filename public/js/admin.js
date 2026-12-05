// ============================================================
// MODULO: BANCOS DE VENEZUELA Y DATOS DE PAGO MOVIL
// ============================================================
window._BANCOS_VENEZUELA = [
    { codigo: "0102", nombre: "0102 - BANCO DE VENEZUELA" },
    { codigo: "0104", nombre: "0104 - BANCO VENEZOLANO DE CREDITO" },
    { codigo: "0105", nombre: "0105 - BANCO MERCANTIL" },
    { codigo: "0108", nombre: "0108 - BBVA PROVINCIAL" },
    { codigo: "0114", nombre: "0114 - BANCARIBE" },
    { codigo: "0115", nombre: "0115 - BANCO EXTERIOR" },
    { codigo: "0128", nombre: "0128 - BANCO CARONÍ" },
    { codigo: "0134", nombre: "0134 - BANESCO" },
    { codigo: "0137", nombre: "0137 - BANCO SOFITASA" },
    { codigo: "0138", nombre: "0138 - BANCO PLAZA" },
    { codigo: "0146", nombre: "0146 - BANGENTE" },
    { codigo: "0151", nombre: "0151 - BANCO FONDO COMÚN" },
    { codigo: "0156", nombre: "0156 - 100% BANCO" },
    { codigo: "0157", nombre: "0157 - DELSUR BANCO UNIVERSAL" },
    { codigo: "0163", nombre: "0163 - BANCO DEL TESORO" },
    { codigo: "0168", nombre: "0168 - BANCRECER" },
    { codigo: "0169", nombre: "0169 - R4 BANCO MICROFINANCIERO C.A." },
    { codigo: "0171", nombre: "0171 - BANCO ACTIVO" },
    { codigo: "0172", nombre: "0172 - BANCAMIGA BANCO UNIVERSAL, C.A." },
    { codigo: "0174", nombre: "0174 - BANPLUS" },
    { codigo: "0175", nombre: "0175 - BANCO DIGITAL DE LOS TRABAJADORES, BANCO UNIVERSAL" },
    { codigo: "0177", nombre: "0177 - BANFANB" },
    { codigo: "0178", nombre: "0178 - N58 BANCO DIGITAL BANCO MICROFINANCIERO S A" },
    { codigo: "0191", nombre: "0191 - BANCO NACIONAL DE CREDITO" },
    { codigo: "0601", nombre: "0601 - INSTITUTO MUNICIPAL DE CREDITO POPULAR" }
];

function getBloqueDatosPagoHtml() {
    let opts = '<option value="">-- Seleccionar Banco --</option>';
    window._BANCOS_VENEZUELA.forEach(function(b) {
        opts += '<option value="' + b.nombre + '">' + b.nombre + '</option>';
    });

    return `
    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px; margin-top:10px; margin-bottom:8px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; padding-bottom:4px; border-bottom:1px solid #e2e8f0;">
            <span style="font-size:0.82rem; font-weight:700; color:#1e293b;"><i class="bi bi-bank me-1 text-danger"></i> Datos Bancarios (Transferencia)</span>
            <span class="badge bg-secondary-subtle text-secondary" style="font-size:0.68rem;">Venezuela</span>
        </div>
        <div class="campo-form" style="margin-bottom:6px;">
            <label style="font-size:0.75rem;">Banco</label>
            <select name="banco" id="f_banco" onchange="autoCompletarCuentaBancaria(this.value)">
                ${opts}
            </select>
        </div>
        <div class="campo-form" style="margin-bottom:6px;">
            <label style="font-size:0.75rem;">Número de Cuenta (20 dígitos)</label>
            <input type="text" name="cuenta_bancaria" id="f_cuenta_bancaria" maxlength="20" placeholder="01020000000000000000" style="font-family:monospace; letter-spacing:1px;" oninput="validarCuenta20(this)">
            <small id="cuenta-helper" class="text-muted" style="font-size:0.7rem;">0 / 20 dígitos</small>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:10px; margin-bottom:6px; padding-top:6px; border-top:1px dashed #cbd5e1;">
            <span style="font-size:0.8rem; font-weight:700; color:#334155;"><i class="bi bi-phone me-1 text-primary"></i> Pago Móvil</span>
            <button type="button" class="btn btn-sm btn-link text-decoration-none p-0" style="font-size:0.72rem; color:var(--color-primario);" onclick="copiarDatosAPagoMovil()">
                <i class="bi bi-arrow-down-short"></i> Copiar banco/tel/cédula
            </button>
        </div>

        <div class="campo-form" style="margin-bottom:6px;">
            <label style="font-size:0.75rem;">Banco Pago Móvil</label>
            <select name="pago_movil_banco" id="f_pago_movil_banco">
                ${opts}
            </select>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
            <div class="campo-form" style="margin-bottom:0;">
                <label style="font-size:0.75rem;">Teléfono Pago Móvil</label>
                <input type="text" name="pago_movil_telefono" id="f_pago_movil_telefono" placeholder="Ej: 04141234567" maxlength="15">
            </div>
            <div class="campo-form" style="margin-bottom:0;">
                <label style="font-size:0.75rem;">Cédula / RIF Pago Móvil</label>
                <input type="text" name="pago_movil_cedula" id="f_pago_movil_cedula" placeholder="Ej: V-12345678" maxlength="20">
            </div>
        </div>
    </div>`;
}

function syncCedula() {
    const pref = document.getElementById('prefijo_cedula') ? document.getElementById('prefijo_cedula').value : '';
    const num = document.getElementById('num_cedula') ? document.getElementById('num_cedula').value.trim() : '';
    const hidden = document.getElementById('cedula_hidden');
    if (hidden) {
        hidden.value = num ? (pref + num) : '';
    }
}

function autoCompletarCuentaBancaria(bancoNombre) {
    if (!bancoNombre) return;
    const match = bancoNombre.match(/^(\d{4})/);
    if (!match) return;
    const cod = match[1];
    const cta = document.getElementById('f_cuenta_bancaria');
    if (!cta) return;
    let digits = cta.value.replace(/\D/g, '');
    if (digits.length <= 4) {
        cta.value = cod;
    } else {
        cta.value = cod + digits.slice(4);
    }
    validarCuenta20(cta);
}

function validarCuenta20(el) {
    el.value = el.value.replace(/\D/g, '').slice(0, 20);
    const helper = document.getElementById('cuenta-helper');
    if (helper) {
        if (el.value.length === 20) {
            helper.className = 'text-success fw-bold';
            helper.textContent = '20 de 20 dígitos completados';
        } else if (el.value.length > 0) {
            helper.className = 'text-muted';
            helper.textContent = el.value.length + ' / 20 dígitos (Faltan ' + (20 - el.value.length) + ')';
        } else {
            helper.className = 'text-muted';
            helper.textContent = '0 / 20 dígitos';
        }
    }
}

function copiarDatosAPagoMovil() {
    const b = document.getElementById('f_banco');
    if (b && b.value) {
        const pmB = document.getElementById('f_pago_movil_banco');
        if (pmB) pmB.value = b.value;
    }
    const t = document.querySelector('#campos-dinamicos input[name="telefono"]');
    if (t && t.value) {
        const pmT = document.getElementById('f_pago_movil_telefono');
        if (pmT) pmT.value = t.value;
    }
    const c = document.getElementById('cedula_hidden');
    if (c && c.value) {
        const pmC = document.getElementById('f_pago_movil_cedula');
        if (pmC) pmC.value = c.value;
    }
}

// ============================================================
// MODULO: FORMULARIOS MODALES DINAMICOS (Crear por Modulo)
// ============================================================
function abrirModal(tipo) {
    _claveConfirmadaParaEnvio = false;
    const modal = document.getElementById('modal-crud');
    const campos = document.getElementById('campos-dinamicos');
    const id = document.getElementById('f-id');
    const accion = document.getElementById('f-accion');
    const modulo = document.getElementById('f-modulo');

    id.value = 0;
    modulo.value = tipo;
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    const titulos = { 'Categorias': 'Nueva Categoria', 'Perdidas': 'Registrar Perdida', 'Productos': 'Nuevo Producto', 'MateriaPrima': 'Nuevo Insumo', 'Pedidos': 'Nuevo Pedido', 'Clientes': 'Nuevo Cliente', 'Proveedores': 'Nuevo Proveedor', 'Personal': 'Nuevo Usuario', 'Documentos': 'Subir Archivo / Comprobante' };
    document.getElementById('modal-titulo').innerText = titulos[tipo] || "Nuevo " + tipo;

    setTimeout(() => { const fi = campos.querySelector('input[type="text"], input[type="number"]'); if(fi) fi.focus(); }, 100);

    if (tipo === 'Categorias') {
        accion.value = 'guardar_categoria';
        campos.innerHTML = `
            <div class="campo-form"><label>Nombre de la Categoria</label><input type="text" name="nombre" required></div>
            <div class="campo-form"><label>Descripcion (opcional)</label><input type="text" name="descripcion" placeholder="Ej: Productos fritos y empanizados"></div>
            <div class="campo-form"><label>Orden de visualizacion</label><input type="number" name="orden" value="0" min="0"></div>`;
    } else if (tipo === 'Productos') {
        accion.value = 'guardar_producto';
        campos.innerHTML = `
            <div class="grid-formulario ocupa-2" style="grid-template-columns:1.5fr 1fr 1.5fr;">
                <div class="campo-form"><label>Nombre del Producto</label><input type="text" name="nombre" required></div>
                <div class="campo-form"><label>Codigo</label><input type="text" name="codigo" placeholder="Ej: PROD-001"></div>
                <div class="campo-form"><label>Categoria</label>
                    <div class="custom-select-wrapper" style="width:100%;border:1px solid #94a3b8;border-radius:5px;padding:6px 10px;min-height:36px;box-sizing:border-box;">
                        <div class="custom-select-display" id="display-cat">Seleccionar</div>
                        <select name="categoria_id" class="custom-select-real" required onchange="document.getElementById('display-cat').innerText=this.options[this.selectedIndex].text">
                            ${window._CAT_OPTS}
                        </select>
                        <i class="bi bi-chevron-down custom-select-arrow"></i>
                    </div>
                </div>
            </div>
            <div class="grid-formulario ocupa-2">
                <div class="campo-form">
                    <label>Precio Base <strong>($)</strong></label>
                    <div class="input-grupo">
                        <span class="input-addon" style="background:#a7ecc3;color:#166534;border-color:#86efac;">$</span>
                        <input type="number" name="precio_usd" id="precio_usd" step="0.01" placeholder="0.00" required oninput="convertirPrecio(this,'usd')" onchange="convertirPrecio(this,'usd')">
                    </div>
                </div>
                <div class="campo-form">
                    <label>Precio Base <strong>(Bs.)</strong></label>
                    <div class="input-grupo">
                        <span class="input-addon" style="background:#a7ecc3;color:#166534;border-color:#86efac;">Bs</span>
                        <input type="number" step="0.01" name="precio" id="precio_bs" placeholder="0.00" oninput="convertirPrecio(this,'bs')" onchange="convertirPrecio(this,'bs')">
                    </div>
                    <span class="etiqueta-conversion">Tasa: <span id="tasa-display">${window.TASA_VAL}</span> Bs/$</span>
                </div>
            </div>
            <div class="grid-formulario ocupa-2" style="grid-template-columns:1fr 1fr 1.2fr;">
                <div class="campo-form"><label>Stock Actual</label><input type="number" name="stock" required></div>
                <div class="campo-form"><label>Stock Mínimo</label><input type="number" name="stock_minimo" value="10" required></div>
                <div class="campo-form"><label>IVA</label>
                    <div style="display:flex;align-items:center;gap:8px;height:36px;">
                        <input type="checkbox" name="aplica_iva" id="f-aplica-iva" value="1" style="width:18px;height:18px;cursor:pointer;">
                        <label for="f-aplica-iva" style="font-size:0.85rem;cursor:pointer;margin:0;">${window._IVA_LABEL}</label>
                    </div>
                </div>
            </div>
            <div class="grid-formulario ocupa-2">
                <div class="campo-form"><label>Tipo</label>
                    <div class="custom-select-wrapper" style="width:100%;border:1px solid #94a3b8;border-radius:5px;padding:6px 10px;min-height:36px;box-sizing:border-box;">
                        <div class="custom-select-display" id="display-tipo">Elaboración</div>
                        <select name="tipo" class="custom-select-real" onchange="document.getElementById('display-tipo').innerText=this.options[this.selectedIndex].text;actualizarLabelCosto(this.value)">
                            <option value="Elaboracion">Elaboración</option>
                            <option value="Sin elaboracion">Sin elaboración</option>
                        </select>
                        <i class="bi bi-chevron-down custom-select-arrow"></i>
                    </div>
                </div>
                <div class="campo-form">
                    <label>Peso / Medida</label>
                    <div class="input-grupo">
                        <input type="number" name="val_peso" step="0.01" placeholder="Cant." style="flex:1.2;min-width:0;border-radius:5px 0 0 5px!important;">
                        <div class="custom-select-wrapper">
                            <div class="custom-select-display" id="display-u">kg</div>
                            <select name="unidad_peso" class="custom-select-real" onchange="document.getElementById('display-u').innerText=this.value">
                                <option value="g">g</option>
                                <option value="kg" selected>kg</option>
                                <option value="litros">litros</option>
                                <option value="unidades">unidades</option>
                                <option value="bultos">bultos</option>
                            </select>
                            <i class="bi bi-chevron-down custom-select-arrow"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="grid-formulario ocupa-2">
                <div class="campo-form"><label id="label-costo-usd">Costo de Fabricación <strong>($)</strong></label>
                    <div class="input-grupo">
                        <span class="input-addon-costo">$</span>
                        <input type="number" name="costo_usd" id="costo_usd" step="0.01" placeholder="0.00" oninput="convertirCosto(this,'usd')" onchange="convertirCosto(this,'usd')">
                    </div>
                </div>
                <div class="campo-form"><label id="label-costo-bs">Costo de Fabricación <strong>(Bs.)</strong></label>
                    <div class="input-grupo">
                        <span class="input-addon-costo">Bs</span>
                        <input type="number" step="0.01" name="costo" id="costo_bs" placeholder="0.00" oninput="convertirCosto(this,'bs')" onchange="convertirCosto(this,'bs')">
                    </div>
                </div>
            </div>
            <div class="grid-formulario ocupa-2">
                <div class="campo-form">
                    <label style="font-size:0.7rem;margin-bottom:3px;">Imagen del Producto</label>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <label for="upload-file" class="btn btn-outline-secondary btn-sm" style="cursor:pointer;display:inline-flex;align-items:center;gap:4px;font-weight:600;font-size:0.75rem;">
                            <i class="bi bi-image"></i> Subir
                        </label>
                        <input type="file" id="upload-file" name="imagen" accept="image/*" style="display:none;" onchange="previewImage(this);">
                        <div id="preview-container" style="display:none;vertical-align:middle;"><img id="img-preview" src="" style="width:40px;height:40px;border-radius:6px;object-fit:cover;border:1px solid #e2e8f0;vertical-align:middle;"></div>
                        <input type="hidden" name="img_actual" id="f-img-actual">
                    </div>
                </div>
                <div class="campo-form"><label style="font-size:0.7rem;margin-bottom:3px;">Descripcion Corta</label><input type="text" name="descripcion" placeholder="Ej: Masa crujiente con queso"></div>
            </div>`;
    } else if (tipo === 'MateriaPrima') {
        accion.value = 'guardar_materiaprima';
        campos.innerHTML = `
            <div class="campo-form"><label>Nombre del Ingrediente</label><input type="text" name="nombre" required></div>
            <div class="campo-form"><label>Cantidad en Stock</label><input type="number" step="0.01" name="cantidad" required></div>
            <div class="campo-form"><label>Cantidad Mínima</label><input type="number" step="0.01" name="minimo" value="5" required></div>
            <div class="campo-form"><label>Unidad de Medida</label>
                <div class="custom-select-wrapper" style="width:100%;border:1px solid #94a3b8;border-radius:5px;padding:6px 10px;min-height:36px;box-sizing:border-box;">
                    <div class="custom-select-display" id="display-u-mp">Kilogramos (kg)</div>
                    <select name="unidad" class="custom-select-real" onchange="document.getElementById('display-u-mp').innerText=this.options[this.selectedIndex].text">
                        <option value="g">Gramos (g)</option>
                        <option value="kg" selected>Kilogramos (kg)</option>
                        <option value="litros">Litros (l)</option>
                        <option value="uds">Unidades (uds)</option>
                        <option value="paq">Paquetes (paq)</option>
                        <option value="bultos">Bultos</option>
                    </select>
                    <i class="bi bi-chevron-down custom-select-arrow"></i>
                </div>
            </div>
            <div class="campo-form"><label>Proveedor (opcional)</label>
                <select name="id_proveedor" id="sel-proveedor-mp">
                    <option value="">-- Sin proveedor --</option>
                </select>
            </div>`;
        // Llenar el select de proveedores con datos pre-cargados
        var selProv = document.getElementById('sel-proveedor-mp');
        if (selProv && window._PROVEEDORES) {
            window._PROVEEDORES.forEach(function(p) {
                var opt = document.createElement('option');
                opt.value = p.id;
                opt.textContent = p.id_number ? (p.name + ' (' + p.id_number + ')') : p.name;
                selProv.appendChild(opt);
            });
        }
    } else if (tipo === 'Personal') {
        accion.value = 'guardar_usuario';
        campos.innerHTML = `
            <div class="campo-form"><label>Nombre Completo</label><input type="text" name="nombre" required></div>
            <div class="campo-form">
                <label>Cédula de Identidad <span class="text-danger">*</span></label>
                <div style="display:flex;gap:6px;">
                    <select id="prefijo_cedula" style="max-width:75px;" onchange="syncCedula()">
                        <option value="V-">V-</option>
                        <option value="E-">E-</option>
                    </select>
                    <input type="text" id="num_cedula" placeholder="12345678" oninput="syncCedula()" style="font-family:monospace;" required>
                </div>
                <input type="hidden" name="cedula" id="cedula_hidden">
                <small class="text-muted" style="font-size:0.72rem;">Permite diferenciar trabajadores con el mismo nombre.</small>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <div class="campo-form"><label>Teléfono</label><input type="text" name="telefono" placeholder="04121234567"></div>
                <div class="campo-form"><label>Correo Electrónico</label><input type="email" name="correo" required></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <div class="campo-form">
                    <label id="label_clave_personal">Contraseña de Acceso</label>
                    <div style="position:relative;">
                        <input type="password" name="clave" id="f_clave_personal" minlength="6" placeholder="Mínimo 6 caracteres" required style="width:100%;padding-right:32px;box-sizing:border-box;">
                        <button type="button" onclick="togglePassVisibility('f_clave_personal', this)" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;color:#64748b;cursor:pointer;padding:2px 4px;font-size:0.85rem;" title="Mostrar/Ocultar contraseña">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <small id="help_clave_personal" class="text-muted" style="font-size:0.72rem;">Clave para que el usuario inicie sesión.</small>
                </div>
                <div class="campo-form"><label>Asignar Rol</label>
                    <select name="rol"><option value="vendedor">Vendedor</option><option value="trabajador">Trabajador</option><option value="admin">Administrador</option></select>
                </div>
            </div>
            ${getBloqueDatosPagoHtml()}`;
        syncCedula();
    } else if (tipo === 'Pedidos') {
        accion.value = 'guardar_pedido';
        campos.innerHTML = `
            <div class="campo-form"><label>Cliente</label>
                <select name="id_contacto" onchange="onClienteChange(this)">
                    <option value="0">Mostrador (General)</option>
                    <optgroup label="--- Regular ---">
                    ${window._CLIENTES_REG}
                    </optgroup>
                    <optgroup label="--- Negocio ---">
                    ${window._CLIENTES_NEG}
                    </optgroup>
                </select></div>
            <div class="campo-form"><label>Tipo de Entrega</label>
                <select name="tipo_entrega" onchange="toggleDireccion(this.value)">
                    <option value="Local">Local / Para llevar</option>
                    <option value="Negocio externo">Negocio externo</option>
                </select></div>
            <div class="campo-form" id="campo-direccion" style="display:none;">
                <label>Direccion</label>
                <textarea name="direccion" rows="2" placeholder="Direccion completa del domicilio..."></textarea></div>
            <hr style="margin:0.75rem 0;border-color:#e2e8f0;">
            <div class="campo-form" style="margin-bottom:0;">
                <div style="display:grid;grid-template-columns:1fr 50px 70px 70px auto;grid-template-rows:auto auto;gap:2px 6px;">
                    <span style="font-size:0.7rem;font-weight:600;color:#475569;grid-row:1;grid-column:1;">Producto</span>
                    <span style="font-size:0.7rem;font-weight:600;color:#475569;grid-row:1;grid-column:2;text-align:center;">Cant</span>
                    <span style="font-size:0.7rem;font-weight:600;color:#475569;grid-row:1;grid-column:3;text-align:center;">Bs/U</span>
                    <span style="font-size:0.7rem;font-weight:600;color:#475569;grid-row:1;grid-column:4;text-align:right;">Total</span>
                    <span style="grid-row:1;grid-column:5;"></span>
                    <select id="sel-producto-pedido" style="grid-row:2;grid-column:1;padding:6px 10px;border:1px solid #94a3b8;border-radius:6px;font-size:0.85rem;height:36px;width:100%;box-sizing:border-box;">
                        <option value="">Seleccionar...</option>
                        ${window._PROD_PEDIDO_OPTS}
                    </select>
                    <input type="number" id="cant-item-pedido" min="1" value="1" oninput="calcularTotalItem()" style="grid-row:2;grid-column:2;padding:6px 4px;border:1px solid #94a3b8;border-radius:6px;font-size:0.85rem;height:36px;width:100%;box-sizing:border-box;text-align:center;">
                    <input type="number" id="precio-item-pedido" step="0.01" min="0" oninput="calcularTotalItem()" style="grid-row:2;grid-column:3;padding:6px 4px;border:1px solid #94a3b8;border-radius:6px;font-size:0.85rem;height:36px;width:100%;box-sizing:border-box;text-align:center;" placeholder="0.00">
                    <span id="total-item-preview" style="grid-row:2;grid-column:4;display:flex;align-items:center;justify-content:flex-end;font-size:0.85rem;font-weight:700;color:var(--color-primario);height:36px;padding:0 4px;">0.00</span>
                    <button type="button" onclick="addItemPedido()" class="btn btn-sm btn-marca" style="grid-row:2;grid-column:5;height:36px;white-space:nowrap;">
                        <i class="bi bi-plus-lg"></i> Agregar
                    </button>
                </div></div>
            <div id="lista-items-pedido-form" style="margin:0.5rem 0;">
                <table class="table table-sm mb-1" style="font-size:0.8rem;">
                    <thead><tr><th>Producto</th><th>Cant</th><th>Bs/U</th><th>Base</th><th>IVA</th><th>Total</th><th style="width:32px;"></th></tr></thead>
                    <tbody id="items-pedido-body"></tbody>
                </table>
            </div>
            <div style="padding:0.5rem;background:#f8fafc;border-radius:6px;margin-bottom:0.75rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.8rem;">
                    <span>SUBTOTAL (Base):</span>
                    <span id="subtotal-sin-iva" style="font-weight:600;">Bs. 0.00</span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.8rem;color:#64748b;">
                    <span id="iva-label">IVA 0%:</span>
                    <span id="total-iva" style="font-weight:600;">Bs. 0.00</span>
                </div>
                <hr style="margin:2px 0;border-color:#e2e8f0;">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <strong>TOTAL:</strong>
                    <span id="total-pedido-calculado" style="font-size:1.2rem;font-weight:900;color:var(--color-primario);">Bs. 0.00</span>
                </div>
            </div>
            <div style="display:flex;gap:8px;">
                <div class="campo-form" style="flex:1;"><label>Estado</label>
                    <select name="estado">
                        <option value="Completado">Completado</option>
                        <option value="Cancelado">Cancelado</option>
                    </select></div>
            </div>
            <input type="hidden" name="items_json" id="items-json-hidden" value="[]">`;
        window._itemsPedido = [];
        _autoAsignarEntrega = true;
        document.getElementById('items-json-hidden').value = '[]';
        renderItemsPedido();
    } else if (tipo === 'Perdidas') {
        accion.value = 'guardar_perdida';
        campos.innerHTML = `
            <div class="campo-form"><label>Producto</label>
                <select name="id_producto" required>
                    <option value="" disabled selected>Seleccionar Producto</option>
                    ${window._PROD_PERDIDA_OPTS}
                </select></div>
            <div class="campo-form"><label>Cantidad Perdida</label><input type="number" name="cantidad" min="1" required></div>
             <div class="campo-form"><label>Motivo</label>
                <select name="motivo" required>
                    <option value="" disabled selected>Seleccionar Motivo</option>
                    <option value="Caducado">Caducado</option>
                    <option value="Consumo interno">Consumo interno</option>
                    <option value="Donación">Donación</option>
                    <option value="Error de inventario">Error de inventario</option>
                    <option value="Error de registro">Error de registro</option>
                    <option value="Fallas del proveedor">Fallas del proveedor</option>
                    <option value="Devolucion">Devolucion</option>
                    <option value="Merma en produccion">Merma en produccion</option>
                    <option value="Mercancía dañada o rota">Mercancía dañada o rota</option>
                    <option value="Mercancía extraviada">Mercancía extraviada</option>
                    <option value="Muestra comercial">Muestra comercial</option>
                    <option value="Robo o hurto">Robo o hurto</option>
                    <option value="Otro">Otro</option>
                </select></div>
            <div class="campo-form"><label>Fecha</label><input type="date" name="fecha" style="width:100%;padding:6px 10px;border:1px solid #94a3b8;border-radius:5px;font-size:0.85rem;height:36px;box-sizing:border-box;"></div>`;
    } else if (tipo === 'Documentos') {
        accion.value = 'guardar_documento';
        campos.innerHTML = `
            <div class="campo-form"><label>Nombre o Descripción del Archivo</label><input type="text" name="nombre_archivo" placeholder="Ej: Comprobante de pago Pedido #15" required></div>
            <div class="campo-form"><label>Tipo de Documento</label>
                <select name="tipo" required>
                    <option value="Factura">Factura</option>
                    <option value="Nota de Entrega">Nota de Entrega</option>
                    <option value="Otro" selected>Comprobante / Otro</option>
                </select>
            </div>
            <div class="campo-form"><label>Cliente o Proveedor Asociado (opcional)</label>
                <select name="id_contacto">
                    ${window._CONTACTOS_DOC_OPTS}
                </select>
            </div>
            <div class="campo-form"><label>Archivo (PDF, Excel o Imagen — máx. 10MB)</label>
                <input type="file" name="archivo" accept=".pdf,.xlsx,.xls,.png,.jpg,.jpeg" required style="padding:6px;border:1px solid #94a3b8;border-radius:5px;width:100%;">
            </div>`;
    } else if (tipo === 'Proveedores') {
        accion.value = 'guardar_contacto';
        campos.innerHTML = `
            <div class="campo-form"><label>Nombre / Razón Social</label><input type="text" name="nombre" required></div>
            <div class="campo-form">
                <label>Cédula / RIF <span class="text-danger">*</span></label>
                <div style="display:flex;gap:6px;">
                    <select id="prefijo_cedula" style="max-width:75px;" onchange="syncCedula()">
                        <option value="J-">J-</option>
                        <option value="V-">V-</option>
                        <option value="G-">G-</option>
                        <option value="E-">E-</option>
                    </select>
                    <input type="text" id="num_cedula" placeholder="12345678-0" oninput="syncCedula()" style="font-family:monospace;" required>
                </div>
                <input type="hidden" name="cedula" id="cedula_hidden">
                <small class="text-muted" style="font-size:0.72rem;">Permite diferenciar proveedores con nombres similares.</small>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <div class="campo-form"><label>Teléfono</label><input type="text" name="telefono" placeholder="04141234567"></div>
                <div class="campo-form"><label>Correo Electrónico</label><input type="email" name="correo"></div>
            </div>
            <div class="campo-form"><label>Dirección</label><input type="text" name="direccion"></div>
            <input type="hidden" name="tipo" value="Proveedor">
            ${getBloqueDatosPagoHtml()}`;
        syncCedula();
    } else {
        accion.value = 'guardar_contacto';
        campos.innerHTML = `
            <div class="campo-form"><label>Nombre Completo / Razón Social</label><input type="text" name="nombre" required></div>
            <div class="campo-form">
                <label>Cédula / RIF <span class="text-muted fw-normal">(necesario para Facturas)</span></label>
                <div style="display:flex;gap:6px;">
                    <select id="prefijo_cedula" style="max-width:75px;" onchange="syncCedula()">
                        <option value="V-">V-</option>
                        <option value="J-">J-</option>
                        <option value="E-">E-</option>
                        <option value="G-">G-</option>
                    </select>
                    <input type="text" id="num_cedula" placeholder="12345678" oninput="syncCedula()" style="font-family:monospace;">
                </div>
                <input type="hidden" name="cedula" id="cedula_hidden">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <div class="campo-form"><label>Teléfono</label><input type="text" name="telefono" placeholder="04121234567"></div>
                <div class="campo-form"><label>Correo Electrónico</label><input type="email" name="correo"></div>
            </div>
            <div class="campo-form"><label>Categoría</label>
                <select name="categoria">
                    <option value="Regular">Regular</option>
                    <option value="Negocio">Negocio</option>
                </select></div>
            <div class="campo-form"><label>Dirección Fiscal / Entrega</label><input type="text" name="direccion"></div>
            <input type="hidden" name="tipo" value="Cliente">`;
        syncCedula();
    }
}

function abrirModalPerfil() {
    const modal = document.getElementById('modal-crud');
    const campos = document.getElementById('campos-dinamicos');
    const id = document.getElementById('f-id');
    const accion = document.getElementById('f-accion');
    const modulo = document.getElementById('f-modulo');

    id.value = window._USUARIO_ID;
    accion.value = 'guardar_perfil';
    modulo.value = 'Perfil';
    document.getElementById('modal-titulo').innerText = 'Mi Perfil';
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    campos.innerHTML = `
        <div class="campo-form"><label>Nombre Completo</label><input type="text" name="nombre" value="${window._USUARIO_NOMBRE}" required></div>
        <div class="campo-form"><label>Correo Electrónico</label><input type="email" name="correo" value="${window._USUARIO_CORREO}" required></div>
        <div class="campo-form">
            <label>Nueva Contraseña <span class="text-muted fw-normal">(opcional)</span></label>
            <div style="position:relative;">
                <input type="password" name="clave" id="f_clave_perfil" minlength="6" placeholder="Dejar en blanco para mantener la actual" style="width:100%;padding-right:32px;box-sizing:border-box;">
                <button type="button" onclick="togglePassVisibility('f_clave_perfil', this)" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;color:#64748b;cursor:pointer;padding:2px 4px;font-size:0.85rem;" title="Mostrar/Ocultar contraseña">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            <small class="text-muted" style="font-size:0.72rem;">Solo escribe aquí si deseas cambiar tu clave actual.</small>
        </div>
        <p style="font-size:0.8rem;color:#64748b;margin-top:0.5rem;">No puedes cambiar tu rol desde aquí.</p>`;

    setTimeout(() => { const fi = campos.querySelector('input[type="text"]'); if(fi) fi.focus(); }, 100);
}

// ============================================================
// MODULO: EDITAR REGISTROS (Carga datos BD en el Modal)
// ============================================================
function editarRegistro(datos, tipo) {
    abrirModal(tipo);
    document.getElementById('modal-titulo').innerText = "Editar " + (tipo === 'Pedidos' ? 'Pedido' : (tipo === 'Perdidas' ? 'Pérdida' : tipo));
    document.getElementById('f-id').value = datos.id;
    const form = document.getElementById('form-crud');
    if (!form) return;
    const colToForm = {
        name: 'nombre', description: 'descripcion', sort_order: 'orden', code: 'codigo',
        price: 'precio', price_usd: 'precio_usd', tax_applicable: 'aplica_iva',
        cost: 'costo', cost_usd: 'costo_usd', min_stock: 'stock_minimo',
        category_id: 'categoria_id', weight: 'peso', image: 'imagen', status: 'estado',
        type: 'tipo', category: 'categoria', id_number: 'cedula', phone: 'telefono',
        email: 'correo', address: 'direccion', bank: 'banco', bank_account: 'cuenta_bancaria',
        mobile_payment_bank: 'pago_movil_banco', mobile_payment_phone: 'pago_movil_telefono',
        mobile_payment_id: 'pago_movil_cedula', role: 'rol', quantity: 'cantidad',
        unit: 'unidad', min_quantity: 'minimo', supplier_id: 'id_proveedor',
        product_id: 'id_producto', reason: 'motivo', recorded_at: 'fecha',
        contact_id: 'id_contacto', delivery_type: 'tipo_entrega'
    };
    for (let key in datos) {
        let fieldName = colToForm[key] || key;
        let input = form.querySelector(`[name="${fieldName}"]`);
        if (input) {
            if (input.type === 'file') continue;
            if (input.type === 'checkbox') { input.checked = parseInt(datos[key]) === 1; }
            else { input.value = datos[key] ?? ''; }
        }
    }
    if (tipo === 'Perdidas' && datos.recorded_at) {
        const fInput = form.querySelector('[name="fecha"]');
        if (fInput) fInput.value = String(datos.recorded_at).split(' ')[0];
    }
    if (tipo === 'Productos') {
        if (form.elements['precio_usd']) {
            const pUsd = parseFloat(datos.price_usd) || 0;
            const pBs = parseFloat(datos.price) || 0;
            if (pUsd > 0) {
                form.elements['precio_usd'].value = pUsd;
                if (form.elements['precio']) form.elements['precio'].value = (pUsd * window.TASA_VAL).toFixed(2);
            } else if (pBs > 0) {
                if (form.elements['precio']) form.elements['precio'].value = pBs;
                form.elements['precio_usd'].value = (pBs / window.TASA_VAL).toFixed(2);
            }
        }
        if (form.elements['costo_usd']) {
            const cUsd = parseFloat(datos.cost_usd) || 0;
            if (cUsd > 0) {
                form.elements['costo_usd'].value = cUsd;
                if (form.elements['costo']) form.elements['costo'].value = (cUsd * window.TASA_VAL).toFixed(2);
            } else {
                const c = datos.cost || 0;
                if (form.elements['costo']) form.elements['costo'].value = c;
                form.elements['costo_usd'].value = (parseFloat(c) / window.TASA_VAL).toFixed(2);
            }
        }
        if (form.elements['img_actual']) form.elements['img_actual'].value = datos.image || 'placeholder.png';
        const previewCont = document.getElementById('preview-container');
        const imgPrev = document.getElementById('img-preview');
        if (previewCont && imgPrev && datos.image && datos.image !== 'placeholder.png') {
            previewCont.style.display = 'inline-flex';
            imgPrev.src = 'public/uploads/productos/' + datos.image;
        }
        const pesoStr = datos.weight || "0 g";
        const partes = pesoStr.split(' ');
        if (partes.length >= 2) {
            const v_peso = form.querySelector('[name="val_peso"]');
            const u_peso = form.querySelector('[name="unidad_peso"]');
            if (v_peso) v_peso.value = partes[0];
            if (u_peso) { u_peso.value = partes[1]; const dU = document.getElementById('display-u'); if (dU) dU.innerText = partes[1]; }
        }
        if (datos.type) actualizarLabelCosto(datos.type);
    }
    if (tipo === 'Pedidos') {
        _autoAsignarEntrega = false;
        if (datos.delivery_type) toggleDireccion(datos.delivery_type);
        cargarItemsPedido(datos.id);
    }
    if (tipo === 'Personal' || tipo === 'Proveedores' || tipo === 'Clientes') {
        if (datos.id_number) {
            let m = String(datos.id_number).match(/^([VEJGvejg])[-_ ]?(.*)$/);
            if (m) {
                let pSel = document.getElementById('prefijo_cedula');
                let nInp = document.getElementById('num_cedula');
                if (pSel) pSel.value = m[1].toUpperCase() + '-';
                if (nInp) nInp.value = m[2];
            } else {
                let nInp = document.getElementById('num_cedula');
                if (nInp) nInp.value = datos.id_number;
            }
        }
        syncCedula();
        let cta = document.getElementById('f_cuenta_bancaria');
        if (cta) validarCuenta20(cta);
    }
    if (tipo === 'Personal') {
        const lblClave = document.getElementById('label_clave_personal');
        const inpClave = document.getElementById('f_clave_personal');
        const helpClave = document.getElementById('help_clave_personal');
        if (lblClave) lblClave.innerHTML = 'Nueva Contraseña <span class="text-muted fw-normal">(opcional)</span>';
        if (inpClave) {
            inpClave.placeholder = 'Dejar en blanco para conservar la actual';
            inpClave.removeAttribute('required');
            inpClave.value = '';
        }
        if (helpClave) {
            helpClave.textContent = 'Solo escribe aquí si deseas cambiar su clave de acceso.';
        }
    }
    
    // Sincronizar todos los selects custom del form (UI)
    form.querySelectorAll('.custom-select-real').forEach(sel => {
        const d = sel.parentElement.querySelector('.custom-select-display');
        if (d && sel.options[sel.selectedIndex]) d.innerText = sel.options[sel.selectedIndex].text;
    });
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('preview-container').style.display = 'inline-flex';
            document.getElementById('img-preview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// ============================================================
// MODULO: CONVERSION DE PRECIOS Y COSTOS (USD <-> Bs)
// ============================================================
function convertirPrecio(input, origen) {
    if (!input) return;
    const raw = String(input.value || '').trim();
    const target = document.getElementById(origen === 'usd' ? 'precio_bs' : 'precio_usd');
    if (!target) return;
    if (raw === '') {
        target.value = '';
        return;
    }
    const val = parseFloat(raw.replace(',', '.'));
    if (isNaN(val)) return;
    const tasa = parseFloat(window.TASA_VAL) || 1;
    if (origen === 'usd') {
        target.value = (val * tasa).toFixed(2);
    } else {
        if (val <= 0) {
            target.value = '0.00';
        } else {
            const usd = tasa > 0 ? (val / tasa) : 0;
            target.value = (usd < 0.01 ? 0.01 : usd).toFixed(2);
        }
    }
}
function actualizarLabelCosto(tipo) {
    const esSinElab = tipo === 'Sin elaboracion';
    const txt = esSinElab ? 'Adquisición' : 'Fabricación';
    const l1 = document.getElementById('label-costo-usd');
    const l2 = document.getElementById('label-costo-bs');
    if (l1) l1.innerHTML = 'Costo de ' + txt + ' <strong>($)</strong>';
    if (l2) l2.innerHTML = 'Costo de ' + txt + ' <strong>(Bs.)</strong>';
}

function convertirCosto(input, origen) {
    if (!input) return;
    const raw = String(input.value || '').trim();
    const target = document.getElementById(origen === 'usd' ? 'costo_bs' : 'costo_usd');
    if (!target) return;
    if (raw === '') {
        target.value = '';
        return;
    }
    const val = parseFloat(raw.replace(',', '.'));
    if (isNaN(val)) return;
    const tasa = parseFloat(window.TASA_VAL) || 1;
    if (origen === 'usd') {
        target.value = (val * tasa).toFixed(2);
    } else {
        if (val <= 0) {
            target.value = '0.00';
        } else {
            const usd = tasa > 0 ? (val / tasa) : 0;
            target.value = (usd < 0.01 ? 0.01 : usd).toFixed(2);
        }
    }
}

// ============================================================
// MODULO: CARRITO E ITEMS DE PEDIDOS
// ============================================================
window._itemsPedido = [];
var _autoAsignarEntrega = true;

function toggleDireccion(val) {
    const campo = document.getElementById('campo-direccion');
    if (campo) campo.style.display = 'none'; // A domicilio eliminado
}

function onClienteChange(sel) {
    if (!_autoAsignarEntrega) return;
    const val = sel.value;
    const tipoEntrega = document.querySelector('[name="tipo_entrega"]');
    if (!tipoEntrega) return;
    if (val === '0') {
        tipoEntrega.value = 'Local';
        toggleDireccion('Local');
    } else {
        const opt = sel.options[sel.selectedIndex];
        const group = opt ? opt.parentNode.label : '';
        if (group.includes('Negocio')) {
            tipoEntrega.value = 'Negocio externo';
        } else {
            tipoEntrega.value = 'Local';
        }
        toggleDireccion(tipoEntrega.value);
    }
}

document.addEventListener('change', function(e) {
    if (e.target.name === 'tipo_entrega') {
        _autoAsignarEntrega = false;
    }
    if (e.target.id === 'sel-producto-pedido') {
        const sel = e.target;
        const opt = sel.options[sel.selectedIndex];
        const precio = opt ? opt.getAttribute('data-precio') : '';
        const precioInput = document.getElementById('precio-item-pedido');
        if (precioInput && precio) precioInput.value = precio;
        calcularTotalItem();
    }
});

function calcularTotalItem() {
    const cant = parseFloat(document.getElementById('cant-item-pedido').value) || 0;
    const precio = parseFloat(document.getElementById('precio-item-pedido').value) || 0;
    const totalSpan = document.getElementById('total-item-preview');
    if (totalSpan) totalSpan.textContent = (cant * precio).toFixed(2);
}

function addItemPedido() {
    const sel = document.getElementById('sel-producto-pedido');
    const cantInput = document.getElementById('cant-item-pedido');
    const precioInput = document.getElementById('precio-item-pedido');
    const id = parseInt(sel.value);
    if (!id) { mostrarConfirmacion('Selecciona un producto', function(){}); return; }
    const opt = sel.options[sel.selectedIndex];
    const nombre = opt.text;
    const codigo = opt.getAttribute('data-codigo') || '';
    const tipo = opt.getAttribute('data-tipo') || 'Elaboracion';
    const aplicaIva = parseInt(opt.getAttribute('data-aplica-iva')) || 0;
    const iva = aplicaIva ? window._tasaIva : 0;
    const cantidad = parseInt(cantInput.value) || 1;
    const stockDisponible = parseInt(opt.getAttribute('data-stock')) || 0;
    // Calcular cuántas unidades de este producto ya están en la lista
    const yaAgregadas = window._itemsPedido.reduce(function(sum, it) {
        return it.id_producto === id ? sum + it.cantidad : sum;
    }, 0);
    if (cantidad + yaAgregadas > stockDisponible) {
        mostrarConfirmacion('Stock insuficiente. Disponible: ' + (stockDisponible - yaAgregadas) + ' unidades.', function(){});
        return;
    }
    const precio = parseFloat(precioInput.value) || 0;
    if (cantidad < 1) { mostrarConfirmacion('Cantidad invalida', function(){}); return; }
    window._itemsPedido.push({ id_producto: id, prod_nombre: nombre, codigo: codigo, cantidad: cantidad, precio_unitario: precio, tipo: tipo, iva: iva });
    renderItemsPedido();
    sel.value = '';
    cantInput.value = 1;
    precioInput.value = '';
}

function removeItemPedido(idx) {
    window._itemsPedido.splice(idx, 1);
    renderItemsPedido();
}

function renderItemsPedido() {
    const body = document.getElementById('items-pedido-body');
    const hidden = document.getElementById('items-json-hidden');
    if (!body) return;
    let html = '';
    let totalConIva = 0;
    let totalSinIva = 0;
    let totalIva = 0;
    window._itemsPedido.forEach(function(it, i) {
        const subBase = it.cantidad * it.precio_unitario;
        const ivaRate = parseFloat(it.iva) || 0;
        const ivaAmount = ivaRate > 0 ? subBase * ivaRate / 100 : 0;
        totalSinIva += subBase;
        totalIva += ivaAmount;
        totalConIva += subBase + ivaAmount;
        const badge = it.tipo === 'Sin elaboracion' ? '<span class="badge bg-info" style="font-size:0.6rem;margin-left:4px;vertical-align:middle;">Sin prep.</span>' : '';
        const codigoTag = it.codigo ? '<code style="font-size:0.65rem;color:#475569;margin-right:4px;">[' + it.codigo + ']</code>' : '';
        html += '<tr>' +
            '<td>' + codigoTag + it.prod_nombre + badge + '</td>' +
            '<td>' + it.cantidad + '</td>' +
            '<td>Bs. ' + it.precio_unitario.toFixed(2) + '</td>' +
            '<td>Bs. ' + subBase.toFixed(2) + '</td>' +
            '<td>' + (ivaRate > 0 ? 'Bs. ' + ivaAmount.toFixed(2) : '-') + '</td>' +
            '<td>Bs. ' + (subBase + ivaAmount).toFixed(2) + '</td>' +
            '<td><button type="button" onclick="removeItemPedido(' + i + ')" style="background:none;border:none;color:#dc3545;cursor:pointer;padding:2px 4px;">&times;</button></td>' +
            '</tr>';
    });
    if (window._itemsPedido.length === 0) {
        html = '<tr><td colspan="7" class="text-center text-muted py-2" style="font-size:0.8rem;">No hay productos agregados</td></tr>';
    }
    body.innerHTML = html;
    const totalSpan = document.getElementById('total-pedido-calculado');
    if (totalSpan) totalSpan.innerText = 'Bs. ' + totalConIva.toFixed(2);
    const subSpan = document.getElementById('subtotal-sin-iva');
    if (subSpan) subSpan.innerText = 'Bs. ' + totalSinIva.toFixed(2);
    const ivaSpan = document.getElementById('total-iva');
    if (ivaSpan) ivaSpan.innerText = 'Bs. ' + totalIva.toFixed(2);
    const ivaLabel = document.getElementById('iva-label');
    if (ivaLabel) {
        const hasIva = window._itemsPedido.some(function(it) { return parseFloat(it.iva) > 0; });
        ivaLabel.innerText = hasIva ? ('IVA ' + window._tasaIva + '%:') : 'IVA 0%:';
    }
    if (hidden) hidden.value = JSON.stringify(window._itemsPedido);
    checkAllSinElab();
}

function checkAllSinElab() {
    const estadoSel = document.querySelector('[name="estado"]');
    if (!estadoSel || window._itemsPedido.length === 0) return;
    const idField = document.getElementById('f-id');
    if (idField && parseInt(idField.value) > 0) return;
    const allSin = window._itemsPedido.every(function(it) { return it.tipo === 'Sin elaboracion'; });
    if (allSin) {
        estadoSel.value = 'Completado';
    }
}

async function cargarItemsPedido(id_pedido) {
    try {
        const res = await fetch('index.php?action=ajax-detalle-pedido&id=' + id_pedido);
        const items = await res.json();
        window._itemsPedido = items.map(function(it) {
            return {
                id_producto: parseInt(it.product_id),
                prod_nombre: it.product_name,
                codigo: it.code || '',
                cantidad: parseInt(it.quantity),
                precio_unitario: parseFloat(it.unit_price),
                tipo: it.type || 'Elaboracion',
                iva: parseFloat(it.applied_tax) || 0
            };
        });
        renderItemsPedido();
    } catch (e) {
        console.error('Error loading items:', e);
    }
}

function cerrarModal() {
    document.getElementById('modal-crud').style.display = 'none';
    cerrarModalClave();
    _claveConfirmadaParaEnvio = false;
    document.body.style.overflow = '';
}

var _formPendiente = null;
var _claveConfirmadaParaEnvio = false;
var _onClaveExitosa = null;

// ============================================================
// MODULO: SEGURIDAD Y CONFIRMACION DE CONTRASENA
// ============================================================
function abrirModalClaveConfirmacion(callback, tipo, customAccion = null) {
    _onClaveExitosa = callback || null;

    const modalClave = document.getElementById('modal-clave-seguridad');
    const inputClave = document.getElementById('input-clave-seguridad');
    const errorMsg = document.getElementById('error-clave-mensaje');
    const btnTexto = document.getElementById('btn-clave-texto');
    const btnConfirmar = document.getElementById('btn-confirmar-clave');
    const pTexto = document.getElementById('texto-clave-seguridad');

    if (!modalClave || !inputClave) return;

    inputClave.value = '';
    inputClave.type = 'password';
    const iconEye = document.querySelector('#btn-toggle-ver-clave i');
    if (iconEye) iconEye.className = 'bi bi-eye';
    if (errorMsg) errorMsg.style.display = 'none';
    if (btnConfirmar) btnConfirmar.disabled = false;
    if (btnTexto) btnTexto.innerText = 'Confirmar';

    const modulo = tipo || (document.getElementById('f-modulo') ? document.getElementById('f-modulo').value : '');
    const nombresMod = {
        'Productos': 'el producto',
        'Pedidos': 'el pedido',
        'Clientes': 'el cliente',
        'Proveedores': 'el proveedor',
        'Personal': 'el usuario',
        'MateriaPrima': 'el insumo',
        'Perdidas': 'la pérdida',
        'Categorias': 'la categoría',
        'Configuracion': 'la configuración',
        'Documentos': 'el documento'
    };
    let sujeto = 'autorizar esta operación';
    if (customAccion) {
        sujeto = customAccion;
    } else if (nombresMod[modulo]) {
        sujeto = 'guardar ' + nombresMod[modulo];
    }
    if (pTexto) {
        pTexto.innerText = 'Por seguridad, ingresa tu contraseña de usuario para ' + sujeto + ':';
    }

    modalClave.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    setTimeout(function() {
        inputClave.focus();
    }, 100);
}

function cerrarModalClave() {
    _onClaveExitosa = null;
    const modalClave = document.getElementById('modal-clave-seguridad');
    if (modalClave) {
        modalClave.style.display = 'none';
    }
    const modalCrud = document.getElementById('modal-crud');
    if (modalCrud && modalCrud.style.display === 'flex') {
        document.body.style.overflow = 'hidden';
    } else {
        document.body.style.overflow = '';
    }
}

async function validarClaveConfirmacion(e) {
    e.preventDefault();
    const inputClave = document.getElementById('input-clave-seguridad');
    const errorMsg = document.getElementById('error-clave-mensaje');
    const errorTexto = document.getElementById('error-clave-texto');
    const btnConfirmar = document.getElementById('btn-confirmar-clave');
    const btnTexto = document.getElementById('btn-clave-texto');

    const clave = inputClave ? inputClave.value.trim() : '';
    if (!clave) {
        if (errorTexto) errorTexto.innerText = 'Por favor, ingresa tu contraseña.';
        if (errorMsg) errorMsg.style.display = 'block';
        if (inputClave) inputClave.focus();
        return;
    }

    if (btnConfirmar) btnConfirmar.disabled = true;
    if (btnTexto) btnTexto.innerHTML = '<span class="spinner-border spinner-border-sm me-1" style="width:0.8rem;height:0.8rem;"></span> Verificando...';
    if (errorMsg) errorMsg.style.display = 'none';

    try {
        const formData = new URLSearchParams();
        formData.append('clave', clave);

        const resp = await fetch('index.php?action=ajax-verificar-clave', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: formData.toString()
        });

        const data = await resp.json();

        if (data && data.success) {
            _claveConfirmadaParaEnvio = true;
            const cb = _onClaveExitosa;
            _onClaveExitosa = null;
            cerrarModalClave();
            if (cb) {
                cb();
            } else {
                const fCrud = document.getElementById('form-crud');
                if (fCrud) {
                    HTMLFormElement.prototype.submit.call(fCrud);
                }
            }
        } else {
            if (btnConfirmar) btnConfirmar.disabled = false;
            if (btnTexto) btnTexto.innerText = 'Confirmar';
            if (errorTexto) errorTexto.innerText = (data && data.error) ? data.error : 'Contraseña incorrecta. Inténtalo de nuevo.';
            if (errorMsg) errorMsg.style.display = 'block';
            if (inputClave) {
                inputClave.focus();
                inputClave.select();
            }
        }
    } catch (err) {
        if (btnConfirmar) btnConfirmar.disabled = false;
        if (btnTexto) btnTexto.innerText = 'Confirmar';
        if (errorTexto) errorTexto.innerText = 'Error al comunicarse con el servidor.';
        if (errorMsg) errorMsg.style.display = 'block';
    }
}

function mostrarConfirmacion(mensaje, callback, isDanger = false) {
    document.getElementById('confirmacion-mensaje').innerHTML = mensaje;
    let btnAceptar = document.getElementById('btn-confirmar-aceptar');
    btnAceptar.style.backgroundColor = isDanger ? '#dc3545' : '';
    btnAceptar.style.borderColor = isDanger ? '#dc3545' : '';
    
    document.getElementById('modal-confirmacion').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    _formPendiente = callback;
}

function cerrarConfirmacion() {
    document.getElementById('modal-confirmacion').style.display = 'none';
    document.body.style.overflow = '';
    _formPendiente = null;
}

document.addEventListener('click', function(e) {
    if (e.target.id === 'btn-confirmar-aceptar' && _formPendiente) {
        let callbackObj = _formPendiente;
        cerrarConfirmacion(); // Cerramos primero para limpiar el estado
        callbackObj(); // Ejecutamos el callback (si hay otro modal, se abrirá sin conflicto)
    }
});

function confirmarForm(event, mensaje, isDanger = false) {
    event.preventDefault();
    const form = event.target || event.currentTarget;
    const inputAccion = form.querySelector('input[name="accion"]');
    const accion = inputAccion ? inputAccion.value : '';
    const inputModulo = form.querySelector('input[name="modulo"]') || form.querySelector('input[name="modulo_orig"]');
    const modulo = inputModulo ? inputModulo.value : '';

    const accionesRequierenClave = [
        'desactivar',
        'eliminar_perdida',
        'eliminar_documento'
    ];

    if (accionesRequierenClave.includes(accion)) {
        mostrarConfirmacion(mensaje, function() {
            const descAccion = 'desactivar este registro / archivo';
            abrirModalClaveConfirmacion(function() {
                HTMLFormElement.prototype.submit.call(form);
            }, modulo, descAccion);
        }, isDanger);
    } else {
        mostrarConfirmacion(mensaje, function() {
            HTMLFormElement.prototype.submit.call(form);
        }, isDanger);
    }
}

// Delegado global: intercepta todos los forms con class="form-confirmar"
document.addEventListener('submit', function(e) {
    if (e.target.classList.contains('form-confirmar')) {
        var msg = e.target.dataset.msg || '¿Confirmar esta accion?';
        var danger = e.target.dataset.danger === 'true';
        confirmarForm(e, msg, danger);
    }
});

function confirmarToggle(event) {
    event.preventDefault();
    var input = event.target.querySelector('input[name=estado_actual]');
    if (!input) return false;
    var form = event.target;
    var msg = input.value === 'Disponible'
        ? 'Si ocultas este producto, tus clientes ya no podrán verlo en la tienda. ¿Quieres hacerlo?'
        : '¿Restaurar este producto en el menú público?';
    mostrarConfirmacion(msg, function() {
        if (input.value === 'Disponible') {
            abrirModalClaveConfirmacion(function() {
                HTMLFormElement.prototype.submit.call(form);
            }, 'Productos', 'desactivar la disponibilidad de este producto');
        } else {
            HTMLFormElement.prototype.submit.call(form);
        }
    });
    return false;
}

document.getElementById('form-crud').addEventListener('submit', function(event) {
    const accion = document.getElementById('f-accion');
    const modulo = document.getElementById('f-modulo');

    if (accion && accion.value === 'guardar_pedido') {
        if (window._itemsPedido.length === 0) {
            event.preventDefault();
            mostrarConfirmacion('Debes agregar al menos un producto al pedido.', function(){});
            return;
        }
    }

    // Modal de contraseña al agregar o guardar en cualquiera de los módulos
    if (!_claveConfirmadaParaEnvio) {
        event.preventDefault();
        if (!this.checkValidity()) {
            this.reportValidity();
            return;
        }
        abrirModalClaveConfirmacion(null, modulo ? modulo.value : '');
        return;
    }
});

// ============================================================
// MODULO: BUSCADOR, FILTROS DE TABLA Y TASA BCV
// ============================================================
function filtrarTabla() {
    const input = document.getElementById('buscador-productos');
    const filtro = input ? input.value.toLowerCase().trim() : '';
    const activeFiltroBtn = document.querySelector('.btn-filtro-estado.active');
    const tipoEstado = activeFiltroBtn ? activeFiltroBtn.getAttribute('data-filtro') : 'todos';
    const tabla = document.getElementById('tabla-datos');
    if (!tabla) return;
    const tbody = tabla.querySelector('tbody');
    if (!tbody) return;
    const filas = tbody.querySelectorAll('tr:not(.tr-sin-resultados)');
    let visibles = 0;
    for (let i = 0; i < filas.length; i++) {
        const fila = filas[i];
        if (fila.querySelectorAll('td').length <= 1) continue;
        const celdas = fila.querySelectorAll('td');
        let coincideTexto = filtro === '';
        for (let j = 0; j < celdas.length && !coincideTexto; j++) {
            if (celdas[j].textContent.toLowerCase().includes(filtro)) coincideTexto = true;
        }
        let coincideEstado = true;
        if (fila.hasAttribute('data-estado')) {
            const est = (fila.getAttribute('data-estado') || '').toLowerCase().trim();
            if (tipoEstado === 'activos') {
                coincideEstado = (est !== 'inactivo' && est !== 'papelera');
            } else if (tipoEstado === 'inactivos') {
                coincideEstado = (est === 'inactivo');
            }
        }
        const mostrar = coincideTexto && coincideEstado;
        fila.style.display = mostrar ? '' : 'none';
        if (mostrar) visibles++;
    }
    const info = document.getElementById('conteo-filtro-estado');
    if (info) {
        info.textContent = 'Mostrando: ' + visibles + ' registro(s)';
    }
    let noResult = tbody.querySelector('.tr-sin-resultados');
    if (visibles === 0 && (filtro !== '' || tipoEstado !== 'todos')) {
        if (!noResult) {
            noResult = document.createElement('tr');
            noResult.className = 'tr-sin-resultados';
            const td = document.createElement('td');
            const thCount = tabla.querySelectorAll('thead th').length;
            td.colSpan = thCount > 0 ? thCount : 15;
            td.className = 'text-center text-muted py-4';
            td.textContent = 'No se encontraron resultados.';
            noResult.appendChild(td);
            tbody.appendChild(noResult);
        }
        noResult.style.display = '';
    } else if (noResult) {
        noResult.style.display = 'none';
    }
}

function filtrarTablaEstado(tipo, btn) {
    const btns = document.querySelectorAll('.btn-filtro-estado');
    btns.forEach(b => {
        b.classList.remove('active', 'btn-secondary', 'btn-success', 'btn-outline-secondary', 'btn-outline-success', 'text-white');
    });

    if (btn) {
        btn.classList.add('active');
    }

    if (document.getElementById('doc-search')) {
        filtrarDocumentos();
        return;
    }

    filtrarTabla();
}

async function refrescarTasa() {
    const btn = document.getElementById('btn-refresh-tasa');
    const icon = btn ? btn.querySelector('i') : null;
    if (icon) icon.className = 'bi bi-arrow-clockwise spin';
    try {
        const r = await fetch('index.php?action=ajax-tasa');
        const t = await r.json();
        if (!r.ok || t.usd === undefined) {
            throw new Error(t.error || 'Error al actualizar');
        }
        const usdStr = parseFloat(t.usd).toFixed(2);
        const eurStr = parseFloat(t.eur).toFixed(2);
        const deskUsd = document.querySelector('#badge-usd .tasa-valor');
        const deskEur = document.querySelector('#badge-eur .tasa-valor');
        const mobUsd = document.getElementById('badge-mobile-usd');
        const mobEur = document.getElementById('badge-mobile-eur');
        if (deskUsd) deskUsd.innerText = usdStr;
        if (deskEur) deskEur.innerText = eurStr;
        if (mobUsd) mobUsd.innerText = '$' + usdStr;
        if (mobEur) mobEur.innerText = '€' + eurStr;
        const tsEl = document.getElementById('tasa-timestamp');
        if (tsEl) {
            let aviso = '';
            if (t._desactualizado) aviso = '<i class="bi bi-exclamation-triangle text-warning me-1" title="Sin conexión: usando caché"></i>';
            else if (t._estimado) aviso = '<i class="bi bi-exclamation-circle text-danger me-1" title="Valor estimado"></i>';
            tsEl.innerHTML = aviso + (t.fecha || '');
        }
        if (window.TASA_VAL !== undefined) {
            window.TASA_VAL = parseFloat(t.usd);
            const td = document.getElementById('tasa-display');
            if (td) td.innerText = window.TASA_VAL;
        }
    } catch (err) {
        const tsEl = document.getElementById('tasa-timestamp');
        if (tsEl) tsEl.innerHTML = '<span class="text-danger">' + escapeHtml(err.message || 'Error al actualizar') + '</span>';
    } finally {
        if (icon) icon.className = 'bi bi-arrow-clockwise';
    }
}
function filtrarDocumentos() {
    var q = document.getElementById('doc-search') ? document.getElementById('doc-search').value.toLowerCase() : '';
    var dateFrom = document.getElementById('doc-date-from') ? document.getElementById('doc-date-from').value : '';
    var dateTo = document.getElementById('doc-date-to') ? document.getElementById('doc-date-to').value : '';
    var activeFiltroBtn = document.querySelector('.btn-filtro-estado.active');
    var tipoEstado = activeFiltroBtn ? activeFiltroBtn.getAttribute('data-filtro') : 'todos';
    var rows = document.querySelectorAll('#tabla-datos .doc-row');
    var visibles = 0;
    for (var i = 0; i < rows.length; i++) {
        var r = rows[i];
        var nombre = r.cells[0] ? r.cells[0].textContent.toLowerCase() : '';
        var fechaText = r.cells[5] ? r.cells[5].textContent.trim() : '';
        var textMatch = (q === '' || nombre.indexOf(q) !== -1);
        var dateMatch = true;
        if (dateFrom || dateTo) {
            var parts = fechaText.split(' ')[0].split('/');
            if (parts.length === 3) {
                var rowDate = parts[2] + '-' + parts[1].padStart(2, '0') + '-' + parts[0].padStart(2, '0');
                if (dateFrom && rowDate < dateFrom) dateMatch = false;
                if (dateTo && rowDate > dateTo) dateMatch = false;
            }
        }
        var est = (r.getAttribute('data-estado') || '').toLowerCase().trim();
        var estadoMatch = true;
        if (tipoEstado === 'activos') {
            estadoMatch = (est !== 'inactivo' && est !== 'papelera');
        } else if (tipoEstado === 'inactivos') {
            estadoMatch = (est === 'inactivo');
        }
        var mostrar = (textMatch && dateMatch && estadoMatch);
        r.style.display = mostrar ? '' : 'none';
        if (mostrar) visibles++;
    }
    var info = document.getElementById('conteo-filtro-estado');
    if (info) {
        info.textContent = 'Mostrando: ' + visibles + ' registro(s)';
    }
}

if (window._DOC_AUTO_RELOAD) {
// Auto recarga la página de Documentos cada 15 segundos
setInterval(function() {
    let activeEl = document.activeElement;
    // Evitar recargar si el usuario esta escribiendo en la barra de búsqueda o usando los filtros de fecha
    if (activeEl && (activeEl.id === 'doc-search' || activeEl.id === 'doc-date-from' || activeEl.id === 'doc-date-to')) {
        return;
    }
    // Evitar recargar si hay un modal abierto (ej. confirmación de borrar)
    if (document.getElementById('modal-confirmacion').style.display === 'flex' || document.getElementById('modal-crud').style.display === 'flex' || (document.getElementById('modal-clave-seguridad') && document.getElementById('modal-clave-seguridad').style.display === 'flex')) {
        return;
    }
    window.location.reload();
}, 15000);
}

// --- Listeners de Interfaz (Desacoplados del HTML) ---
document.addEventListener('DOMContentLoaded', function() {
    var filtroInit = document.querySelector('.btn-filtro-estado.active');
    if (filtroInit) {
        filtrarTablaEstado(filtroInit.getAttribute('data-filtro') || 'todos', filtroInit);
    }

    var btnPerfilTop = document.getElementById('btn-perfil-top');
    if(btnPerfilTop) {
        btnPerfilTop.addEventListener('click', function(e) {
            e.preventDefault();
            abrirModalPerfil();
        });
    }

    var formConfig = document.getElementById('form-configuracion');
    if (formConfig) {
        formConfig.addEventListener('submit', function(e) {
            if (!_claveConfirmadaParaEnvio) {
                e.preventDefault();
                if (!this.checkValidity()) {
                    this.reportValidity();
                    return;
                }
                abrirModalClaveConfirmacion(function() {
                    HTMLFormElement.prototype.submit.call(formConfig);
                }, 'Configuracion');
            }
        });
    }

    document.querySelectorAll('.btn-cerrar-modal').forEach(function(btn) {
        btn.addEventListener('click', cerrarModal);
    });

    document.querySelectorAll('.btn-cerrar-confirmacion').forEach(function(btn) {
        btn.addEventListener('click', cerrarConfirmacion);
    });

    document.querySelectorAll('.btn-cerrar-clave').forEach(function(btn) {
        btn.addEventListener('click', cerrarModalClave);
    });

    var btnToggleClave = document.getElementById('btn-toggle-ver-clave');
    if (btnToggleClave) {
        btnToggleClave.addEventListener('click', function() {
            var inp = document.getElementById('input-clave-seguridad');
            var ico = this.querySelector('i');
            if (inp.type === 'password') {
                inp.type = 'text';
                if (ico) ico.className = 'bi bi-eye-slash';
            } else {
                inp.type = 'password';
                if (ico) ico.className = 'bi bi-eye';
            }
        });
    }

    var inpClave = document.getElementById('input-clave-seguridad');
    if (inpClave) {
        inpClave.addEventListener('input', function() {
            var err = document.getElementById('error-clave-mensaje');
            if (err) err.style.display = 'none';
        });
    }

    window.addEventListener('click', function(event) {
        var modalClave = document.getElementById('modal-clave-seguridad');
        if (modalClave && event.target === modalClave) {
            cerrarModalClave();
        }
        var modalVerPago = document.getElementById('modal-ver-pago');
        if (modalVerPago && event.target === modalVerPago) {
            cerrarModalVerPago();
        }
    });

    document.querySelectorAll('.btn-cerrar-ver-pago').forEach(function(btn) {
        btn.addEventListener('click', cerrarModalVerPago);
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            var modalClave = document.getElementById('modal-clave-seguridad');
            if (modalClave && modalClave.style.display === 'flex') {
                cerrarModalClave();
            }
            var modalVerPago = document.getElementById('modal-ver-pago');
            if (modalVerPago && modalVerPago.style.display === 'flex') {
                cerrarModalVerPago();
            }
        }
    });
});

// ============================================================
// MODULO: VISOR DE DATOS BANCARIOS Y PAGO MOVIL
// ============================================================
function verDatosPago(datos, tipo) {
    const modal = document.getElementById('modal-ver-pago');
    const cuerpo = document.getElementById('ver-pago-cuerpo');
    if (!modal || !cuerpo) return;

    const nombre = datos.name || 'Sin nombre';
    const cedula = datos.id_number || 'No registrada';
    const tel = datos.phone || 'No registrado';
    const correo = datos.email || '-';
    const etiquetaTipo = tipo === 'Personal' ? ('Personal (' + (datos.role ? datos.role.toUpperCase() : 'USUARIO') + ')') : 'Proveedor';

    const banco = datos.bank || '';
    const cuenta = datos.bank_account || '';
    const pmBanco = datos.mobile_payment_bank || '';
    const pmTel = datos.mobile_payment_phone || '';
    const pmCed = datos.mobile_payment_id || '';

    const tienePago = banco || cuenta || pmBanco || pmTel || pmCed;

    let html = `
        <div style="background:#f1f5f9;border-radius:8px;padding:10px 12px;margin-bottom:12px;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h5 class="mb-0 fw-bold text-dark" style="font-size:1rem;">${escapeHtml(nombre)}</h5>
                    <div class="mt-1 d-flex flex-wrap gap-2 align-items-center">
                        <span class="badge bg-secondary-subtle text-secondary font-monospace" style="font-size:0.8rem;">
                            <i class="bi bi-person-vcard me-1"></i>${escapeHtml(cedula)}
                        </span>
                        <span class="badge bg-primary-subtle text-primary" style="font-size:0.75rem;">${escapeHtml(etiquetaTipo)}</span>
                    </div>
                </div>
            </div>
            <div class="mt-2 text-muted" style="font-size:0.8rem;">
                ${tel !== 'No registrado' ? `<span><i class="bi bi-telephone me-1"></i>${escapeHtml(tel)}</span>` : ''}
                ${correo && correo !== '-' ? `<span class="ms-3"><i class="bi bi-envelope me-1"></i>${escapeHtml(correo)}</span>` : ''}
            </div>
        </div>
    `;

    if (!tienePago) {
        html += `
            <div class="alert alert-warning d-flex align-items-center gap-2 mb-2" style="font-size:0.82rem;">
                <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                <div>Este ${tipo === 'Personal' ? 'trabajador' : 'proveedor'} aún no tiene datos de pago registrados. Pulsa en el botón de editar (lápiz) para agregarlos.</div>
            </div>
        `;
    } else {
        html += `
            <!-- Transferencia Bancaria -->
            <div class="card mb-2 shadow-sm border" style="font-size:0.82rem;">
                <div class="card-header py-1 px-3 bg-light fw-bold text-dark d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-bank text-danger me-1"></i> Transferencia Bancaria</span>
                </div>
                <div class="card-body p-2 px-3">
                    <div class="mb-1"><strong class="text-muted" style="font-size:0.75rem;">BANCO:</strong> <div>${banco ? escapeHtml(banco) : '<em class="text-muted">No especificado</em>'}</div></div>
                    <div>
                        <strong class="text-muted" style="font-size:0.75rem;">NÚMERO DE CUENTA:</strong>
                        <div class="d-flex align-items-center justify-content-between mt-1 p-1 px-2 rounded font-monospace" style="background:#f8fafc;border:1px solid #e2e8f0;">
                            <span style="font-weight:600;letter-spacing:1px;">${cuenta ? escapeHtml(cuenta) : '<em class="text-muted">No especificado</em>'}</span>
                            ${cuenta ? `<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:0.75rem;" onclick="copiarTexto('${cuenta}', this)"><i class="bi bi-clipboard"></i> Copiar</button>` : ''}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pago Móvil -->
            <div class="card mb-3 shadow-sm border" style="font-size:0.82rem;">
                <div class="card-header py-1 px-3 bg-light fw-bold text-dark d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-phone text-primary me-1"></i> Pago Móvil</span>
                </div>
                <div class="card-body p-2 px-3">
                    <div class="mb-1"><strong class="text-muted" style="font-size:0.75rem;">BANCO:</strong> <div>${pmBanco ? escapeHtml(pmBanco) : '<em class="text-muted">No especificado</em>'}</div></div>
                    <div class="row g-2 mt-1">
                        <div class="col-6">
                            <strong class="text-muted" style="font-size:0.75rem;">TELÉFONO:</strong>
                            <div class="d-flex align-items-center justify-content-between mt-1 p-1 px-2 rounded font-monospace" style="background:#f8fafc;border:1px solid #e2e8f0;">
                                <span style="font-weight:600;">${pmTel ? escapeHtml(pmTel) : '<em class="text-muted">-</em>'}</span>
                                ${pmTel ? `<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" style="font-size:0.7rem;" onclick="copiarTexto('${pmTel}', this)"><i class="bi bi-clipboard"></i></button>` : ''}
                            </div>
                        </div>
                        <div class="col-6">
                            <strong class="text-muted" style="font-size:0.75rem;">CÉDULA / RIF:</strong>
                            <div class="d-flex align-items-center justify-content-between mt-1 p-1 px-2 rounded font-monospace" style="background:#f8fafc;border:1px solid #e2e8f0;">
                                <span style="font-weight:600;">${pmCed ? escapeHtml(pmCed) : '<em class="text-muted">-</em>'}</span>
                                ${pmCed ? `<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" style="font-size:0.7rem;" onclick="copiarTexto('${pmCed}', this)"><i class="bi bi-clipboard"></i></button>` : ''}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center">
                <button type="button" class="btn btn-sm btn-outline-primary w-100" id="btn-copiar-resumen-pago">
                    <i class="bi bi-clipboard-check me-1"></i> Copiar Resumen de Pago Completo
                </button>
            </div>
        `;
    }

    cuerpo.innerHTML = html;

    const btnResumen = document.getElementById('btn-copiar-resumen-pago');
    if (btnResumen) {
        btnResumen.addEventListener('click', function() {
            let txt = 'DATOS DE PAGO - TEKEFRITOS\n';
            txt += 'Titular: ' + (nombre || '') + '\n';
            if (cedula && cedula !== 'No registrada') txt += 'Cédula/RIF: ' + cedula + '\n';
            if (banco) txt += 'Banco: ' + banco + '\n';
            if (cuenta) txt += 'Cuenta: ' + cuenta + '\n';
            if (pmBanco || pmTel || pmCed) {
                txt += 'Pago Móvil: ' + (pmBanco || '') + ' | ' + (pmTel || '') + ' | ' + (pmCed || '') + '\n';
            }
            copiarTexto(txt, this);
        });
    }

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModalVerPago() {
    const modal = document.getElementById('modal-ver-pago');
    if (modal) modal.style.display = 'none';
    document.body.style.overflow = '';
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function copiarTexto(texto, btn) {
    if (!texto) return;
    function exito() {
        if (btn) {
            const original = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check2 text-success"></i> ¡Copiado!';
            setTimeout(function() { btn.innerHTML = original; }, 1800);
        }
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(texto).then(exito).catch(function() {
            fallbackCopy(texto, exito);
        });
    } else {
        fallbackCopy(texto, exito);
    }
}

function fallbackCopy(texto, cb) {
    const ta = document.createElement('textarea');
    ta.value = texto;
    ta.style.position = 'fixed';
    ta.style.left = '-9999px';
    document.body.appendChild(ta);
    ta.select();
    try {
        document.execCommand('copy');
        if (cb) cb();
    } catch(e) {}
    document.body.removeChild(ta);
}

function togglePassVisibility(inputId, btn) {
    const inp = document.getElementById(inputId);
    if (!inp) return;
    const ico = btn ? btn.querySelector('i') : null;
    if (inp.type === 'password') {
        inp.type = 'text';
        if (ico) ico.className = 'bi bi-eye-slash';
    } else {
        inp.type = 'password';
        if (ico) ico.className = 'bi bi-eye';
    }
}
