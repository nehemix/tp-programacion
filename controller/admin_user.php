<?php
// controller/admin_user.php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

try {
  if (empty($_SESSION['rol']) || !in_array(strtolower((string)$_SESSION['rol']), ['admin','administrador'], true)) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'forbidden']); exit;
  }

  $root = dirname(__DIR__);
  require_once $root . '/model/config.php'; // debe definir $pdo (PDO)

  function hasColumn(PDO $pdo, string $table, string $column): bool {
    $sql = "SELECT COUNT(*) FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?";
    $st = $pdo->prepare($sql); $st->execute([$table, $column]);
    return (bool)$st->fetchColumn();
  }
  function norm_rol(?string $r): string { return in_array(strtolower((string)$r), ['admin','administrador'], true) ? 'admin' : 'usuario'; }
  function json_ok(array $extra = []) { echo json_encode(['ok'=>true]+$extra); exit; }
  function json_err(string $msg, int $code=200){ if($code!==200) http_response_code($code); echo json_encode(['ok'=>false,'error'=>$msg]); exit; }

  $action = $_REQUEST['action'] ?? 'list';
  $TABLE  = 'usuarios';

  $hasEmail  = hasColumn($pdo, $TABLE, 'email');
  $hasRol    = hasColumn($pdo, $TABLE, 'rol');
  $hasEstado = hasColumn($pdo, $TABLE, 'estado');
  $hasDob    = hasColumn($pdo, $TABLE, 'fecha_nacimiento');
  $hasLock   = hasColumn($pdo, $TABLE, 'locked_until');
  $canToggle = $hasEstado || $hasLock;

  if ($action === 'list') {
    $q = trim((string)($_GET['q'] ?? ''));
    $cols = "id, usuario"
          . ($hasEmail  ? ", email" : "")
          . ($hasRol    ? ", rol" : "")
          . ($hasEstado ? ", estado" : "")
          . ($hasDob    ? ", fecha_nacimiento" : "")
          . ($hasLock   ? ", locked_until" : "");

    if ($q !== '') {
      $st = $pdo->prepare("SELECT $cols FROM $TABLE WHERE usuario LIKE :q" . ($hasEmail? " OR email LIKE :q" : "") . " ORDER BY id ASC");
      $st->execute([':q'=>"%$q%"]);
    } else {
      $st = $pdo->query("SELECT $cols FROM $TABLE ORDER BY id ASC");
    }
    $data = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($data as &$u) {
      if ($hasRol)    $u['rol'] = norm_rol($u['rol'] ?? 'usuario');
      if ($hasEstado) $u['estado'] = $u['estado'] ?? 'activo';
      if (!$hasEstado && $hasLock) {
        // Si no hay 'estado' pero hay 'locked_until', derivá estado
        $u['estado'] = (!empty($u['locked_until']) && $u['locked_until'] !== '0000-00-00 00:00:00' && strtotime($u['locked_until']) > time()) ? 'bloqueado' : 'activo';
      }
    }
    json_ok(['data'=>$data]);
  }

  if ($action === 'block') {
    if (!$canToggle) json_err("Falta columna 'estado' o 'locked_until' en usuarios.");
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) json_err('id_required');

    if ($hasRol) {
      $r = $pdo->prepare("SELECT rol FROM $TABLE WHERE id = ?"); $r->execute([$id]);
      $rol = norm_rol($r->fetchColumn());
      if ($rol === 'admin') json_err('no_block_admin');
    }
    if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $id) json_err('no_self_block');

    if ($hasEstado) $pdo->prepare("UPDATE $TABLE SET estado = 'bloqueado' WHERE id = ?")->execute([$id]);
    if ($hasLock)   $pdo->prepare("UPDATE $TABLE SET locked_until = DATE_ADD(NOW(), INTERVAL 36500 DAY) WHERE id = ?")->execute([$id]);

    $col = $hasEstado ? 'estado' : 'locked_until';
    $st2 = $pdo->prepare("SELECT $col FROM $TABLE WHERE id = ?"); $st2->execute([$id]);
    $v = $st2->fetchColumn();
    json_ok(['id'=>$id, 'estado'=>$hasEstado ? 'bloqueado' : 'bloqueado']);
  }

  if ($action === 'unlock' || $action === 'activate') {
    if (!$canToggle) json_err("Falta columna 'estado' o 'locked_until' en usuarios.");
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) json_err('id_required');

    if ($hasEstado) $pdo->prepare("UPDATE $TABLE SET estado = 'activo' WHERE id = ?")->execute([$id]);
    if ($hasLock)   $pdo->prepare("UPDATE $TABLE SET locked_until = NULL WHERE id = ?")->execute([$id]);

    json_ok(['id'=>$id, 'estado'=>'activo']);
  }

  if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) json_err('id_required');

    if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $id) json_err('no_self_delete');
    if ($hasRol) {
      $r = $pdo->prepare("SELECT rol FROM $TABLE WHERE id = ?"); $r->execute([$id]);
      $rol = norm_rol($r->fetchColumn());
      if ($rol === 'admin') json_err('no_delete_admin');
    }

    $pdo->prepare("DELETE FROM $TABLE WHERE id = ?")->execute([$id]);
    json_ok(['id'=>$id]);
  }

  if ($action === 'update_dob') {
    if (!$hasDob) json_err("Falta columna 'fecha_nacimiento' en usuarios.");
    $id  = (int)($_POST['id'] ?? 0);
    $dob = trim((string)($_POST['fecha_nacimiento'] ?? ''));
    if ($id <= 0) json_err('id_required');

    if ($dob !== '') {
      if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) json_err('bad_date');
      [$y,$m,$d] = array_map('intval', explode('-', $dob));
      if (!checkdate($m,$d,$y)) json_err('bad_date');
    } else {
      $dob = null;
    }
    $pdo->prepare("UPDATE $TABLE SET fecha_nacimiento = :dob WHERE id = :id")->execute([':dob'=>$dob, ':id'=>$id]);
    json_ok(['id'=>$id, 'fecha_nacimiento'=>$dob]);
  }

  json_err('unknown_action');
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'server_error']);
}
