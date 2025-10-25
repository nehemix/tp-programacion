// Toggle mostrar/ocultar contraseña
document.addEventListener('DOMContentLoaded', () => {
  const pwd = document.getElementById('password');
  const btn = document.getElementById('togglePassword');
  const eyeOpen = document.getElementById('icon-eye-open');
  const eyeClosed = document.getElementById('icon-eye-closed');

  if (!pwd || !btn || !eyeOpen || !eyeClosed) return;

  btn.addEventListener('click', (e) => {
    e.preventDefault();
    const isHidden = pwd.type === 'password';

    // Cambiar tipo del input
    pwd.type = isHidden ? 'text' : 'password';

    // Alternar iconos (cuando mostramos la contraseña, se ve el ojo tachado)
    eyeOpen.classList.toggle('d-none', isHidden);     
    eyeClosed.classList.toggle('d-none', !isHidden);  

   
    btn.setAttribute('aria-pressed', String(isHidden));
    btn.setAttribute('aria-label', isHidden ? 'Ocultar contraseña' : 'Mostrar contraseña');
  });

  // permitir Enter/Espacio en el botón
  btn.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      btn.click();
    }
  });
});
