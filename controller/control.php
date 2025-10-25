<?php
// controller/control.php
if (session_status() === PHP_SESSION_NONE) session_start();

const BCRYPT_COST = 12;

// Rutas
const RUTA_PANEL_ADMIN = '../panel-admin/panel-admin.php';
const RUTA_PANEL_USER  = '../panel-usuario/panel-usuario.php';

const TABLA_USU  = 'usuarios';
const CAMPO_USER = 'usuario';

$flash = null;
$flash_type = 'danger';

//Helpers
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

function get_block_reason(array $row): ?string {
  // estado textual
  if (array_key_exists('estado', $row)) {
    $estado = strtolower(trim((string)$row['estado']));
    if (in_array($estado, ['bloqueado','inactivo','suspendido','locked','0'], true)) {
      return 'estado';
    }
  }
  // lock por tiempo
  if (array_key_exists('locked_until', $row)) {
    $lu = (string)$row['locked_until'];
    if ($lu && $lu !== '0000-00-00 00:00:00') {
      try { if ((new DateTime($lu))->getTimestamp() > time()) return 'locked_until'; } catch (Throwable $e) {}
    }
  }
  return null;
}

function log_access(PDO $pdo, array $data): void {
  try {
    $sql = "INSERT INTO access_logs (user_id, usuario, rol, action, success, reason, ip, user_agent)
            VALUES (:user_id, :usuario, :rol, :action, :success, :reason, :ip, :ua)";
    $pdo->prepare($sql)->execute([
      ':user_id' => $data['user_id'] ?? null,
      ':usuario' => $data['usuario'] ?? null,
      ':rol'     => $data['rol'] ?? null,
      ':action'  => $data['action'] ?? 'login',
      ':success' => (int)($data['success'] ?? 0),
      ':reason'  => $data['reason'] ?? null,
      ':ip'      => $data['ip'] ?? null,
      ':ua'      => $data['ua'] ?? null,
    ]);
  } catch (\Throwable $e) {}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btningresar'])) {
  // $pdo viene de model/config.php incluido por la vista de login
  $user = trim($_POST['usuario'] ?? '');
  $pass = $_POST['password'] ?? '';

  if ($user === '' || $pass === '') {
    $flash = 'Completá usuario y contraseña.';
  } else {
    try {
      $stmt = $pdo->prepare("SELECT * FROM ".TABLA_USU." WHERE ".CAMPO_USER." = :u LIMIT 1");
      $stmt->execute([':u' => $user]);
      $row = $stmt->fetch(PDO::FETCH_ASSOC);

      $ip = client_ip();
      $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);

      if (!$row) {
        log_access($pdo, ['user_id'=>null,'usuario'=>$user,'rol'=>null,'action'=>'login','success'=>0,'reason'=>'user_not_found','ip'=>$ip,'ua'=>$ua]);
        $flash = 'Usuario o contraseña inválidos.';
      } else {
        // Chequear bloqueo/estado antes de password
        if ($reason = get_block_reason($row)) {
          log_access($pdo, [
            'user_id'=>$row['id'] ?? null, 'usuario'=>$row[CAMPO_USER] ?? $user,
            'rol'=>strtolower((string)($row['rol'] ?? 'usuario')),
            'action'=>'login', 'success'=>0,
            'reason'=>$reason === 'estado' ? 'blocked' : 'locked_until',
            'ip'=>$ip, 'ua'=>$ua,
          ]);
          $flash = 'Cuenta bloqueada o inactiva.';
        } else {
          //Validar password y migrar si era texto plano
          $pwdCol = array_key_exists('clave',$row) ? 'clave' : (array_key_exists('password',$row) ? 'password' : (array_key_exists('contrasena',$row) ? 'contrasena' : 'clave'));
          $stored = (string)($row[$pwdCol] ?? '');
          $ok = false;
          $info = password_get_info($stored);

          if (!empty($info['algo'])) {
            $ok = password_verify($pass, $stored);
            if ($ok && password_needs_rehash($stored, PASSWORD_BCRYPT, ['cost'=>BCRYPT_COST])) {
              $newHash = password_hash($pass, PASSWORD_BCRYPT, ['cost'=>BCRYPT_COST]);
              $pdo->prepare("UPDATE ".TABLA_USU." SET $pwdCol = :h WHERE id = :id")
                  ->execute([':h'=>$newHash, ':id'=>$row['id'] ?? 0]);
            }
          } else {
            if (hash_equals($stored, $pass)) {
              $ok = true;
              $newHash = password_hash($pass, PASSWORD_BCRYPT, ['cost'=>BCRYPT_COST]);
              $pdo->prepare("UPDATE ".TABLA_USU." SET $pwdCol = :h WHERE id = :id")
                  ->execute([':h'=>$newHash, ':id'=>$row['id'] ?? 0]);
            }
          }

          // rol
          $rol = 'usuario';
          if (array_key_exists('rol',$row) && !empty($row['rol'])) $rol = strtolower(trim((string)$row['rol']));
          else $rol = (strcasecmp((string)($row[CAMPO_USER] ?? ''), 'admin') === 0) ? 'admin' : 'usuario';

          if ($ok) {
            $_SESSION['user_id'] = $row['id'] ?? null;
            $_SESSION['usuario'] = $row[CAMPO_USER] ?? $user;
            $_SESSION['rol']     = $rol;

            log_access($pdo, ['user_id'=>$row['id'] ?? null, 'usuario'=>$row[CAMPO_USER] ?? $user, 'rol'=>$rol, 'action'=>'login', 'success'=>1, 'reason'=>'login', 'ip'=>$ip, 'ua'=>$ua]);

            header('Location: ' . ($rol === 'admin' || $rol === 'administrador' ? RUTA_PANEL_ADMIN : RUTA_PANEL_USER));
            exit;
          } else {
            log_access($pdo, ['user_id'=>$row['id'] ?? null, 'usuario'=>$user, 'rol'=>$rol, 'action'=>'login', 'success'=>0, 'reason'=>'bad_password', 'ip'=>$ip, 'ua'=>$ua]);
            $flash = 'Usuario o contraseña inválidos.';
          }
        }
      }
    } catch (Throwable $e) { $flash = 'Error al validar credenciales.'; }
  }
}

