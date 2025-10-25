<?php

require_once "../../model/config.php";
require_once "../../controller/registro.php";
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Crear cuenta</title>

  
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/mdb-ui-kit@latest/css/mdb.min.css" />
  
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>

  <link rel="stylesheet" href="../../assets/style-registro.css">
</head>
<body class="bg-dark">
  <main class="min-vh-100 d-flex align-items-center justify-content-center p-3">
    <div class="card shadow-3 w-100" style="max-width: 520px;">
      <div class="card-body p-4 p-md-5">
        <h1 class="h4 text-center mb-1">Crear cuenta</h1>
        <p class="text-muted text-center mb-4">Completá tus datos</p>

        <!-- ALERTAS -->
        <?php if (!empty($flash)): ?>
          <div class="alert alert-<?= $flash_type === 'success' ? 'success' : 'danger' ?> mt-2" role="alert">
            <?= htmlspecialchars($flash) ?>
          </div>
          <?php if (!empty($reg_ok)): ?>
            
          <?php endif; ?>
        <?php endif; ?>

        
        <form id="registerForm" action="" method="post" autocomplete="on">
          <!-- Usuario -->
          <div class="form-outline mb-3">
            <input type="text" name="usuario" id="usuario" class="form-control" required />
            <label class="form-label" for="usuario">Usuario</label>
            <div class="invalid-feedback">Ingresá un usuario.</div>
          </div>

          <!-- mail -->
          <div class="form-outline mb-3">
            <input type="email" name="email" id="email" class="form-control" required />
            <label class="form-label" for="email">Email</label>
            <div class="invalid-feedback">Ingresá un email válido.</div>
          </div>

          <!-- contraseña -->
          <div class="mb-3 position-relative">
            <div class="form-outline mb-0">
              <input
                type="password"
                name="password"
                id="password"
                class="form-control pe-5"
                required
                minlength="8"
                maxlength="64"
                pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^\w\s])[^\s]{8,64}"
                title="8–64 caracteres, con mayúscula, minúscula, número y símbolo, sin espacios."
              />
              <label class="form-label" for="password">Contraseña</label>

              <button type="button"
                      id="togglePassword"
                      class="btn btn-link btn-sm position-absolute end-0 top-50 translate-middle-y me-2 password-toggle"
                      aria-label="Mostrar u ocultar contraseña"
                      aria-pressed="false"
                      aria-controls="password"
                      data-target="password"
                      data-label-on="Ocultar contraseña"
                      data-label-off="Mostrar contraseña">
                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                <i class="fa-solid fa-eye-slash d-none" aria-hidden="true"></i>
              </button>

              <div class="invalid-feedback">La contraseña no cumple los requisitos.</div>
            </div>
            <div class="form-text">
              Mínimo 8 caracteres, con 1 mayúscula, 1 minúscula, 1 número y 1 símbolo. Sin espacios.
            </div>
          </div>

          <!-- confirmación de contraseña -->
          <div class="mb-3 position-relative">
            <div class="form-outline mb-0">
              <input type="password" name="password2" id="password2" class="form-control pe-5" required />
              <label class="form-label" for="password2">Repetí la contraseña</label>

              <button type="button"
                      id="togglePassword2"
                      class="btn btn-link btn-sm position-absolute end-0 top-50 translate-middle-y me-2 password-toggle"
                      aria-label="Mostrar u ocultar confirmación"
                      aria-pressed="false"
                      aria-controls="password2"
                      data-target="password2"
                      data-label-on="Ocultar confirmación"
                      data-label-off="Mostrar confirmación">
                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                <i class="fa-solid fa-eye-slash d-none" aria-hidden="true"></i>
              </button>

              <div class="invalid-feedback">Las contraseñas no coinciden.</div>
            </div>
          </div>

          <!-- Rol -->
          <div class="mb-4">
            <label class="form-label" for="rol">Rol de cuenta</label>
            <select class="form-select" name="rol" id="rol" required>
              <option value="">Seleccionar…</option>
              <option value="usuario">Usuario</option>
              <option value="admin">Administrador</option>
            </select>
            <div class="invalid-feedback">Seleccioná un rol.</div>
          </div>

          <!-- Submit -->
          <button name="btnregistrar" type="submit" class="btn btn-primary w-100">Crear cuenta</button>

          <!-- Volver al login -->
          <p class="text-center mt-3 mb-0">
            ¿Ya tenés cuenta? <a href="../login/login.php">Iniciar sesión</a>
          </p>
        </form>
      </div>
    </div>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/mdb-ui-kit@latest/js/mdb.min.js"></script>
 
  <script src="../../assets/script-registro.js" defer></script>
</body>
</html>
