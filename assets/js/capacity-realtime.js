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
      statusEl.textContent = (st === 'OPEN' && Number(data.remaining_capacity) <= 0) ? 'FULL' : st;
      if (st === 'OPEN' && Number(data.remaining_capacity) > 0) {
        statusEl.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider border bg-emerald-500/10 text-emerald-300 border-emerald-500/30';
        if (dotEl) dotEl.className = 'w-2 h-2 rounded-full bg-emerald-400 animate-pulse';
      } else {
        statusEl.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider border bg-amber-500/10 text-amber-300 border-amber-500/30';
        if (dotEl) dotEl.className = 'w-2 h-2 rounded-full bg-amber-400';
      }
    }
    window.dispatchEvent(new CustomEvent('dhishan:capacity-updated', { detail: data }));
  }

  var inFlight = false;
  async function fetchCapacity() {
    if (inFlight || !document.querySelector('[data-cap="total"]')) return;
    inFlight = true;
    try {
      var url = (window.DHISHAN_CONFIG?.basePath || '') + '/api/capacity?_t=' + Date.now();
      var res = await fetch(url, { cache: 'no-store' });
      if (res.ok) {
        var json = await res.json();
        applyCapacity(json);
      }
    } catch (_) {
    } finally {
      inFlight = false;
    }
  }

  window.refreshDhishanCapacity = fetchCapacity;
  window.applyDhishanCapacity = applyCapacity;

  window.addEventListener('DOMContentLoaded', function () {
    if (!document.querySelector('[data-cap="total"]')) return;

    var cfg = window.DHISHAN_CONFIG || {};
    var realtimeSubscribed = false;

    if (window.supabase && cfg.supabaseUrl && cfg.supabaseAnonKey && cfg.eventId) {
      try {
        var client = window.supabase.createClient(cfg.supabaseUrl, cfg.supabaseAnonKey);
        client
          .channel('dhishan-events-capacity')
          .on('postgres_changes', {
            event: '*',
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
          .subscribe(function (status) {
            realtimeSubscribed = (status === 'SUBSCRIBED');
          });
      } catch (_) {}
    }

    // Immediate refresh on initial load + tab return so numbers are never stale
    fetchCapacity();
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) fetchCapacity();
    });
    window.addEventListener('focus', fetchCapacity);

    // Fast 2.5s sync when Realtime WS isn't subscribed; 10s heartbeat when WS is active
    var lastPoll = Date.now();
    setInterval(function () {
      if (document.hidden) return;
      var interval = realtimeSubscribed ? 10000 : 2500;
      if (Date.now() - lastPoll >= interval) {
        lastPoll = Date.now();
        fetchCapacity();
      }
    }, 1000);
  });
})();
