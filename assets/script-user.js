// Utilidades
const $ = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

document.addEventListener('DOMContentLoaded', () => {
  const sidebar = $('.sidebar');
  const sidebarToggle = $('#sidebarToggle');
  const searchInput = $('#search');
  const roleFilter = $('#roleFilter');
  const usersTable = $('#usersTable');
  const tbody = $('tbody', usersTable);

  const metricTotal = $('#metricTotal');
  const metricActivos = $('#metricActivos');
  const metricAdmins = $('#metricAdmins');
  const metricUpdated = $('#metricUpdated');

  const btnAdd = $('#btnAdd');
  const modal = $('#userModal');
  const modalClose = $('#modalClose');
  const cancelBtn = $('#cancelBtn');
  const userForm = $('#userForm');

  const inputId = $('#userId');
  const inputName = $('#name');
  const inputEmail = $('#email');
  const inputRole = $('#role');
  const inputStatus = $('#status');

  // ====== Sidebar móvil
  sidebarToggle?.addEventListener('click', () => {
    sidebar.classList.toggle('open');
  });
  modal?.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
  });


  // activar link al hacer scroll simple
  $$('a[href^="#"]').forEach(a => {
    a.addEventListener('click', (e) => {
      sidebar.classList.remove('open');
      $$('.menu a').forEach(x => x.classList.remove('active'));
      a.classList.add('active');
    });
  });

  // Búsqueda en tabla
  searchInput?.addEventListener('input', () => applyFilters());
  roleFilter?.addEventListener('change', () => applyFilters());

  function applyFilters(){
    const q = (searchInput?.value || '').toLowerCase().trim();
    const rf = roleFilter?.value || '';
    $$('tbody tr', usersTable).forEach(tr => {
      const nombre = tr.children[1].textContent.toLowerCase();
      const email  = tr.children[2].textContent.toLowerCase();
      const rol    = tr.children[3].textContent.toLowerCase();
      const okText = !q || nombre.includes(q) || email.includes(q);
      const okRol  = !rf || rol.includes(rf);
      tr.style.display = (okText && okRol) ? '' : 'none';
    });
  }

  // Ordenamiento simple por cabezal
  $$('th[data-sort]', usersTable).forEach((th, idx) => {
    th.addEventListener('click', () => {
      const type = th.dataset.sort;
      const rows = $$('#usersTable tbody tr');
      const dir = th.dataset.dir === 'asc' ? 'desc' : 'asc';
      $$('th[data-sort]', usersTable).forEach(x => x.removeAttribute('data-dir'));
      th.dataset.dir = dir;

      rows.sort((a,b) => {
        let va = a.children[idx].textContent.trim();
        let vb = b.children[idx].textContent.trim();
        if (type === 'number'){ va = Number(va); vb = Number(vb); }
        return dir === 'asc'
          ? (va > vb ? 1 : va < vb ? -1 : 0)
          : (va < vb ? 1 : va > vb ? -1 : 0);
      }).forEach(tr => tbody.appendChild(tr));

      applyFilters();
    });
  });

  // Modal CRUD (demo en memoria/DOM)
  btnAdd?.addEventListener('click', () => openModal());
  modalClose?.addEventListener('click', closeModal);
  cancelBtn?.addEventListener('click', closeModal);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });

  tbody.addEventListener('click', (e) => {
    const btn = e.target.closest('button');
    if (!btn) return;
    const tr = e.target.closest('tr');
    if (btn.dataset.action === 'edit') {
      const [id, nombre, email] = [0,1,2].map(i => tr.children[i].textContent.trim());
      const rol = tr.children[3].textContent.trim();
      const estado = tr.children[4].textContent.trim();
      inputId.value = id;
      inputName.value = nombre;
      inputEmail.value = email;
      inputRole.value = rol.toLowerCase();
      inputStatus.value = estado.toLowerCase();
      openModal('Editar usuario');
    }
    if (btn.dataset.action === 'delete') {
      if (confirm('¿Eliminar este usuario?')) {
        tr.remove();
        updateMetrics();
        applyFilters();
      }
    }
  });

  userForm?.addEventListener('submit', (e) => {
    e.preventDefault();
    const id = inputId.value.trim();
    const nombre = inputName.value.trim();
    const email = inputEmail.value.trim();
    const rol = inputRole.value;
    const estado = inputStatus.value;

    if (!nombre || !email) return;

    if (id) {
      // Editar fila existente
      const tr = $$('#usersTable tbody tr').find(r => r.children[0].textContent.trim() === id);
      if (tr) {
        tr.children[1].textContent = nombre;
        tr.children[2].textContent = email;
        tr.children[3].innerHTML = `<span class="tag ${rol==='admin'?'tag-admin':'tag-usuario'}">${rol}</span>`;
        tr.children[4].innerHTML = `<span class="badge ${estado==='activo'?'success':'muted'}">${estado}</span>`;
      }
    } else {
      // Crear nueva fila (ID incremental simple)
      const maxId = Math.max(0, ...$$('#usersTable tbody tr').map(r => Number(r.children[0].textContent.trim())));
      const newId = maxId + 1;
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${newId}</td>
        <td>${escapeHtml(nombre)}</td>
        <td>${escapeHtml(email)}</td>
        <td><span class="tag ${rol==='admin'?'tag-admin':'tag-usuario'}">${rol}</span></td>
        <td><span class="badge ${estado==='activo'?'success':'muted'}">${estado}</span></td>
        <td class="actions">
          <button class="btn small" data-action="edit">Editar</button>
          <button class="btn small danger" data-action="delete">Eliminar</button>
        </td>`;
      tbody.appendChild(tr);
    }

    closeModal();
    updateMetrics();
    applyFilters();
  });

  function openModal(title = 'Nuevo usuario'){
    $('#modalTitle').textContent = title;
    if (title === 'Nuevo usuario') {
      userForm.reset();
      inputId.value = '';
    }
    modal.classList.remove('hidden');
    setTimeout(() => inputName.focus(), 50);
  }
  function closeModal(){
    modal.classList.add('hidden');
  }

  //Métricas
  function updateMetrics(){
    const rows = $$('#usersTable tbody tr');
    metricTotal.textContent   = rows.length;
    metricActivos.textContent = rows.filter(r => r.children[4].textContent.trim().toLowerCase() === 'activo').length;
    metricAdmins.textContent  = rows.filter(r => r.children[3].textContent.trim().toLowerCase().includes('admin')).length;
    metricUpdated.textContent = new Date().toLocaleString();
  }

  // Seguridad mínima para el demo (escape al crear nodos)
  function escapeHtml(s){
    return s.replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
  }

  // Inicialización
  updateMetrics();
  applyFilters();

   
  $('#logoutBtn')?.addEventListener('click', (e) => {
    e.preventDefault();
    window.location.href = '../../controller/logout.php';
  });

  
});
