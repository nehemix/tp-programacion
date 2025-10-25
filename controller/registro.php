<?php
// controller/registro.php
if (session_status() === PHP_SESSION_NONE) session_start();


if (!isset($pdo)) {
  $cfg = __DIR__ . '/../model/config.php';
  if (is_file($cfg)) require_once $cfg;
}

$flash = $flash ?? null;
$flash_type = $flash_type ?? 'danger';
$reg_ok = false;

// Helpers
function hasColumn(PDO $pdo, string $table, string $column): bool {
  $sql = "SELECT COUNT(*) FROM information_schema.columns
          WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?";
  $st = $pdo->prepare($sql);
  $st->execute([$table, $column]);
  return (bool)$st->fetchColumn();
}

function validar_email(?string $email, ?string &$motivo = null): bool {
  if ($email === null || $email === '') { $motivo = 'El email es obligatorio.'; return false; }
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $motivo = 'Email inválido.'; return false; }
  if (strlen($email) > 255) { $motivo = 'Email demasiado largo.'; return false; }
  return true;
}

function validar_password(string $pwd, ?string &$motivo = null): bool {
  if (strlen($pwd) < 8)  { $motivo = 'mínimo 8 caracteres'; return false; }
  if (strlen($pwd) > 64) { $motivo = 'máximo 64 caracteres'; return false; }
  if (preg_match('/\s/', $pwd)) { $motivo = 'no debe contener espacios'; return false; }
  if (!preg_match('/[a-z]/', $pwd)) { $motivo = 'al menos 1 minúscula'; return false; }
  if (!preg_match('/[A-Z]/', $pwd)) { $motivo = 'al menos 1 mayúscula'; return false; }
  if (!preg_match('/\d/',   $pwd))  { $motivo = 'al menos 1 número'; return false; }
  if (!preg_match('/[^\w\s]/', $pwd)) { $motivo = 'al menos 1 símbolo'; return false; }
  return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnregistrar'])) {
  $usuario = trim($_POST['usuario'] ?? '');
  $email   = trim($_POST['email'] ?? '');
  $pass    = $_POST['password']  ?? '';
  $pass2   = $_POST['password2'] ?? '';
  $rol_in  = trim($_POST['rol'] ?? 'usuario');

  // Normalizar rol
  $rol = in_array(strtolower($rol_in), ['admin','administrador'], true) ? 'admin' : 'usuario';

  if ($usuario === '') {
    $flash = 'Ingresá un usuario.';
  } elseif (!validar_email($email, $motivoEmail)) {
    $flash = $motivoEmail;
  } elseif ($pass === '' || $pass2 === '') {
    $flash = 'Completá y repetí la contraseña.';
  } elseif ($pass !== $pass2) {
    $flash = 'Las contraseñas no coinciden.';
  } elseif (!validar_password($pass, $motivoPass)) {
    $flash = 'Contraseña inválida: ' . $motivoPass;
  } else {
    try {
      // Ya existe ese usuario?
      $st = $pdo->prepare("SELECT 1 FROM usuarios WHERE usuario = ? LIMIT 1");
      $st->execute([$usuario]);
      if ($st->fetch()) {
        $flash = 'El usuario ya existe.';
      } else {
        // Si hay columna email y el email no está libre, bloquear
        $hasEmail  = hasColumn($pdo, 'usuarios', 'email');
        if ($hasEmail && $email !== '') {
          $stE = $pdo->prepare("SELECT 1 FROM usuarios WHERE email = ? LIMIT 1");
          $stE->execute([$email]);
          if ($stE->fetch()) {
            throw new RuntimeException('Ese email ya está registrado.');
          }
        }

        $hasRol    = hasColumn($pdo, 'usuarios', 'rol');
        $hasEstado = hasColumn($pdo, 'usuarios', 'estado');

        $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);

        if ($hasEmail) {
          $sql = "INSERT INTO usuarios (usuario, email, clave"
               . ($hasRol ? ", rol" : "")
               . ($hasEstado ? ", estado" : "")
               . ") VALUES (?,?,?"
               . ($hasRol ? ",?" : "")
               . ($hasEstado ? ",?" : "")
               . ")";
          $params = [$usuario, $email, $hash];
        } else {
          $sql = "INSERT INTO usuarios (usuario, clave"
               . ($hasRol ? ", rol" : "")
               . ($hasEstado ? ", estado" : "")
               . ") VALUES (?,?"
               . ($hasRol ? ",?" : "")
               . ($hasEstado ? ",?" : "")
               . ")";
          $params = [$usuario, $hash];
        }

        if ($hasRol)    $params[] = $rol;
        if ($hasEstado) $params[] = 'activo';

        $ins = $pdo->prepare($sql);
        $ins->execute($params);

        $flash = 'Registrado con éxito.';
        $flash_type = 'success';
        $reg_ok = true;
      }
    } catch (Throwable $e) {
      $flash = $e instanceof RuntimeException ? $e->getMessage() : 'Error al registrar.';
      
    }
  }
}


