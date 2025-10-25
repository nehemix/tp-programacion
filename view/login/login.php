<?php
// View: login

include "../../model/config.php";
include "../../controller/control.php";


$flash = $flash ?? '';
$flash_type = $flash_type ?? 'danger';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Iniciar sesión</title>


  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/mdb-ui-kit@latest/css/mdb.min.css" />

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>


  <link rel="stylesheet" href="../../assets/style-login.css">
</head>
<body class="bg-dark">

  <main class="min-vh-100 d-flex align-items-center justify-content-center p-3">
    <div class="card shadow-3 w-100" style="max-width: 420px;">
      <div class="card-body p-4 p-md-5">
        <h1 class="h4 text-center mb-1">Iniciar sesión</h1>
        <p class="text-muted text-center mb-4">Accedé a tu cuenta</p>

        <form action="" method="post" autocomplete="on" novalidate>
          <!-- Usuario -->
          <div class="form-outline mb-3">
            <input
              type="text"
              name="usuario"
              id="usuario"
              class="form-control"
              required
              autocomplete="username"
              inputmode="text"
            />
            <label class="form-label" for="usuario">Usuario</label>
          </div>

          <!-- Contraseña con ojo -->
          <div class="mb-2 position-relative">
            <div class="form-outline mb-0">
              <input
                type="password"
                name="password"
                id="password"
                class="form-control pe-5"
                required
                autocomplete="current-password"
              />
              <label class="form-label" for="password">Contraseña</label>
            </div>

            <!-- Botón ojito -->
            <button
              type="button"
              id="togglePassword"
              class="btn btn-link btn-sm position-absolute end-0 top-50 translate-middle-y me-2"
              aria-label="Mostrar contraseña"
              aria-pressed="false"
              tabindex="0"
            >
              <i class="fa-solid fa-eye" id="icon-eye-open" aria-hidden="true"></i>
              <i class="fa-solid fa-eye-slash d-none" id="icon-eye-closed" aria-hidden="true"></i>
            </button>
          </div>

          <!-- Botón ingresar -->
          <button name="btningresar" type="submit" class="btn btn-primary w-100 mb-3">Ingresar</button>

          <!-- ALERTA: mensajes del controlador -->
          <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $flash_type === 'success' ? 'success' : 'danger' ?> mt-2" role="alert">
              <?= htmlspecialchars($flash) ?>
            </div>
          <?php endif; ?>

          <!-- Registro -->
          <p class="text-center mb-0">
            ¿No tenés cuenta? <a href="../registro/registro.php">Creá una</a>
          </p>
        </form>
      </div>
    </div>
  </main>


  <script src="https://cdn.jsdelivr.net/npm/mdb-ui-kit@latest/js/mdb.min.js"></script>

  <script src="../../assets/script-login.js"></script>
</body>
</html>
