<?php
/**
 * Sistema de Ventas La Rubia - Instalador
 * Autor: Carlos Samuel Castillo
 * Matrícula: 2024-1306
 */

// Configuración de la base de datos
$db_config = [
    'host' => 'localhost',
    'username' => 'root',
    'password' => '',
    'database' => 'la_rubia_db'
];

// Función para mostrar mensajes con estilo
function showMessage($message, $type = 'info') {
    $color = $type == 'success' ? '#28a745' : ($type == 'error' ? '#dc3545' : '#007bff');
    echo "<div style='padding: 10px; margin: 10px 0; border-left: 4px solid $color; background: #f8f9fa;'>$message</div>";
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalador - Sistema La Rubia</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .btn {
            background: #007bff;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin: 10px 5px;
        }
        .btn:hover {
            background: #0056b3;
        }
        .btn-success {
            background: #28a745;
        }
        .btn-success:hover {
            background: #218838;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        .status {
            padding: 20px;
            margin: 20px 0;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏪 Sistema de Ventas La Rubia</h1>
            <p>Instalador de Base de Datos</p>
        </div>

        <?php
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (isset($_POST['install'])) {
                // Actualizar configuración si se proporcionó
                if (!empty($_POST['db_host'])) $db_config['host'] = $_POST['db_host'];
                if (!empty($_POST['db_user'])) $db_config['username'] = $_POST['db_user'];
                if (!empty($_POST['db_pass'])) $db_config['password'] = $_POST['db_pass'];
                if (!empty($_POST['db_name'])) $db_config['database'] = $_POST['db_name'];

                try {
                    // Conectar a MySQL (sin especificar base de datos)
                    $pdo = new PDO(
                        "mysql:host={$db_config['host']}", 
                        $db_config['username'], 
                        $db_config['password']
                    );
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                    showMessage("✅ Conexión a MySQL establecida correctamente", 'success');

                    // Crear base de datos
                    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db_config['database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    showMessage("✅ Base de datos '{$db_config['database']}' creada", 'success');

                    // Conectar a la base de datos específica
                    $pdo = new PDO(
                        "mysql:host={$db_config['host']};dbname={$db_config['database']}", 
                        $db_config['username'], 
                        $db_config['password']
                    );

                    // Crear tabla de usuarios
                    $sql_users = "
                    CREATE TABLE IF NOT EXISTS usuarios (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        usuario VARCHAR(50) UNIQUE NOT NULL,
                        clave VARCHAR(255) NOT NULL,
                        nombre VARCHAR(100) NOT NULL,
                        rol ENUM('admin', 'vendedor') DEFAULT 'vendedor',
                        activo BOOLEAN DEFAULT TRUE,
                        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    )";
                    $pdo->exec($sql_users);
                    showMessage("✅ Tabla 'usuarios' creada", 'success');

                    // Crear tabla de clientes
                    $sql_clients = "
                    CREATE TABLE IF NOT EXISTS clientes (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        codigo VARCHAR(20) UNIQUE NOT NULL,
                        nombre VARCHAR(100) NOT NULL,
                        telefono VARCHAR(20),
                        direccion TEXT,
                        email VARCHAR(100),
                        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    )";
                    $pdo->exec($sql_clients);
                    showMessage("✅ Tabla 'clientes' creada", 'success');

                    // Crear tabla de productos
                    $sql_products = "
                    CREATE TABLE IF NOT EXISTS productos (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        nombre VARCHAR(100) NOT NULL,
                        precio DECIMAL(10,2) NOT NULL,
                        stock INT DEFAULT 0,
                        activo BOOLEAN DEFAULT TRUE,
                        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    )";
                    $pdo->exec($sql_products);
                    showMessage("✅ Tabla 'productos' creada", 'success');

                    // Crear tabla de facturas
                    $sql_invoices = "
                    CREATE TABLE IF NOT EXISTS facturas (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        numero_recibo VARCHAR(20) UNIQUE NOT NULL,
                        cliente_id INT,
                        usuario_id INT,
                        fecha DATE NOT NULL,
                        subtotal DECIMAL(10,2) NOT NULL,
                        impuesto DECIMAL(10,2) DEFAULT 0,
                        total DECIMAL(10,2) NOT NULL,
                        comentario TEXT,
                        estado ENUM('activa', 'anulada') DEFAULT 'activa',
                        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (cliente_id) REFERENCES clientes(id),
                        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
                    )";
                    $pdo->exec($sql_invoices);
                    showMessage("✅ Tabla 'facturas' creada", 'success');

                    // Crear tabla de detalles de factura
                    $sql_invoice_details = "
                    CREATE TABLE IF NOT EXISTS factura_detalles (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        factura_id INT NOT NULL,
                        producto_nombre VARCHAR(100) NOT NULL,
                        cantidad INT NOT NULL,
                        precio_unitario DECIMAL(10,2) NOT NULL,
                        total DECIMAL(10,2) NOT NULL,
                        FOREIGN KEY (factura_id) REFERENCES facturas(id) ON DELETE CASCADE
                    )";
                    $pdo->exec($sql_invoice_details);
                    showMessage("✅ Tabla 'factura_detalles' creada", 'success');

                    // Insertar usuario por defecto
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario = ?");
                    $stmt->execute(['demo']);
                    
                    if ($stmt->fetchColumn() == 0) {
                        $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, clave, nombre, rol) VALUES (?, ?, ?, ?)");
                        $clave_hash = password_hash('tareafacil25', PASSWORD_DEFAULT);
                        $stmt->execute(['demo', $clave_hash, 'Usuario Demo', 'admin']);
                        showMessage("✅ Usuario por defecto creado: demo / tareafacil25", 'success');
                    } else {
                        showMessage("ℹ️ Usuario 'demo' ya existe", 'info');
                    }

                    // Insertar datos de ejemplo
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM clientes");
                    $stmt->execute();
                    
                    if ($stmt->fetchColumn() == 0) {
                        // Clientes de ejemplo
                        $clientes_ejemplo = [
                            ['C001', 'Juan Pérez', '809-555-0001', 'Calle Primera #123, Santo Domingo'],
                            ['C002', 'María García', '809-555-0002', 'Av. Principal #456, Santiago'],
                            ['C003', 'Pedro Martínez', '809-555-0003', 'Calle Central #789, La Vega']
                        ];

                        $stmt = $pdo->prepare("INSERT INTO clientes (codigo, nombre, telefono, direccion) VALUES (?, ?, ?, ?)");
                        foreach ($clientes_ejemplo as $cliente) {
                            $stmt->execute($cliente);
                        }
                        showMessage("✅ Clientes de ejemplo insertados", 'success');

                        // Productos de ejemplo
                        $productos_ejemplo = [
                            ['Coca Cola 2L', 85.00, 50],
                            ['Pan Tostado', 25.00, 30],
                            ['Leche UHT 1L', 65.00, 25],
                            ['Arroz 5Lb', 120.00, 20],
                            ['Aceite Vegetal', 180.00, 15]
                        ];

                        $stmt = $pdo->prepare("INSERT INTO productos (nombre, precio, stock) VALUES (?, ?, ?)");
                        foreach ($productos_ejemplo as $producto) {
                            $stmt->execute($producto);
                        }
                        showMessage("✅ Productos de ejemplo insertados", 'success');
                    }

                    // Crear archivo de configuración
                    $config_content = "<?php\n";
                    $config_content .= "// Configuración de Base de Datos - Sistema La Rubia\n";
                    $config_content .= "define('DB_HOST', '{$db_config['host']}');\n";
                    $config_content .= "define('DB_NAME', '{$db_config['database']}');\n";
                    $config_content .= "define('DB_USER', '{$db_config['username']}');\n";
                    $config_content .= "define('DB_PASS', '{$db_config['password']}');\n";
                    $config_content .= "\n// Configuración del sistema\n";
                    $config_content .= "define('SITE_NAME', 'Sistema La Rubia');\n";
                    $config_content .= "define('CURRENCY', 'RD$');\n";
                    $config_content .= "?>";

                    file_put_contents('config.php', $config_content);
                    showMessage("✅ Archivo de configuración creado (config.php)", 'success');

                    echo "<div class='status' style='background: #d4edda; border: 1px solid #c3e6cb; color: #155724;'>";
                    echo "<h3>🎉 ¡Instalación Completada Exitosamente!</h3>";
                    echo "<p><strong>Credenciales de acceso:</strong></p>";
                    echo "<ul>";
                    echo "<li><strong>Usuario:</strong> demo</li>";
                    echo "<li><strong>Contraseña:</strong> tareafacil25</li>";
                    echo "</ul>";
                    echo "<p>El sistema está listo para usar. Puedes acceder creando el archivo index.php con el sistema de login.</p>";
                    echo "<a href='index.php' class='btn btn-success'>Ir al Sistema</a>";
                    echo "</div>";

                } catch (PDOException $e) {
                    showMessage("❌ Error durante la instalación: " . $e->getMessage(), 'error');
                }
            }
        } else {
        ?>
            <form method="POST" action="">
                <h3>Configuración de Base de Datos</h3>
                <p>Configura los datos de conexión a tu base de datos MySQL:</p>
                
                <div class="form-group">
                    <label for="db_host">Servidor (Host):</label>
                    <input type="text" id="db_host" name="db_host" value="localhost" placeholder="localhost">
                </div>

                <div class="form-group">
                    <label for="db_user">Usuario de MySQL:</label>
                    <input type="text" id="db_user" name="db_user" value="root" placeholder="root">
                </div>

                <div class="form-group">
                    <label for="db_pass">Contraseña de MySQL:</label>
                    <input type="password" id="db_pass" name="db_pass" placeholder="Dejar vacío si no tiene contraseña">
                </div>

                <div class="form-group">
                    <label for="db_name">Nombre de la Base de Datos:</label>
                    <input type="text" id="db_name" name="db_name" value="la_rubia_db" placeholder="la_rubia_db">
                </div>

                <div style="background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <h4>⚠️ Importante:</h4>
                    <ul>
                        <li>Asegúrate de que MySQL esté ejecutándose</li>
                        <li>Usted debe tener permisos para crear bases de datos</li>
                        <li>Se creará automáticamente la base de datos si no existe</li>
                        <li>Se insertará el usuario por defecto: <strong>demo / tareafacil25</strong></li>
                    </ul>
                </div>

                <button type="submit" name="install" class="btn">🚀 Instalar Sistema La Rubia</button>
            </form>
        <?php } ?>
    </div>
</body>
</html>