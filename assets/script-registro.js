(() => {
  // padding para que el botón no tape el texto
  const ensurePadding = (id) => document.getElementById(id)?.classList.add('pe-5');

  // Si hay botones declarados, asegura el padding al cargar el DOM
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.password-toggle').forEach(btn => {
      const id = btn.getAttribute('data-target');
      if (id) ensurePadding(id);
    });
  });

  // Un solo listener para todos los ojitos
  document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('.password-toggle');
    if (!btn) return;

    const targetId = btn.getAttribute('data-target');
    const input = document.getElementById(targetId);
    if (!input) return;

    const [eyeOpen, eyeClosed] = btn.querySelectorAll('i');
    const show = input.type === 'password';

    input.type = show ? 'text' : 'password';
    eyeOpen?.classList.toggle('d-none', !show);
    eyeClosed?.classList.toggle('d-none', show);

    btn.setAttribute('aria-pressed', String(show));
    const labelOn  = btn.getAttribute('data-label-on')  || 'Ocultar';
    const labelOff = btn.getAttribute('data-label-off') || 'Mostrar';
    btn.setAttribute('aria-label', show ? labelOn : labelOff);
  });
})();

//formulario de registro
(() => {
  const form = document.getElementById('registerForm');
  if (!form) return;

  const email     = document.getElementById('email');
  const password  = document.getElementById('password');
  const password2 = document.getElementById('password2');
  const usuario   = document.getElementById('usuario');
  const rol       = document.getElementById('rol');

  const passOK = (p) => /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^\w\s])[^\s]{8,64}$/.test(p);

  const markInvalid = (el, msg) => {
    el?.classList.add('is-invalid');
    el?.setCustomValidity?.(msg || 'Inválido');
  };
  const clearInvalid = (el) => {
    el?.classList.remove('is-invalid');
    el?.setCustomValidity?.('');
  };

  [email, password, password2, usuario, rol].forEach(el => {
    if (!el) return;
    const evt = el.tagName === 'SELECT' ? 'change' : 'input';
    el.addEventListener(evt, () => clearInvalid(el));
  });

  form.addEventListener('submit', (e) => {
    let ok = true;

    if (!usuario?.value.trim()) {
      markInvalid(usuario, 'Ingresá un usuario.');
      ok = false;
    }
    if (!email?.value || email.validity.typeMismatch) {
      markInvalid(email, 'Ingresá un email válido.');
      ok = false;
    }
    if (!passOK(password?.value || '')) {
      markInvalid(password, '8–64 caracteres, mayúscula, minúscula, número y símbolo, sin espacios.');
      ok = false;
    }
    if ((password2?.value || '') !== (password?.value || '')) {
      markInvalid(password2, 'Las contraseñas no coinciden.');
      ok = false;
    }
    if (!rol?.value) {
      markInvalid(rol, 'Seleccioná un rol.');
      ok = false;
    }

    if (!ok) {
      e.preventDefault();
      e.stopPropagation();
      form.classList.add('was-validated');
      email?.reportValidity?.();
    }
  });
})();
