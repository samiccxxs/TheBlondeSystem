<?php
/**
 * Sistema de Ventas La Rubia
 * Autor: Carlos Samuel Castillo
 * Matrícula: 2024-1306
 */

session_start();

// Incluir configuración
if (!file_exists('config.php')) {
    die('<h2>Error: El sistema no está instalado.</h2><p><a href="install.php">Hacer clic aquí para instalar</a></p>');
}
require_once 'config.php';

// Conexión a la base de datos
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Función para verificar login
function verificarLogin() {
    return isset($_SESSION['usuario_id']);
}

// Procesar login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $usuario = $_POST['usuario'];
    $clave = $_POST['clave'];
    
    $stmt = $pdo->prepare("SELECT id, usuario, clave, nombre, rol FROM usuarios WHERE usuario = ? AND activo = 1");
    $stmt->execute([$usuario]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($clave, $user['clave'])) {
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['usuario'] = $user['usuario'];
        $_SESSION['nombre'] = $user['nombre'];
        $_SESSION['rol'] = $user['rol'];
        header('Location: index.php');
        exit;
    } else {
        $error_login = "Usuario o contraseña incorrectos";
    }
}

// Procesar logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Función para obtener próximo número de recibo
function obtenerProximoRecibo($pdo) {
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(numero_recibo, 5) AS UNSIGNED)) as ultimo FROM facturas WHERE numero_recibo LIKE 'REC-%'");
    $ultimo = $stmt->fetch()['ultimo'] ?? 0;
    return 'REC-' . str_pad($ultimo + 1, 3, '0', STR_PAD_LEFT);
}

// Procesar creación de factura
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_factura']) && verificarLogin()) {
    try {
        $pdo->beginTransaction();
        
        // Verificar o crear cliente
        $cliente_codigo = $_POST['cliente_codigo'];
        $cliente_nombre = $_POST['cliente_nombre'];
        
        $stmt = $pdo->prepare("SELECT id FROM clientes WHERE codigo = ?");
        $stmt->execute([$cliente_codigo]);
        $cliente = $stmt->fetch();
        
        if (!$cliente) {
            $stmt = $pdo->prepare("INSERT INTO clientes (codigo, nombre) VALUES (?, ?)");
            $stmt->execute([$cliente_codigo, $cliente_nombre]);
            $cliente_id = $pdo->lastInsertId();
        } else {
            $cliente_id = $cliente['id'];
        }
        
        // Crear factura
        $numero_recibo = obtenerProximoRecibo($pdo);
        $fecha = date('Y-m-d');
        $total = floatval($_POST['total']);
        $comentario = $_POST['comentario'] ?? '';
        
        $stmt = $pdo->prepare("INSERT INTO facturas (numero_recibo, cliente_id, usuario_id, fecha, subtotal, total, comentario) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$numero_recibo, $cliente_id, $_SESSION['usuario_id'], $fecha, $total, $total, $comentario]);
        $factura_id = $pdo->lastInsertId();
        
        // Insertar detalles
        $productos = json_decode($_POST['productos'], true);
        $stmt = $pdo->prepare("INSERT INTO factura_detalles (factura_id, producto_nombre, cantidad, precio_unitario, total) VALUES (?, ?, ?, ?, ?)");
        
        foreach ($productos as $producto) {
            $stmt->execute([
                $factura_id,
                $producto['nombre'],
                $producto['cantidad'],
                $producto['precio'],
                $producto['total']
            ]);
        }
        
        $pdo->commit();
        $success_message = "Factura $numero_recibo creada exitosamente";
        
        // Redirigir a impresión
        echo "<script>
            if(confirm('Factura creada exitosamente. ¿Desea imprimir el recibo?')) {
                window.open('imprimir_factura.php?id=$factura_id', '_blank', 'width=500,height=700');
            }
        </script>";
        
    } catch (Exception $e) {
        $pdo->rollback();
        $error_message = "Error al crear factura: " . $e->getMessage();
    }
}

// Obtener datos para reportes
$reporte_data = null;
if (isset($_GET['reporte']) && $_GET['fecha'] && verificarLogin()) {
    $fecha = $_GET['fecha'];
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_facturas, COALESCE(SUM(total), 0) as total_ventas 
        FROM facturas 
        WHERE fecha = ? AND estado = 'activa'
    ");
    $stmt->execute([$fecha]);
    $reporte_data = $stmt->fetch();
    
    $stmt = $pdo->prepare("
        SELECT f.numero_recibo, c.nombre as cliente, f.total, f.fecha_creacion
        FROM facturas f
        LEFT JOIN clientes c ON f.cliente_id = c.id
        WHERE f.fecha = ? AND f.estado = 'activa'
        ORDER BY f.fecha_creacion DESC
    ");
    $stmt->execute([$fecha]);
    $facturas_dia = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: #333;
            font-size: 2rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .login-form {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            max-width: 400px;
            margin: 100px auto;
        }
        
        .login-form h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #555;
        }
        
        input[type="text"], input[type="password"], input[type="number"], input[type="date"], textarea, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            background: #667eea;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s;
            margin: 5px;
        }
        
        .btn:hover {
            background: #5a67d8;
        }
        
        .btn-success {
            background: #48bb78;
        }
        
        .btn-success:hover {
            background: #38a169;
        }
        
        .btn-danger {
            background: #f56565;
        }
        
        .btn-danger:hover {
            background: #e53e3e;
        }
        
        .main-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .card h3 {
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .productos-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        .productos-table th, .productos-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        
        .productos-table th {
            background: #f8f9fa;
            font-weight: bold;
        }
        
        .alert {
            padding: 15px;
            margin: 20px 0;
            border-radius: 8px;
        }
        
        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        
        .alert-error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        
        .total-display {
            font-size: 1.5rem;
            font-weight: bold;
            color: #667eea;
            text-align: right;
            margin: 15px 0;
        }
        
        @media (max-width: 768px) {
            .main-content {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <?php if (!verificarLogin()): ?>
        <!-- Formulario de Login -->
        <div class="login-form">
            <h2>🏪 Sistema La Rubia</h2>
            <p style="text-align: center; margin-bottom: 20px; color: #666;">Ingresa tus credenciales para acceder</p>
            
            <?php if (isset($error_login)): ?>
                <div class="alert alert-error"><?php echo $error_login; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="usuario">Usuario:</label>
                    <input type="text" id="usuario" name="usuario" required>
                </div>
                
                <div class="form-group">
                    <label for="clave">Contraseña:</label>
                    <input type="password" id="clave" name="clave" required>
                </div>
                
                <button type="submit" name="login" class="btn" style="width: 100%;">Iniciar Sesión</button>
                
                <div style="margin-top: 20px; padding: 15px; background: #e3f2fd; border-radius: 8px; font-size: 14px;">
                    <strong>Usuario por defecto:</strong><br>
                    Usuario: demo<br>
                    Contraseña: tareafacil25
                </div>
            </form>
        </div>
    <?php else: ?>
        <!-- Sistema Principal -->
        <div class="container">
            <div class="header">
                <h1>🏪 <?php echo SITE_NAME; ?></h1>
                <div class="user-info">
                    <span>Bienvenido, <strong><?php echo $_SESSION['nombre']; ?></strong></span>
                    <a href="?logout" class="btn btn-danger">Cerrar Sesión</a>
                </div>
            </div>
            
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-error"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <div class="main-content">
                <!-- Formulario de Facturación -->
                <div class="card">
                    <h3>📝 Nueva Factura</h3>
                    <form method="POST" id="facturaForm">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                            <div>
                                <label>Fecha:</label>
                                <input type="text" value="<?php echo date('d/m/Y'); ?>" readonly style="background: #f8f9fa;">
                            </div>
                            <div>
                                <label>N° Recibo:</label>
                                <input type="text" value="<?php echo obtenerProximoRecibo($pdo); ?>" readonly style="background: #f8f9fa;">
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 15px; margin-bottom: 20px;">
                            <div class="form-group">
                                <label for="cliente_nombre">Nombre Cliente:</label>
                                <input type="text" id="cliente_nombre" name="cliente_nombre" required>
                            </div>
                        </div>
                        
                        <h4>Productos:</h4>
                        <table class="productos-table" id="productosTable">
                            <thead>
                                <tr>
                                    <th>Nombre del Artículo</th>
                                    <th>Cantidad</th>
                                    <th>Precio Unitario</th>
                                    <th>Total</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody id="productosBody">
                                <tr>
                                    <td><input type="text" class="producto-nombre" placeholder="Nombre del producto" style="width: 100%; border: none; padding: 5px;"></td>
                                    <td><input type="number" class="producto-cantidad" min="1" value="1" style="width: 100%; border: none; padding: 5px;"></td>
                                    <td><input type="number" class="producto-precio" min="0" step="0.01" placeholder="0.00" style="width: 100%; border: none; padding: 5px;"></td>
                                    <td class="producto-total" style="font-weight: bold;">0.00</td>
                                    <td><button type="button" class="btn btn-danger" onclick="eliminarFila(this)" style="padding: 5px 10px;">❌</button></td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <div style="text-align: right; margin: 15px 0;">
                            <button type="button" class="btn" onclick="agregarFila()">➕ Agregar Producto</button>
                        </div>
                        
                        <div class="total-display">
                            Total a Pagar: <?php echo CURRENCY; ?><span id="totalGeneral">0.00</span>
                        </div>
                        
                        <div class="form-group">
                            <label for="comentario">Comentario (Opcional):</label>
                            <textarea id="comentario" name="comentario" rows="3" placeholder="Ej: Pagó en efectivo"></textarea>
                        </div>
                        
                        <div style="text-align: center; margin-top: 20px;">
                            <button type="submit" name="crear_factura" class="btn btn-success">💾 Guardar e Imprimir</button>
                            <button type="button" class="btn" onclick="limpiarFormulario()">🗑️ Cancelar</button>
                        </div>
                        
                        <input type="hidden" name="productos" id="productosHidden">
                        <input type="hidden" name="total" id="totalHidden">
                    </form>
                </div>
                
                <!-- Panel de Reportes -->
                <div class="card">
                    <h3>📊 Reportes Diarios</h3>
                    
                    <form method="GET" style="margin-bottom: 20px;">
                        <div class="form-group">
                            <label for="fecha">Seleccionar Fecha:</label>
                            <input type="date" id="fecha" name="fecha" value="<?php echo $_GET['fecha'] ?? date('Y-m-d'); ?>" required>
                        </div>
                        <button type="submit" name="reporte" value="1" class="btn">📈 Generar Reporte</button>
                    </form>
                    
                    <?php if ($reporte_data): ?>
                        <div style="background: #e8f5e8; padding: 20px; border-radius: 10px; margin: 20px 0;">
                            <h4>📋 Resumen del <?php echo date('d/m/Y', strtotime($_GET['fecha'])); ?></h4>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 15px;">
                                <div>
                                    <div style="font-size: 2rem; font-weight: bold; color: #2d5aa0;">
                                        <?php echo $reporte_data['total_facturas']; ?>
                                    </div>
                                    <div style="color: #666;">Facturas Emitidas</div>
                                </div>
                                <div>
                                    <div style="font-size: 2rem; font-weight: bold; color: #28a745;">
                                        <?php echo CURRENCY . number_format($reporte_data['total_ventas'], 2); ?>
                                    </div>
                                    <div style="color: #666;">Total Recaudado</div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (isset($facturas_dia) && count($facturas_dia) > 0): ?>
                            <h4>🧾 Facturas del Día</h4>
                            <table class="productos-table">
                                <thead>
                                    <tr>
                                        <th>Recibo</th>
                                        <th>Cliente</th>
                                        <th>Total</th>
                                        <th>Hora</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($facturas_dia as $factura): ?>
                                        <tr>
                                            <td><?php echo $factura['numero_recibo']; ?></td>
                                            <td><?php echo $factura['cliente']; ?></td>
                                            <td><?php echo CURRENCY . number_format($factura['total'], 2); ?></td>
                                            <td><?php echo date('H:i', strtotime($factura['fecha_creacion'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <!-- Búsqueda de Clientes -->
                    <div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #eee;">
                        <h4>👥 Búsqueda Rápida de Clientes</h4>
                        <input type="text" id="buscarCliente" placeholder="Buscar por código o nombre..." style="width: 100%; margin: 10px 0;">
                        <div id="resultadosClientes" style="max-height: 200px; overflow-y: auto;"></div>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
            // Variables globales
            let productos = [];
            
            // Función para calcular totales
            function calcularTotales() {
                const filas = document.querySelectorAll('#productosBody tr');
                let totalGeneral = 0;
                productos = [];
                
                filas.forEach(fila => {
                    const nombre = fila.querySelector('.producto-nombre').value;
                    const cantidad = parseFloat(fila.querySelector('.producto-cantidad').value) || 0;
                    const precio = parseFloat(fila.querySelector('.producto-precio').value) || 0;
                    const total = cantidad * precio;
                    
                    fila.querySelector('.producto-total').textContent = total.toFixed(2);
                    totalGeneral += total;
                    
                    if (nombre && cantidad > 0 && precio > 0) {
                        productos.push({
                            nombre: nombre,
                            cantidad: cantidad,
                            precio: precio,
                            total: total
                        });
                    }
                });
                
                document.getElementById('totalGeneral').textContent = totalGeneral.toFixed(2);
                document.getElementById('totalHidden').value = totalGeneral.toFixed(2);
                document.getElementById('productosHidden').value = JSON.stringify(productos);
            }
            
            // Función para agregar nueva fila
            function agregarFila() {
                const tbody = document.getElementById('productosBody');
                const nuevaFila = document.createElement('tr');
                nuevaFila.innerHTML = `
                    <td><input type="text" class="producto-nombre" placeholder="Nombre del producto" style="width: 100%; border: none; padding: 5px;"></td>
                    <td><input type="number" class="producto-cantidad" min="1" value="1" style="width: 100%; border: none; padding: 5px;"></td>
                    <td><input type="number" class="producto-precio" min="0" step="0.01" placeholder="0.00" style="width: 100%; border: none; padding: 5px;"></td>
                    <td class="producto-total" style="font-weight: bold;">0.00</td>
                    <td><button type="button" class="btn btn-danger" onclick="eliminarFila(this)" style="padding: 5px 10px;">❌</button></td>
                `;
                tbody.appendChild(nuevaFila);
                
                // Agregar event listeners a los nuevos inputs
                agregarEventListeners(nuevaFila);
            }
            
            // Función para eliminar fila
            function eliminarFila(btn) {
                if (document.querySelectorAll('#productosBody tr').length > 1) {
                    btn.closest('tr').remove();
                    calcularTotales();
                }
            }
            
            // Función para limpiar formulario
            function limpiarFormulario() {
                document.getElementById('facturaForm').reset();
                document.getElementById('productosBody').innerHTML = `
                    <tr>
                        <td><input type="text" class="producto-nombre" placeholder="Nombre del producto" style="width: 100%; border: none; padding: 5px;"></td>
                        <td><input type="number" class="producto-cantidad" min="1" value="1" style="width: 100%; border: none; padding: 5px;"></td>
                        <td><input type="number" class="producto-precio" min="0" step="0.01" placeholder="0.00" style="width: 100%; border: none; padding: 5px;"></td>
                        <td class="producto-total" style="font-weight: bold;">0.00</td>
                        <td><button type="button" class="btn btn-danger" onclick="eliminarFila(this)" style="padding: 5px 10px;">❌</button></td>
                    </tr>
                `;
                agregarEventListeners();
                calcularTotales();
            }
            
            // Función para agregar event listeners
            function agregarEventListeners(elemento = document) {
                elemento.querySelectorAll('.producto-cantidad, .producto-precio').forEach(input => {
                    input.addEventListener('input', calcularTotales);
                });
            }
            
            // Búsqueda de clientes
            document.getElementById('buscarCliente').addEventListener('input', function() {
                const busqueda = this.value;
                if (busqueda.length < 2) {
                    document.getElementById('resultadosClientes').innerHTML = '';
                    return;
                }
                
                fetch('buscar_cliente.php?q=' + encodeURIComponent(busqueda))
                    .then(response => response.json())
                    .then(data => {
                        let html = '';
                        data.forEach(cliente => {
                            html += `
                                <div style="padding: 10px; border-bottom: 1px solid #eee; cursor: pointer;" 
                                     onclick="seleccionarCliente('${cliente.codigo}', '${cliente.nombre}')">
                                    <strong>${cliente.codigo}</strong> - ${cliente.nombre}
                                </div>
                            `;
                        });
                        document.getElementById('resultadosClientes').innerHTML = html;
                    });
            });
            
            // Función para seleccionar cliente
            function seleccionarCliente(codigo, nombre) {
                document.getElementById('cliente_codigo').value = codigo;
                document.getElementById('cliente_nombre').value = nombre;
                document.getElementById('resultadosClientes').innerHTML = '';
                document.getElementById('buscarCliente').value = '';
            }
            
            // Autocompletar cliente por código
            document.getElementById('cliente_codigo').addEventListener('blur', function() {
                const codigo = this.value;
                if (codigo) {
                    fetch('buscar_cliente.php?codigo=' + encodeURIComponent(codigo))
                        .then(response => response.json())
                        .then(data => {
                            if (data.length > 0) {
                                document.getElementById('cliente_nombre').value = data[0].nombre;
                            }
                        });
                }
            });
            
            // Validación del formulario
            document.getElementById('facturaForm').addEventListener('submit', function(e) {
                if (productos.length === 0) {
                    e.preventDefault();
                    alert('Debe agregar al menos un producto a la factura');
                    return;
                }
                
                const clienteCodigo = document.getElementById('cliente_codigo').value;
                const clienteNombre = document.getElementById('cliente_nombre').value;
                
                if (!clienteCodigo || !clienteNombre) {
                    e.preventDefault();
                    alert('Debe completar los datos del cliente');
                    return;
                }
            });
            
            // Inicializar
            document.addEventListener('DOMContentLoaded', function() {
                agregarEventListeners();
                calcularTotales();
            });
        </script>
    <?php endif; ?>
</body>
</html>="form-group">
                                <label for="cliente_codigo">Código Cliente:</label>
                                <input type="text" id="cliente_codigo" name="cliente_codigo" required>
                            </div>
                            <div class