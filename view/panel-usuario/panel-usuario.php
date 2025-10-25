<?php
session_start();
$rol = strtolower($_SESSION['rol'] ?? '');

if ($rol === 'admin' || $rol === 'administrador') {
  
  header('Location: ../panel-admin/panel-admin.php');
  exit;
}

if ($rol !== 'usuario') {
  // no logueado o sin permisos => al login
  header('Location: ../login/login.php');
  exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Panel de Usuario</title>
  <link rel="stylesheet" href="../../assets/style-user.css">
</head>
<body>
  <main style="max-width:900px;margin:40px auto;padding:0 16px;font-family:system-ui;">
    <header style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
      <h1 style="margin:0">Panel de Usuario</h1>
      <a href="../../controller/logout.php" style="padding:10px 12px;border:1px solid #ccc;border-radius:10px;text-decoration:none">
        Cerrar sesión
      </a>
    </header>

    <section style="background:#111827;color:#e5e7eb;border:1px solid #1f2937;border-radius:12px;padding:16px">
      <p style="margin:0 0 6px 0">Hola, <strong><?= htmlspecialchars($_SESSION['usuario'] ?? 'usuario') ?></strong> 👋</p>
      <p style="margin:0">Este es tu panel. Acá podés ver tus datos, cambiar contraseña, etc.</p>
    </section>

    <section style="margin-top:18px;background:#0f172a;color:#e2e8f0;border:1px solid #1e293b;border-radius:12px;padding:16px">
      <h2 style="margin-top:0">Mi información</h2>
      <ul>
        <li><b>Usuario:</b> <?= htmlspecialchars($_SESSION['usuario'] ?? '') ?></li>
        <li><b>Rol:</b> <?= htmlspecialchars($_SESSION['rol'] ?? '') ?></li>
      </ul>
      
    </section>
  </main>
</body>
</html>
