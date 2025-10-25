<?php
// controller/logout.php
session_start();

$userId  = $_SESSION['user_id'] ?? null;
$usuario = $_SESSION['usuario'] ?? null;
$rol     = $_SESSION['rol'] ?? null;

require_once __DIR__ . '/../model/config.php';

//utilidad
function client_ip(): string {
  $keys = ['HTTP_CLIENT_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'];
  foreach ($keys as $k) {
    if (!empty($_SERVER[$k])) {
      $val = $_SERVER[$k];
      if ($k === 'HTTP_X_FORWARDED_FOR') {
        $parts = array_map('trim', explode(',', $val));
        return $parts[0];
      }
      return $val;
    }
  }
  return '';
}
try {
  $sql = "INSERT INTO access_logs (user_id, usuario, rol, action, success, reason, ip, user_agent)
          VALUES (:uid, :u, :r, 'logout', 1, 'logout', :ip, :ua)";
  $pdo->prepare($sql)->execute([
    ':uid' => $userId,
    ':u'   => $usuario,
    ':r'   => $rol,
    ':ip'  => client_ip(),
    ':ua'  => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
  ]);
} catch (Throwable $e) {
  
}

// Limpiar sesión
$_SESSION = [];
if (ini_get("session.use_cookies")) {
  $p = session_get_cookie_params();
  setcookie(session_name(), '', time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}
session_destroy();

// Redirigir al login
header('Location: ../view/login/login.php');
exit;
