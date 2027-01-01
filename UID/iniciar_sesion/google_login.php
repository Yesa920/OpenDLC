<?php
// Recibe lo que manda Google al pulsar el boton. Sirve para registrarse Y para entrar.
session_start();
require __DIR__ . '/../../vendor/autoload.php';

function volver($mensaje) {
    $_SESSION['login_error'] = $mensaje;
    header('Location: acceso.php');
    exit();
}

// 1) Comprobar que la peticion viene de nuestro boton (anti-CSRF)
$csrf = $_POST['g_csrf_token'] ?? '';
if ($csrf === '' || $csrf !== ($_COOKIE['g_csrf_token'] ?? '')) {
    volver('No se pudo entrar con Google. Vuelve a probar.');
}

// 2) Comprobar que el token lo ha firmado Google y es para NUESTRA web
try {
    $cliente_google = new Google\Client(['client_id' => getenv('GOOGLE_CLIENT_ID')]);
    $g = $cliente_google->verifyIdToken($_POST['credential'] ?? '');
} catch (Throwable $e) {
    error_log('Login Google: ' . $e->getMessage());
    $g = false;
}
if (!$g || empty($g['email']) || empty($g['email_verified'])) {
    volver('No se pudo comprobar tu cuenta de Google.');
}

$conexion = mysqli_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASS'), getenv('DB_NAME')) or die("Error de conexion");

// 3) Ya ha entrado antes con Google?
$st = $conexion->prepare("SELECT id_cliente, nombre, email FROM cliente WHERE google_id = ?");
$st->bind_param('s', $g['sub']);
$st->execute();
$cliente = $st->get_result()->fetch_assoc();
$st->close();

// 4) Si no, se le crea la cuenta
if (!$cliente) {
    $st = $conexion->prepare("SELECT id_cliente FROM cliente WHERE email = ?");
    $st->bind_param('s', $g['email']);
    $st->execute();
    $yaExiste = $st->get_result()->fetch_assoc();
    $st->close();
    // No se une sola: el registro normal no verifica el correo, y otro podria haberlo usado
    if ($yaExiste) {
        // Se apunta y se vinculara cuando demuestre que sabe la contraseña
        $_SESSION['google_pendiente'] = ['sub' => $g['sub'], 'email' => $g['email'], 'hora' => time()];
        $_SESSION['login_usuario'] = $g['email'];
        volver('Ya tienes cuenta con ese correo. Pon tu contraseña una vez y quedará vinculada con Google.');
    }

    $nombre   = mb_substr($g['given_name'] ?? $g['name'] ?? 'Cliente', 0, 50);
    $apellido = mb_substr($g['family_name'] ?? '', 0, 50);
    $email    = $g['email'];
    // contrasegna vacia: con ella no se puede entrar por el formulario normal
    $st = $conexion->prepare("INSERT INTO cliente (nombre, apellido, email, contrasegna, google_id) VALUES (?, ?, ?, '', ?)");
    $st->bind_param('ssss', $nombre, $apellido, $email, $g['sub']);
    $st->execute();
    $cliente = ['id_cliente' => $st->insert_id, 'nombre' => $nombre, 'email' => $email];
    $st->close();
}
mysqli_close($conexion);

// 5) Iniciar sesion igual que hace acceso_handler.php
session_regenerate_id(true);
$_SESSION['ua']         = $_SERVER['HTTP_USER_AGENT'] ?? '';   // auth.php lo comprueba
$_SESSION['id_cliente'] = $cliente['id_cliente'];
$_SESSION['nombre']     = $cliente['nombre'];
$_SESSION['email']      = $cliente['email'];
header('Location: ../../cliente.php');
exit();
