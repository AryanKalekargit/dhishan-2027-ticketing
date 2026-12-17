(function () {
  function applyCapacity(data) {
    if (!data) return;
    document.querySelectorAll('[data-cap="total"]').forEach(function (el) { el.textContent = data.total_capacity; });
    document.querySelectorAll('[data-cap="confirmed"]').forEach(function (el) { el.textContent = data.confirmed_attendees; });
    document.querySelectorAll('[data-cap="remaining"]').forEach(function (el) { el.textContent = data.remaining_capacity; });
    document.querySelectorAll('[data-cap="occupancy"]').forEach(function (el) { el.textContent = data.occupancy_percentage + '%'; });
    document.querySelectorAll('[data-cap-bar]').forEach(function (el) {
      el.style.width = Math.min(100, Number(data.occupancy_percentage || 0)) + '%';
    });
    var statusEl = document.getElementById('cap-status');
    var dotEl = document.getElementById('cap-dot');
    if (statusEl && data.registration_status) {
      var st = String(data.registration_status).toUpperCase();
      statusEl.textContent = st;
      if (st === 'OPEN' && Number(data.remaining_capacity) > 0) {
        statusEl.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider border bg-emerald-500/10 text-emerald-300 border-emerald-500/30';
        if (dotEl) dotEl.className = 'w-2 h-2 rounded-full bg-emerald-400 animate-pulse';
      } else {
        statusEl.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider border bg-amber-500/10 text-amber-300 border-amber-500/30';
        if (dotEl) dotEl.className = 'w-2 h-2 rounded-full bg-amber-400';
      }
    }
  }

  async function fetchCapacity() {
    if (!document.querySelector('[data-cap="total"]')) return;
    try {
      var res = await fetch((window.DHISHAN_CONFIG?.basePath || '') + '/api/capacity', { cache: 'no-store' });
      if (res.ok) {
        var json = await res.json();
        applyCapacity(json);
      }
    } catch (_) {}
  }

  window.refreshDhishanCapacity = fetchCapacity;

  window.addEventListener('DOMContentLoaded', function () {
    if (!document.querySelector('[data-cap="total"]')) return;

    var cfg = window.DHISHAN_CONFIG || {};
    var usingRealtime = false;

    if (window.supabase && cfg.supabaseUrl && cfg.supabaseAnonKey && cfg.eventId) {
      try {
        var client = window.supabase.createClient(cfg.supabaseUrl, cfg.supabaseAnonKey);
        client
          .channel('dhishan-events-capacity')
          .on('postgres_changes', {
            event: 'UPDATE',
            schema: 'public',
            table: 'events',
            filter: 'id=eq.' + cfg.eventId
          }, function (payload) {
            var ev = payload.new;
            if (!ev) return;
            var total = Number(ev.total_capacity || 0);
            var confirmed = Number(ev.confirmed_attendees || 0);
            var remaining = Math.max(0, total - confirmed);
            var occ = total > 0 ? Math.round((confirmed / total) * 1000) / 10 : 0;
            applyCapacity({
              total_capacity: total,
              confirmed_attendees: confirmed,
              remaining_capacity: remaining,
              occupancy_percentage: occ,
              registration_status: ev.registration_status
            });
          })
          .subscribe();
        usingRealtime = true;
      } catch (_) {}
    }

    // Periodic live sync with jitter (slow when Supabase Realtime WebSocket is active)
    var jitter = Math.floor(Math.random() * 4000);
    setInterval(fetchCapacity, (usingRealtime ? 45000 : 8000) + jitter);
  });
})();
