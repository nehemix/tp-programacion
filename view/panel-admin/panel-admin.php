<?php
// view/panel-admin/panel-admin.php
session_start();
$rol = strtolower($_SESSION['rol'] ?? '');
if (!in_array($rol, ['admin','administrador'], true)) {
  header('Location: ../login/login.php');
  exit;
}

require_once "../../model/config.php";

// Helpers
function hasColumn(PDO $pdo, string $table, string $column): bool {
  $sql = "SELECT COUNT(*) FROM information_schema.columns
          WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?";
  $st = $pdo->prepare($sql); $st->execute([$table, $column]);
  return (bool)$st->fetchColumn();
}
function h(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

// Métricas desde DB
$totalUsers = 0; $activeUsers = 0; $adminUsers = 0;
try {
  $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();

  if (hasColumn($pdo, 'usuarios', 'estado')) {
    $activeUsers = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE LOWER(estado) = 'activo'")->fetchColumn();
  } else {
    $activeUsers = $totalUsers;
  }

  if (hasColumn($pdo, 'usuarios', 'rol')) {
    $adminUsers = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE LOWER(rol) IN ('admin','administrador')")->fetchColumn();
  } else {
    $adminUsers = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE LOWER(usuario) = 'admin'")->fetchColumn();
  }
} catch (Throwable $e) {
 
}

//Logs de accesos
$logs = [];
try {
  $st = $pdo->query("SELECT id, user_id, usuario, rol, action, success, reason, ip, user_agent, created_at
                     FROM access_logs
                     ORDER BY created_at DESC, id DESC
                     LIMIT 200");
  $logs = $st->fetchAll();
} catch (Throwable $e) {
  $logs = [];
}

// ===== Usuarios iniciales
$hasEmail = hasColumn($pdo, 'usuarios', 'email');
$hasRol   = hasColumn($pdo, 'usuarios', 'rol');
$hasEst   = hasColumn($pdo, 'usuarios', 'estado');
$hasDOB   = hasColumn($pdo, 'usuarios', 'fecha_nacimiento');

$cols = "id, usuario";
$cols .= $hasEmail ? ", email" : ", NULL AS email";
$cols .= $hasRol   ? ", rol"   : ", 'usuario' AS rol";
$cols .= $hasEst   ? ", estado": ", 'activo' AS estado";
$cols .= $hasDOB   ? ", fecha_nacimiento" : ", NULL AS fecha_nacimiento";

$initialUsers = [];
try {
  $sqlUsers = "SELECT $cols FROM usuarios ORDER BY id ASC LIMIT 500";
  $initialUsers = $pdo->query($sqlUsers)->fetchAll();
} catch (Throwable $e) {
  $initialUsers = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Panel de Administración</title>
  <link rel="stylesheet" href="../../assets/style-admin.css?v=1">
</head>
<body>
<div id="app" class="app">
  <!-- Sidebar -->
  <aside class="sidebar" aria-label="Barra lateral de navegación">
    <div class="brand">
      <span class="logo" aria-hidden="true">⚙️</span>
      <strong>Admin</strong><span class="muted">Panel</span>
    </div>
    <nav class="menu">
      <a href="#dashboard" class="active">Dashboard</a>
      <a href="#usuarios">Usuarios</a>
      <a href="#accesos">Accesos</a>
      
    </nav>
    <a href="../../controller/logout.php" class="btn outline w-100 mt-auto">Cerrar sesión</a>
  </aside>

  <!-- Main -->
  <main class="content">
    <header class="topbar">
      
      <div class="search">
        <input type="search" id="search" placeholder="Buscar (usuarios/logs)..." aria-label="Buscar" />
      </div>
      <div class="user">
        <div class="avatar" aria-hidden="true">A</div>
        <span class="user-name"><?= h($_SESSION['usuario'] ?? 'Admin') ?></span>
      </div>
    </header>

    <!-- Dashboard -->
    <section id="dashboard" class="page">
      <h1>Dashboard</h1>
      <div class="cards">
        <article class="card">
          <div class="card-title">Usuarios totales</div>
          <div class="card-value" id="metricTotal"><?= (int)$totalUsers ?></div>
          <div class="card-sub">Registrados</div>
        </article>
        <article class="card">
          <div class="card-title">Activos</div>
          <div class="card-value" id="metricActivos"><?= (int)$activeUsers ?></div>
          <div class="card-sub">Con acceso habilitado</div>
        </article>
        <article class="card">
          <div class="card-title">Admins</div>
          <div class="card-value" id="metricAdmins"><?= (int)$adminUsers ?></div>
          <div class="card-sub">Con rol administrador</div>
        </article>
        <article class="card">
          <div class="card-title">Última actualización</div>
          <div class="card-value small" id="metricUpdated"><?= date('Y-m-d H:i:s') ?></div>
          <div class="card-sub">Fecha y hora del servidor</div>
        </article>
      </div>
    </section>

    <!-- Usuarios -->
    <section id="usuarios" class="page">
      <div class="panel">
        <div class="panel-header">
          <h2>Usuarios</h2>
          <div class="actions" style="gap:8px;display:flex;align-items:center">
            
            <select id="roleFilter" aria-label="Filtrar por rol">
              <option value="">Todos los roles</option>
              <option value="admin">Admin</option>
              <option value="usuario">Usuario</option>
            </select>
          </div>
        </div>

        <div class="table-wrapper">
          <table id="usersTable">
            <thead>
              <tr>
                <th data-sort="number">ID</th>
                <th data-sort="string">Usuario</th>
                <th data-sort="string">Email</th>
                <th data-sort="string">Rol</th>
                <th data-sort="string">Estado</th>
                <th data-sort="string">Fecha Nac.</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
            <?php if (!empty($initialUsers)): ?>
              <?php foreach ($initialUsers as $u): ?>
                <?php
                  $id          = (int)($u['id'] ?? 0);
                  $usuario     = (string)($u['usuario'] ?? '');
                  $email       = (string)($u['email'] ?? '');
                  $rolU        = strtolower((string)($u['rol'] ?? 'usuario'));
                  $estadoLower = strtolower((string)($u['estado'] ?? 'activo'));
                  $dob         = (string)($u['fecha_nacimiento'] ?? '');
                  $isBlocked   = in_array($estadoLower, ['bloqueado','inactivo','locked'], true);
                  $estadoClass = $estadoLower === 'activo' ? 'success' : ($isBlocked ? 'danger' : 'muted');
                ?>
                <tr
                  data-id="<?= $id ?>"
                  data-usuario="<?= h($usuario) ?>"
                  data-email="<?= h($email) ?>"
                  data-rol="<?= h($rolU) ?>"
                  data-estado="<?= h($estadoLower) ?>"
                >
                  <td><?= $id ?></td>
                  <td><?= h($usuario) ?></td>
                  <td><?= h($email) ?></td>
                  <td><span class="tag <?= $rolU === 'admin' ? 'tag-admin':'tag-usuario' ?>"><?= h($u['rol'] ?? 'usuario') ?></span></td>
                  <td><span class="badge <?= $estadoClass ?>"><?= h($u['estado'] ?? 'activo') ?></span></td>
                  <td>
                    <span class="dob-text"><?= h($dob) ?></span>
                    <button class="btn small" data-action="edit-dob" title="Editar fecha">✎</button>
                  </td>
                  <td class="actions">
                    <!-- botón: bloquear/desbloquear -->
                    <button
                      class="btn small"
                      data-action="toggle-block"
                      title="<?= $isBlocked ? 'Desbloquear' : 'Bloquear' ?>">
                      <?= $isBlocked ? 'Desbloquear' : 'Bloquear' ?>
                    </button>

                    

                    
                    <button class="btn small danger" data-action="delete">Eliminar</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="7" style="text-align:center">No hay usuarios</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <p class="hint">Ves todos los usuarios al entrar. El buscador por email refresca desde el servidor.</p>
    </section>

    <!-- logs -->
    <section id="accesos" class="page">
      <div class="panel">
        <div class="panel-header">
          <h2>Accesos (últimos 200)</h2>
          <div class="actions">
            <span class="hint">Usá la búsqueda global para filtrar.</span>
          </div>
        </div>
        <div class="table-wrapper">
          <table id="logsTable">
            <thead>
              <tr>
                <th data-sort="string">Fecha</th>
                <th data-sort="string">Usuario</th>
                <th data-sort="string">Rol</th>
                <th data-sort="string">Acción</th>
                <th data-sort="string">Resultado</th>
                <th data-sort="string">Motivo</th>
                <th data-sort="string">IP</th>
                <th data-sort="string">User Agent</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
              <tr>
                <td><?= h($l['created_at']) ?></td>
                <td><?= h($l['usuario'] ?? '') ?></td>
                <td><?= h($l['rol'] ?? '') ?></td>
                <td><?= h($l['action']) ?></td>
                <td>
                  <span class="badge <?= $l['success'] ? 'success' : 'muted' ?>">
                    <?= $l['success'] ? 'OK' : 'Fallo' ?>
                  </span>
                </td>
                <td><?= h($l['reason'] ?? '') ?></td>
                <td><?= h($l['ip'] ?? '') ?></td>
                <td title="<?= h($l['user_agent'] ?? '') ?>">
                  <?= h(mb_strimwidth($l['user_agent'] ?? '', 0, 60, '…')) ?>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    


<script>
// Ruta base del backend del admin
window.ADMIN_API_BASE = window.ADMIN_API_BASE || "../../controller/admin_user.php";
</script>


<script src="../../assets/script-admin.js"></script>
</html>
