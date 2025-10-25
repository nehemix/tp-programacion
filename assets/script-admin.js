// Utilidades
const $  = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

document.addEventListener('DOMContentLoaded', () => {
  // ===================== Búsqueda y orden 
  const searchInput  = $('#search');
  const usersTable   = $('#usersTable');
  const logsTable    = $('#logsTable');

  function applyGlobalSearch(){
    const q = (searchInput?.value || '').toLowerCase().trim();
    if (usersTable) {
      $$('tbody tr', usersTable).forEach(tr => {
        tr.style.display = !q || tr.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    }
    if (logsTable) {
      $$('tbody tr', logsTable).forEach(tr => {
        tr.style.display = !q || tr.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    }
  }
  searchInput?.addEventListener('input', applyGlobalSearch);

  function attachSort(tableEl){
    if (!tableEl) return;
    const tbody = $('tbody', tableEl);
    $$('th[data-sort]', tableEl).forEach((th, idx) => {
      th.addEventListener('click', () => {
        const type = th.dataset.sort;
        const rows = $$('tbody tr', tableEl);
        const dir = th.dataset.dir === 'asc' ? 'desc' : 'asc';
        $$('th[data-sort]', tableEl).forEach(x => x.removeAttribute('data-dir'));
        th.dataset.dir = dir;

        rows.sort((a,b) => {
          let va = a.children[idx]?.textContent.trim() ?? '';
          let vb = b.children[idx]?.textContent.trim() ?? '';
          if (type === 'number'){ va = Number(va); vb = Number(vb); }
          return dir === 'asc' ? (va > vb ? 1 : va < vb ? -1 : 0) : (va < vb ? 1 : va > vb ? -1 : 0);
        }).forEach(tr => tbody.appendChild(tr));
      });
    });
  }
  attachSort(usersTable);
  attachSort(logsTable);

  // API 
  const roleFilter     = $('#roleFilter');
  const emailSearch    = $('#emailSearch');
  const btnSearchEmail = $('#btnSearchEmail');
  const tbodyUsers     = usersTable ? $('tbody', usersTable) : null;
  let lastQuery = '';

  function getApiUrl() {
    const p = window.location.pathname;      
    const i = p.indexOf('/view/');
    const base = i !== -1 ? p.slice(0, i) : '';
    return `${base}/controller/admin_user.php`;
  }
  const API_URL = getApiUrl();

  async function api(action, payload = {}, method = 'POST'){
    const opts = {
      method,
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      cache: 'no-store'
    };
    const params = new URLSearchParams({ action, ...payload }).toString();
    const url = method === 'GET' ? `${API_URL}?${params}` : API_URL;
    if (method !== 'GET') opts.body = params;

    let res, data;
    try { res = await fetch(url, opts); }
    catch { alert('No se pudo conectar con el servidor.'); return { ok:false, error:'network' }; }

    if (res.status === 404) { alert(`404 Not Found → ${url}`); return { ok:false, error:'http_404' }; }

    try { data = await res.json(); }
    catch {
      const txt = await res.text().catch(()=> '');
      console.error('Respuesta no-JSON desde API:', txt);
      alert(`Respuesta inválida del servidor (HTTP ${res.status}). Revisá la consola (F12).`);
      return { ok:false, error:'bad_response' };
    }

    if (!res.ok || data.ok === false) {
      alert(data.error || `Error HTTP ${res.status}`);
      return { ok:false, error: data.error || `http_${res.status}` };
    }
    return data;
  }

  async function loadUsers(q = ''){
    lastQuery = q;
    const res = await api('list', { q }, 'GET');
    if (res && res.ok) {
      renderUsers(res.data || []);
      applyRoleFilter();
      applyGlobalSearch();
    } else {
      alert(res?.error || 'No se pudo cargar la lista de usuarios');
    }
  }

  function renderUsers(data){
    if (!tbodyUsers) return;
    if (!Array.isArray(data) || data.length === 0) {
      tbodyUsers.innerHTML = `<tr><td colspan="7" style="text-align:center">Sin resultados</td></tr>`;
      return;
    }
    tbodyUsers.innerHTML = data.map(u => {
      const id      = u.id ?? '';
      const usuario = u.usuario ?? '';
      const email   = u.email ?? '';
      const rol     = (u.rol ?? 'usuario').toString();
      const estado  = (u.estado ?? 'activo').toString();
      const dob     = u.fecha_nacimiento ?? '';

      const rolLower    = rol.toLowerCase();
      const estadoLower = estado.toLowerCase();

      // Boton bloquear
      const mainBtnText = estadoLower === 'bloqueado' ? 'Desbloquear' : (estadoLower === 'activo' ? 'Bloquear' : 'Activar');

      return `
        <tr data-id="${id}" data-estado="${estadoLower}">
          <td>${id}</td>
          <td>${escapeHtml(usuario)}</td>
          <td>${escapeHtml(email)}</td>
          <td><span class="tag ${rolLower === 'admin' ? 'tag-admin' : 'tag-usuario'}">${escapeHtml(rol)}</span></td>
          <td><span class="badge ${estadoLower === 'activo' ? 'success' : (estadoLower === 'bloqueado' ? 'danger' : 'muted')}">${escapeHtml(estado)}</span></td>
          <td>
            <span class="dob-text">${dob ?? ''}</span>
            <button class="btn small" data-action="edit-dob" title="Editar fecha">✎</button>
          </td>
          <td class="actions">
            <button class="btn small" data-action="toggle-block">${mainBtnText}</button>
            <button class="btn small danger" data-action="delete">Eliminar</button>
          </td>
        </tr>
      `;
    }).join('');
  }

  function applyRoleFilter(){
    const rf = (roleFilter?.value || '').toLowerCase().trim();
    if (!usersTable) return;
    $$('tbody tr', usersTable).forEach(tr => {
      const rolCellText = (tr.children[3]?.textContent || '').toLowerCase();
      tr.style.display = !rf || rolCellText.includes(rf) ? '' : 'none';
    });
  }
  roleFilter?.addEventListener('change', applyRoleFilter);

  btnSearchEmail?.addEventListener('click', () => loadUsers(emailSearch.value.trim()));
  emailSearch?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') { e.preventDefault(); loadUsers(emailSearch.value.trim()); }
  });

  // Acciones
  tbodyUsers?.addEventListener('click', async (e) => {
    const btn = e.target.closest('button'); if (!btn) return;
    const tr = e.target.closest('tr'); const id = tr?.dataset.id;
    const action = btn.dataset.action;
    if (!id) return;

    if (action === 'toggle-block') {
      const estado = (tr.dataset.estado || '').toLowerCase();
      const isBlocked = ['bloqueado','inactivo','locked'].includes(estado);
      // Mapear a acción API
      const apiAction = estado === 'activo' ? 'block' : (isBlocked ? 'unlock' : 'activate');

      btn.disabled = true;
      const prevText = btn.textContent;
      btn.textContent = apiAction === 'block' ? 'Bloqueando…' : (apiAction === 'unlock' ? 'Desbloqueando…' : 'Activando…');
      try {
        const res = await api(apiAction, { id });
        if (res.ok) {
          const newEstado = (res.estado || (apiAction === 'block' ? 'bloqueado' : 'activo')).toLowerCase();
          tr.dataset.estado = newEstado;

          const estadoBadge = tr.querySelector('td:nth-child(5) .badge');
          if (estadoBadge) {
            estadoBadge.textContent = newEstado;
            estadoBadge.classList.remove('success','danger','muted');
            estadoBadge.classList.add(newEstado === 'activo' ? 'success' : (newEstado === 'bloqueado' ? 'danger' : 'muted'));
          }

          btn.textContent = newEstado === 'bloqueado' ? 'Desbloquear' : (newEstado === 'activo' ? 'Bloquear' : 'Activar');
        } else {
          alert(res.error || 'Error');
          btn.textContent = prevText;
        }
      } catch (err) {
        alert('Error de red o servidor.');
        btn.textContent = prevText;
      } finally {
        btn.disabled = false;
      }
      return;
    }

    if (action === 'delete') {
      if (!confirm('¿Eliminar este usuario? Esta acción no se puede deshacer.')) return;
      const res = await api('delete', { id });
      if (res.ok) tr.remove(); else alert(res.error || 'Error');
      return;
    }

    if (action === 'edit-dob') {
      const cur = $('.dob-text', tr)?.textContent?.trim() || '';
      const val = prompt('Fecha de nacimiento (YYYY-MM-DD)', cur);
      if (val === null) return;
      const res = await api('update_dob', { id, fecha_nacimiento: val });
      if (res.ok) $('.dob-text', tr).textContent = res.fecha_nacimiento || '';
      else alert(res.error === 'bad_date' ? 'Formato inválido. Usá YYYY-MM-DD.' : 'Error al actualizar.');
    }
  });

  function escapeHtml(s){
    return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&gt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
  }

  // Carga inicial
  if (usersTable) {
    const hasSSRRows = $$('#usersTable tbody tr').length > 0;
    if (!hasSSRRows) loadUsers('');
  }
});
