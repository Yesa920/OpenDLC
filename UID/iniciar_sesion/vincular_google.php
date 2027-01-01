<?php
// Vincula o desvincula Google en la cuenta con la que YA has entrado, y vuelve a cliente.php
require_once __DIR__ . '/../../auth.php';
requerir_cliente();

function volver($mensaje) {
    $_SESSION['msg_google'] = $mensaje;
    header('Location: ../../cliente.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !hash_equals($_SESSION['csrf_vincular'] ?? '', $_POST['csrf'] ?? '')) {
    volver('Petición no válida.');
}

$id = (int)$_SESSION['id_cliente'];
$c = mysqli_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASS'), getenv('DB_NAME')) or die("Error de conexion");

if (isset($_POST['desvincular'])) {
    // Solo si tiene contraseña; si no, se quedaria sin forma de entrar
    $st = $c->prepare("UPDATE cliente SET google_id = NULL WHERE id_cliente = ? AND contrasegna <> ''");
    $st->bind_param('i', $id);
    $st->execute();
    volver('Cuenta de Google desvinculada.');
}

require __DIR__ . '/../../vendor/autoload.php';
try {
    $g = (new Google\Client(['client_id' => getenv('GOOGLE_CLIENT_ID')]))->verifyIdToken($_POST['credential'] ?? '');
} catch (Throwable $e) {
    $g = false;
}
if (!$g || empty($g['email_verified'])) {
    volver('No se pudo comprobar la cuenta de Google.');
}

// El correo de Google tiene que ser EL MISMO que el de tu cuenta
$st = $c->prepare("SELECT email FROM cliente WHERE id_cliente = ?");
$st->bind_param('i', $id);
$st->execute();
$email = $st->get_result()->fetch_assoc()['email'] ?? '';
if (strcasecmp($email, $g['email']) !== 0) {
    volver('Ese Google es de otro correo. Usa ' . $email);
}

try {
    $st = $c->prepare("UPDATE cliente SET google_id = ? WHERE id_cliente = ?");
    $st->bind_param('si', $g['sub'], $id);
    $st->execute();
} catch (mysqli_sql_exception $e) {   // google_id es UNIQUE
    volver('Esa cuenta de Google ya está vinculada a otro usuario.');
}
volver('Cuenta de Google vinculada.');
