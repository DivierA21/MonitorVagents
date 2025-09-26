<?php
// Si ya usas auto_prepend_file, esto es redundante pero seguro:
if (file_exists(__DIR__ . '/auth_issabel.php')) { require_once __DIR__ . '/auth_issabel.php'; }

$config = require __DIR__ . '/config.php';
$interval = (int)($config['ui']['autorefresh'] ?? 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>AI Agent Monitor</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <style>
    body { font-family: system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif; margin:20px; background:white; color:#111; }
    h1 { font-size:20px; margin-bottom:10px; }
    .toolbar { display:flex; gap:12px; align-items:center; margin-bottom:10px; }
    .pill { border:1px solid #ddd; padding:6px 10px; border-radius: 999px; font-size:13px; background:#fafafa; }
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #eee; padding: 8px; font-size: 14px; vertical-align: top; }
    th { text-align: left; background:#fafafa; }
    .empty { padding: 16px; background: #fafafa; border: 1px solid #eee; border-radius:8px; }
    .btn { padding:6px 10px; border:1px solid #222; border-radius:6px; background:#fff; cursor:pointer; font-size:13px; }
    .btn:hover { background:#f5f5f5; }
    input[type=text] { padding:6px 8px; border:1px solid #ccc; border-radius:6px; font-size:13px; width:120px; }
    .note { font-size:12px; color:#666; margin-top:6px;}
    .error { padding:10px; background:#ffecec; border:1px solid #ffb2b2; color:#900; margin-bottom:10px; border-radius:8px;}
    .ok { padding:10px; background:#ecfff0; border:1px solid #b2ffca; color:#0a5; margin-bottom:10px; border-radius:8px;}
    .actions { display:flex; gap:8px; flex-wrap:wrap; }
    .action-box { border: 1px solid #eee; padding: 6px; border-radius: 8px; }
    .action-title { font-size: 12px; color: #444; margin-bottom: 4px; }
    .time { font-size:12px; color:#666; }
  </style>
</head>
<body>
  <h1>AI Agent Monitor</h1>

  <div class="toolbar">
    <span class="pill">Auto-actualización:
      <label style="margin-left:6px;">
        <input type="checkbox" id="autoToggle"> activada
      </label>
    </span>
    <button class="btn" id="refreshBtn">Actualizar ahora</button>
    <span class="time" id="lastUpdate">—</span>
  </div>

  <div id="messages"></div>

  <div id="content"></div>

  <script>
    const API = {
      list: 'api/channels.php',
      transfer: 'api/transfer.php',
      spy: 'api/spy.php'
    };

    const typedCache = { transfer: new Map(), spy: new Map() }; // canal -> valor
    let timer = null;
    const intervalSec = <?php echo (int)$interval; ?>;

    const autoToggle = document.getElementById('autoToggle');
    const refreshBtn = document.getElementById('refreshBtn');
    const lastUpdate = document.getElementById('lastUpdate');
    const content = document.getElementById('content');
    const messages = document.getElementById('messages');

    autoToggle.checked = intervalSec > 0;

    function setMsg(html, cls='ok', ttl=2500) {
      const div = document.createElement('div');
      div.className = cls;
      div.innerHTML = html;
      messages.appendChild(div);
      setTimeout(()=>div.remove(), ttl);
    }

    async function fetchChannels() {
      try {
        const res = await fetch(API.list, {cache:'no-store'});
        const data = await res.json();
        if (!data.ok) throw new Error(data.error || 'Error desconocido');
        renderTable(data.rows || []);
        lastUpdate.textContent = 'Última actualización: ' + new Date().toLocaleTimeString();
      } catch (e) {
        setMsg('Error cargando llamadas: ' + e.message, 'error', 5000);
      }
    }

    function renderTable(rows) {
      // conservar lo que el usuario está escribiendo
      // (ya lo guardamos en typedCache oninput)
      if (!rows.length) {
        content.innerHTML = `<div class="empty">No hay llamadas activas que coincidan con tus filtros.</div>`;
        return;
      }
      let html = `
      <table>
        <thead>
          <tr>
            <th>Canal</th>
            <th>Estado</th>
            <th>CallerID</th>
            <th>Conectado con</th>
            <th>App</th>
            <th>Bridged</th>
            <th>UniqueID</th>
            <th>Acción</th>
          </tr>
        </thead>
        <tbody>
      `;
      for (const r of rows) {
        const ch = r.channel || '';
        const tVal = typedCache.transfer.get(ch) ?? '';
        const sVal = typedCache.spy.get(ch) ?? '';
        html += `
          <tr>
            <td>${escapeHtml(ch)}</td>
            <td>${escapeHtml(r.state || '')}</td>
            <td>${escapeHtml(r.cid || r.clid || '')}</td>
            <td>${escapeHtml(r.peer || '')}</td>
            <td>${escapeHtml(r.app || '')}</td>
            <td>${escapeHtml(r.bridged || '-')}</td>
            <td>${escapeHtml(r.uid || '')}</td>
            <td>
              <div class="actions">
                <div class="action-box">
                  <div class="action-title">Transferir (blind)</div>
                  <form class="f-transfer" data-channel="${escapeAttr(ch)}">
                    <input type="text" name="transfer_exten" placeholder="Destino (ej: 151)" value="${escapeAttr(tVal)}" />
                    <button class="btn" type="submit">Transferir</button>
                  </form>
                </div>
                <div class="action-box">
                  <div class="action-title">Escuchar (ChanSpy)</div>
                  <form class="f-spy" data-channel="${escapeAttr(ch)}">
                    <input type="text" name="spy_call_channel" placeholder="Solo extensión (ej: 1000)" value="${escapeAttr(sVal)}" />
                    <button class="btn" type="submit">Llamar para Escuchar</button>
                  </form>
                  <div class="note">Si escribes solo la extensión se marcará como <code><?php echo htmlspecialchars($config['spy']['dial_tech'] ?? 'SIP'); ?>/EXT</code>.</div>
                </div>
              </div>
            </td>
          </tr>
        `;
      }
      html += `</tbody></table>`;
      content.innerHTML = html;

      // Wire events
      content.querySelectorAll('.f-transfer input[name="transfer_exten"]').forEach(inp=>{
        inp.addEventListener('input', (e)=>{
          const ch = e.target.closest('form').dataset.channel;
          typedCache.transfer.set(ch, e.target.value);
        });
      });
      content.querySelectorAll('.f-spy input[name="spy_call_channel"]').forEach(inp=>{
        inp.addEventListener('input', (e)=>{
          const ch = e.target.closest('form').dataset.channel;
          typedCache.spy.set(ch, e.target.value);
        });
      });

      content.querySelectorAll('.f-transfer').forEach(f=>{
        f.addEventListener('submit', async (e)=>{
          e.preventDefault();
          const ch = f.dataset.channel;
          const val = f.querySelector('input[name="transfer_exten"]').value.trim();
          if (!val) return;
          const fd = new FormData();
          fd.append('channel', ch);
          fd.append('transfer_exten', val);
          try {
            const res = await fetch(API.transfer, { method:'POST', body: fd });
            if (!res.ok) throw new Error(await res.text());
            setMsg('Canal transferido.');
          } catch (err) {
            setMsg('Error al transferir: ' + err.message, 'error', 5000);
          }
        });
      });

      content.querySelectorAll('.f-spy').forEach(f=>{
        f.addEventListener('submit', async (e)=>{
          e.preventDefault();
          const ch = f.dataset.channel;
          const val = f.querySelector('input[name="spy_call_channel"]').value.trim();
          if (!val) return;
          const fd = new FormData();
          fd.append('channel', ch);
          fd.append('spy_call_channel', val);
          try {
            const res = await fetch(API.spy, { method:'POST', body: fd });
            if (!res.ok) throw new Error(await res.text());
            setMsg('Llamada de escucha lanzada.');
          } catch (err) {
            setMsg('Error al escuchar: ' + err.message, 'error', 5000);
          }
        });
      });
    }

    function escapeHtml(s){ return (s||'').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m])); }
    function escapeAttr(s){ return escapeHtml(s).replace(/"/g,'&quot;'); }

    function startAuto() {
      if (timer) clearInterval(timer);
      timer = setInterval(fetchChannels, Math.max(2, <?php echo (int)$interval; ?>) * 1000);
    }
    function stopAuto() {
      if (timer) { clearInterval(timer); timer = null; }
    }

    autoToggle.addEventListener('change', ()=>{
      if (autoToggle.checked) startAuto(); else stopAuto();
    });
    refreshBtn.addEventListener('click', ()=>fetchChannels());

    // Inicial
    fetchChannels();
    if (intervalSec > 0) startAuto();
  </script>
</body>
</html>

