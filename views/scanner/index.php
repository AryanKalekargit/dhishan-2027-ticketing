<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="flex-1 px-4 sm:px-5 pt-24 pb-24 bg-surface-dark-base">
  <div class="max-w-xl mx-auto space-y-5">

    <div class="p-4 bg-surface-dark-alt border border-border-dark rounded flex items-center justify-between">
      <div>
        <span class="text-[10px] font-bold text-accent-gold uppercase tracking-wider">Gate Entry Verification</span>
        <h1 class="font-headline font-bold text-xl text-text-on-dark-heading">DHISHAN '27 QR Scanner</h1>
      </div>
      <span class="px-2.5 py-1 rounded bg-surface-dark-base border border-border-dark text-[10px] font-mono text-accent-silver uppercase"><?= e($user['role']) ?></span>
    </div>

    <!-- Camera Scanner Panel -->
    <div class="p-4 bg-surface-dark-alt border border-accent-gold/40 rounded space-y-3">
      <div class="relative w-full aspect-square max-h-[340px] bg-black rounded overflow-hidden border border-border-dark flex items-center justify-center">
        <video id="qr-video" playsinline class="w-full h-full object-cover hidden"></video>
        <canvas id="qr-canvas" class="hidden"></canvas>
        <div id="camera-placeholder" class="text-center p-6">
          <span class="material-symbols-outlined text-5xl text-accent-gold mb-2">qr_code_scanner</span>
          <p class="text-xs text-text-on-dark-body">Tap "Start Camera" to scan delegate QR passes at the gate.</p>
        </div>
        <div id="scan-reticle" class="hidden absolute inset-10 border-2 border-accent-gold/70 rounded-lg pointer-events-none"></div>
      </div>

      <div class="flex gap-2">
        <button type="button" id="start-cam-btn" class="flex-1 py-3 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase rounded min-h-[44px]">Start Camera</button>
        <button type="button" id="stop-cam-btn" class="hidden flex-1 py-3 bg-surface-card border border-border-dark text-text-on-dark-heading font-headline font-semibold text-xs uppercase rounded min-h-[44px]">Stop Camera</button>
      </div>
    </div>

    <!-- Verification Result Card -->
    <div id="scan-result" class="hidden p-5 rounded border space-y-2">
      <div class="flex items-center gap-2 font-headline font-bold text-lg" id="sr-badge"></div>
      <p class="text-xs text-text-on-dark-body" id="sr-msg"></p>
      <div id="sr-details" class="hidden pt-2 border-t border-white/10 grid grid-cols-2 gap-2 text-xs">
        <div><span class="text-[10px] text-text-muted block">Attendee</span><strong class="text-white" id="sr-name"></strong></div>
        <div><span class="text-[10px] text-text-muted block">Roll No.</span><strong class="font-mono text-accent-gold" id="sr-roll"></strong></div>
        <div><span class="text-[10px] text-text-muted block">Department</span><span id="sr-dept"></span></div>
        <div><span class="text-[10px] text-text-muted block">Pass Ref</span><span class="font-mono" id="sr-ref"></span></div>
      </div>
    </div>

    <!-- Manual Fallback Lookup -->
    <div class="p-4 bg-surface-dark-alt border border-border-dark rounded space-y-2.5">
      <h2 class="font-headline font-bold text-xs uppercase tracking-wider text-accent-gold">Fallback: Verify by Ticket Reference</h2>
      <form id="manual-checkin-form" class="flex gap-2">
        <input type="text" id="manual-ref" value="DH27-" placeholder="DH27-123456" inputmode="numeric" maxlength="14" required class="flex-1 px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm font-mono uppercase text-text-on-dark-heading min-h-[44px]">
        <button type="submit" class="px-5 py-2.5 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase rounded min-h-[44px]">Check In</button>
      </form>
    </div>

  </div>
</main>

<script src="<?= e(url_for('/assets/js/jsQR.js')) ?>"></script>
<script>
window.addEventListener('DOMContentLoaded', function () {
  var base = window.DHISHAN_CONFIG.basePath || '';
  var video = document.getElementById('qr-video');
  var canvas = document.getElementById('qr-canvas');
  var ctx = canvas.getContext('2d');
  var placeholder = document.getElementById('camera-placeholder');
  var reticle = document.getElementById('scan-reticle');
  var startBtn = document.getElementById('start-cam-btn');
  var stopBtn = document.getElementById('stop-cam-btn');
  var stream = null;
  var rafId = null;
  var lastScannedToken = '';
  var lastScanTime = 0;

  function renderResult(data) {
    var box = document.getElementById('scan-result');
    var badge = document.getElementById('sr-badge');
    var msg = document.getElementById('sr-msg');
    var det = document.getElementById('sr-details');

    var styles = {
      VALID: 'bg-emerald-500/15 border-emerald-500 text-emerald-300',
      ALREADY_SCANNED: 'bg-amber-500/15 border-amber-500 text-amber-300',
      REVOKED: 'bg-red-500/15 border-red-500 text-red-300',
      INVALID: 'bg-red-500/15 border-red-500 text-red-300'
    };
    var icons = { VALID: 'check_circle', ALREADY_SCANNED: 'warning', REVOKED: 'block', INVALID: 'error' };
    var code = data.result_code || 'INVALID';

    box.className = 'p-5 rounded border space-y-2 ' + (styles[code] || styles.INVALID);
    badge.innerHTML = '<span class="material-symbols-outlined">' + (icons[code] || 'error') + '</span><span>' + code.replace('_', ' ') + '</span>';
    msg.textContent = data.message + (data.checked_in_at && code === 'ALREADY_SCANNED' ? ' (Scanned at ' + data.checked_in_at + ')' : '');

    if (data.attendee_name) {
      document.getElementById('sr-name').textContent = data.attendee_name;
      document.getElementById('sr-roll').textContent = data.roll_number || '';
      document.getElementById('sr-dept').textContent = (data.department || '') + (data.academic_year ? ' • ' + data.academic_year : '');
      document.getElementById('sr-ref').textContent = data.ticket_reference || '';
      det.classList.remove('hidden');
    } else {
      det.classList.add('hidden');
    }
    box.classList.remove('hidden');
  }

  async function submitCheckin(payload) {
    try {
      var res = await fetch(base + '/api/scanner/checkin', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken
        },
        body: JSON.stringify(Object.assign({ event_id: window.DHISHAN_CONFIG.eventId }, payload))
      });
      var json = await res.json();
      renderResult(json);
    } catch (e) {
      renderResult({ result_code: 'INVALID', message: 'Network error during verification.' });
    }
  }

  function scanLoop() {
    if (!stream) return;
    if (video.readyState === video.HAVE_ENOUGH_DATA) {
      canvas.width = video.videoWidth;
      canvas.height = video.videoHeight;
      ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
      var imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
      var code = window.jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'dontInvert' });
      if (code && code.data) {
        var now = Date.now();
        if (code.data !== lastScannedToken || (now - lastScanTime) > 3500) {
          lastScannedToken = code.data;
          lastScanTime = now;
          submitCheckin({ qr_token: code.data });
        }
      }
    }
    rafId = requestAnimationFrame(scanLoop);
  }

  startBtn.addEventListener('click', async function () {
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
      video.srcObject = stream;
      await video.play();
      video.classList.remove('hidden');
      placeholder.classList.add('hidden');
      reticle.classList.remove('hidden');
      startBtn.classList.add('hidden');
      stopBtn.classList.remove('hidden');
      scanLoop();
    } catch (e) {
      alert('Camera access denied or unavailable. Use manual Ticket Reference lookup below.');
    }
  });

  stopBtn.addEventListener('click', function () {
    if (rafId) cancelAnimationFrame(rafId);
    if (stream) {
      stream.getTracks().forEach(function (t) { t.stop(); });
      stream = null;
    }
    video.classList.add('hidden');
    reticle.classList.add('hidden');
    placeholder.classList.remove('hidden');
    stopBtn.classList.add('hidden');
    startBtn.classList.remove('hidden');
  });

  var manualRef = document.getElementById('manual-ref');
  manualRef.addEventListener('focus', function () {
    setTimeout(function () {
      var len = manualRef.value.length;
      manualRef.setSelectionRange(len, len);
    }, 0);
  });
  manualRef.addEventListener('input', function () {
    var v = manualRef.value.toUpperCase().replace(/\s+/g, '').replace(/^(DH27-)+/, 'DH27-');
    if (v.indexOf('DH27-') !== 0) {
      var d = v.replace(/[^A-Z0-9]/g, '');
      if (d.indexOf('DH27') === 0) d = d.slice(4);
      v = 'DH27-' + d;
    }
    manualRef.value = v;
  });

  document.getElementById('manual-checkin-form').addEventListener('submit', function (e) {
    e.preventDefault();
    var ref = manualRef.value.trim().toUpperCase();
    if (ref && ref !== 'DH27-') submitCheckin({ ticket_reference: ref });
  });
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
