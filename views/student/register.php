<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="flex-1 px-4 sm:px-5 pt-24 pb-24 bg-surface-dark-base tech-grid-bg">
  <div class="max-w-3xl mx-auto">

    <!-- Header & Live Capacity -->
    <div class="mb-6 flex flex-col gap-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <span class="text-xs font-bold text-accent-gold uppercase tracking-wider">Individual Delegate Registration</span>
          <h1 class="font-headline font-bold text-2xl sm:text-3xl text-text-on-dark-heading mt-0.5">Register for DHISHAN '27</h1>
        </div>
        <div class="px-3 py-1.5 rounded bg-surface-dark-alt border border-border-dark text-xs flex items-center gap-2">
          <span class="material-symbols-outlined text-accent-gold text-[16px]">account_circle</span>
          <span class="text-text-on-dark-body truncate max-w-[200px]"><?= e($user['email']) ?></span>
        </div>
      </div>

      <!-- Rule Notice -->
      <div class="p-3.5 rounded bg-surface-dark-alt border border-accent-gold/40 text-xs text-text-on-dark-body flex items-start gap-2.5">
        <span class="material-symbols-outlined text-accent-gold text-[18px] shrink-0 mt-0.5">info</span>
        <div>
          <strong class="text-accent-gold">Strict Individual Rule:</strong> 1 Registration = 1 Attendee = 1 Ticket. Each unique college roll number can hold only one active pass. You may submit multiple separate registrations from your account for different roll numbers.
        </div>
      </div>

      <?php if ($event): ?>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 p-3 rounded bg-surface-dark-alt border border-border-dark text-xs">
        <div><span class="text-[10px] text-text-muted uppercase block">Total Capacity</span><strong class="text-text-on-dark-heading font-headline text-base" data-cap="total"><?= (int)$event['total_capacity'] ?></strong></div>
        <div><span class="text-[10px] text-text-muted uppercase block">Confirmed</span><strong class="text-accent-gold font-headline text-base" data-cap="confirmed"><?= (int)$event['confirmed_attendees'] ?></strong></div>
        <div><span class="text-[10px] text-text-muted uppercase block">Remaining</span><strong class="text-emerald-400 font-headline text-base" data-cap="remaining"><?= (int)$event['remaining_capacity'] ?></strong></div>
        <div><span class="text-[10px] text-text-muted uppercase block">Status</span><strong id="cap-status" class="text-accent-gold font-headline text-xs uppercase"><?= e(strtoupper($event['registration_status'])) ?></strong></div>
      </div>
      <?php endif; ?>
    </div>

    <?php if (!$event || $event['registration_status'] !== 'open' || (int)$event['remaining_capacity'] <= 0): ?>
      <div class="p-6 rounded bg-surface-dark-alt border border-amber-500/40 text-center" id="reg-closed-banner">
        <span class="material-symbols-outlined text-4xl text-amber-400 mb-2">event_busy</span>
        <h2 class="font-headline font-bold text-lg text-text-on-dark-heading">
          <?= ($event && (int)$event['remaining_capacity'] <= 0) ? 'Auditorium Capacity Reached' : 'Registration Currently Closed' ?>
        </h2>
        <p class="text-xs text-text-on-dark-body mt-2">New individual registrations cannot be accepted at this moment. This page refreshes automatically if seats open up.</p>
        <a href="<?= e(url_for('/dashboard')) ?>" class="inline-block mt-4 px-5 py-2.5 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase rounded">Go to My Passes</a>
      </div>
      <script>
        window.addEventListener('dhishan:capacity-updated', function (ev) {
          var d = ev.detail || {};
          if (String(d.registration_status || '').toLowerCase() === 'open' && Number(d.remaining_capacity) > 0) {
            window.location.reload();
          }
        });
      </script>
    <?php else: ?>

    <!-- STEP INDICATOR -->
    <div class="flex items-center gap-2 mb-5 text-xs font-headline" id="step-indicator">
      <span id="pill-step-1" class="px-3 py-1 rounded bg-accent-gold text-surface-dark-base font-bold">1. Attendee Details</span>
      <span class="text-border-dark">→</span>
      <span id="pill-step-2" class="px-3 py-1 rounded bg-surface-dark-alt border border-border-dark text-text-muted font-medium">2. Review &amp; Confirm</span>
      <span class="text-border-dark">→</span>
      <span id="pill-step-3" class="px-3 py-1 rounded bg-surface-dark-alt border border-border-dark text-text-muted font-medium">3. Individual Pass</span>
    </div>

    <div id="form-global-error" class="hidden mb-4 p-3.5 rounded bg-red-500/10 border border-red-500/40 text-xs text-red-300"></div>

    <!-- STEP 1: SIX MANDATORY FIELDS -->
    <form id="reg-form" class="bg-surface-dark-alt border border-border-dark rounded p-5 sm:p-7 space-y-5" novalidate>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <!-- 1. Full Name -->
        <div class="sm:col-span-2">
          <label for="full_name" class="block text-xs font-headline font-semibold text-text-on-dark-heading mb-1.5">1. Attendee Full Name <span class="text-accent-gold">*</span></label>
          <input type="text" id="full_name" name="full_name" required maxlength="120" placeholder="e.g. Student Full Name" class="w-full px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[44px]">
          <p class="text-[11px] text-red-400 mt-1 hidden" data-err="full_name"></p>
        </div>

        <!-- 2. College Roll Number -->
        <div>
          <label for="roll_number" class="block text-xs font-headline font-semibold text-text-on-dark-heading mb-1.5">2. College Roll Number <span class="text-accent-gold">*</span></label>
          <div class="flex gap-2">
            <input type="text" id="roll_number" name="roll_number" required maxlength="24" placeholder="e.g. College Roll Number" class="flex-1 px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading uppercase font-mono min-h-[44px]">
            <button type="button" id="check-roll-btn" class="px-3 py-2 bg-surface-card border border-border-dark hover:border-accent-gold text-xs font-headline font-semibold text-accent-gold rounded min-h-[44px] shrink-0">Check</button>
          </div>
          <p class="text-[11px] mt-1 text-text-muted" id="roll-availability-msg">One active pass per college roll number.</p>
          <p class="text-[11px] text-red-400 mt-1 hidden" data-err="roll_number"></p>
        </div>

        <!-- 3. Department -->
        <div>
          <label for="department" class="block text-xs font-headline font-semibold text-text-on-dark-heading mb-1.5">3. Department <span class="text-accent-gold">*</span></label>
          <select id="department" name="department" required class="w-full px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[44px]">
            <option value="">Select Department</option>
            <?php foreach ($departments as $dept): ?>
              <option value="<?= e($dept) ?>"><?= e($dept) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="text-[11px] text-red-400 mt-1 hidden" data-err="department"></p>
        </div>

        <!-- 4. Academic Year -->
        <div>
          <label for="academic_year" class="block text-xs font-headline font-semibold text-text-on-dark-heading mb-1.5">4. Academic Year <span class="text-accent-gold">*</span></label>
          <select id="academic_year" name="academic_year" required class="w-full px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[44px]">
            <option value="">Select Academic Year</option>
            <?php foreach ($academicYears as $yr): ?>
              <option value="<?= e($yr) ?>"><?= e($yr) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="text-[11px] text-red-400 mt-1 hidden" data-err="academic_year"></p>
        </div>

        <!-- 5. Email Address -->
        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label for="email" class="block text-xs font-headline font-semibold text-text-on-dark-heading">5. Attendee Email Address <span class="text-accent-gold">*</span></label>
            <button type="button" id="prefill-google-email" class="text-[10px] text-accent-gold hover:underline">Use my account email</button>
          </div>
          <input type="email" id="email" name="email" required maxlength="180" value="<?= e($user['email']) ?>" placeholder="student@example.com" class="w-full px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[44px]">
          <p class="text-[11px] text-text-muted mt-1">May differ from your login email if registering another student.</p>
          <p class="text-[11px] text-red-400 mt-1 hidden" data-err="email"></p>
        </div>

        <!-- 6. Mobile Number with Country Code -->
        <div class="sm:col-span-2">
          <label for="mobile_number" class="block text-xs font-headline font-semibold text-text-on-dark-heading mb-1.5">6. Mobile Number <span class="text-accent-gold">*</span></label>
          <div class="flex flex-col sm:flex-row gap-2">
            <select id="country_code_select" class="sm:w-52 px-3 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[44px]">
              <?php foreach ($countryCodes as $cc): ?>
                <option value="<?= e($cc['code']) ?>" <?= $cc['code'] === '+91' ? 'selected' : '' ?>><?= e($cc['label']) ?></option>
              <?php endforeach; ?>
              <option value="OTHER">Other International Code...</option>
            </select>
            <input type="text" id="custom_country_code" placeholder="+XX" maxlength="6" class="hidden sm:w-24 px-3 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading font-mono min-h-[44px]">
            <input type="tel" id="mobile_number" name="mobile_number" required inputmode="numeric" maxlength="16" placeholder="10-digit mobile number" class="flex-1 px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading font-mono min-h-[44px]">
          </div>
          <p class="text-[11px] text-text-muted mt-1">Defaults to India (+91). Shared mobile numbers across different students are permitted.</p>
          <p class="text-[11px] text-red-400 mt-1 hidden" data-err="mobile_number"></p>
        </div>
      </div>

      <div class="pt-3 border-t border-border-dark flex flex-col sm:flex-row items-center justify-between gap-3">
        <span class="text-[11px] text-text-muted">All 6 fields are mandatory for pass issuance.</span>
        <button type="button" id="to-review-btn" class="w-full sm:w-auto px-6 py-3 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded hover:brightness-110 transition-all min-h-[44px]">
          Review Attendee Details →
        </button>
      </div>
    </form>

    <!-- STEP 2: REVIEW & CONFIRM -->
    <div id="review-panel" class="hidden bg-surface-dark-alt border border-accent-gold/50 rounded p-5 sm:p-7 space-y-5">
      <div>
        <span class="text-xs font-bold text-accent-gold uppercase tracking-wider">Verify Before Issuance</span>
        <h2 class="font-headline font-bold text-xl text-text-on-dark-heading mt-0.5">Review Individual Registration</h2>
        <p class="text-xs text-text-muted mt-1">This will create 1 booking, 1 attendee profile, and 1 QR pass locked to this roll number.</p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 bg-surface-dark-base border border-border-dark rounded text-xs">
        <div><span class="text-text-muted block text-[10px] uppercase">Full Name</span><strong class="text-text-on-dark-heading text-sm" id="rev-name"></strong></div>
        <div><span class="text-text-muted block text-[10px] uppercase">College Roll Number</span><strong class="text-accent-gold font-mono text-sm" id="rev-roll"></strong></div>
        <div><span class="text-text-muted block text-[10px] uppercase">Department</span><strong class="text-text-on-dark-heading" id="rev-dept"></strong></div>
        <div><span class="text-text-muted block text-[10px] uppercase">Academic Year</span><strong class="text-text-on-dark-heading" id="rev-year"></strong></div>
        <div><span class="text-text-muted block text-[10px] uppercase">Attendee Email</span><strong class="text-text-on-dark-heading" id="rev-email"></strong></div>
        <div><span class="text-text-muted block text-[10px] uppercase">Mobile Number</span><strong class="text-text-on-dark-heading font-mono" id="rev-phone"></strong></div>
      </div>

      <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
        <button type="button" id="back-to-edit-btn" class="w-full sm:w-auto px-5 py-3 bg-surface-card border border-border-dark hover:border-accent-gold text-text-on-dark-heading font-headline font-semibold text-xs uppercase rounded min-h-[44px]">
          ← Edit Details
        </button>
        <button type="button" id="confirm-booking-btn" class="w-full sm:w-auto px-6 py-3 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded hover:brightness-110 transition-all min-h-[44px]">
          Confirm Registration &amp; Generate Pass
        </button>
      </div>
    </div>

    <!-- STEP 3: CONFIRMATION & INDIVIDUAL PASS DOWNLOAD -->
    <div id="success-panel" class="hidden bg-surface-dark-alt border border-emerald-500/40 rounded p-5 sm:p-7 space-y-6">
      <div class="flex items-start gap-3">
        <div class="w-10 h-10 rounded-full bg-emerald-500/15 border border-emerald-500/40 text-emerald-400 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-[22px]">check_circle</span>
        </div>
        <div>
          <span class="text-xs font-bold text-emerald-400 uppercase tracking-wider">Registration Confirmed</span>
          <h2 class="font-headline font-bold text-xl text-text-on-dark-heading">Your DHISHAN '27 Pass is Ready</h2>
          <p class="text-xs text-text-on-dark-body mt-1">
            Booking Ref: <strong class="font-mono text-accent-gold" id="suc-booking-ref"></strong> •
            Pass ID: <strong class="font-mono text-accent-gold" id="suc-ticket-ref"></strong>
          </p>
        </div>
      </div>

      <div class="flex flex-col md:flex-row gap-6 items-center">
        <div class="w-full max-w-[300px] border border-accent-gold/40 rounded overflow-hidden bg-surface-dark-base shadow-xl">
          <canvas id="success-pass-canvas" class="w-full h-auto block"></canvas>
        </div>
        <div class="flex-1 w-full space-y-3">
          <button type="button" id="dl-png-btn" class="w-full py-3 px-4 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded hover:brightness-110 flex items-center justify-center gap-2 min-h-[44px]">
            <span class="material-symbols-outlined text-[18px]">image</span>
            <span>Download High-Res PNG</span>
          </button>
          <button type="button" id="dl-pdf-btn" class="w-full py-3 px-4 bg-surface-card border border-accent-gold/50 hover:border-accent-gold text-accent-gold font-headline font-bold text-xs uppercase tracking-wider rounded flex items-center justify-center gap-2 min-h-[44px]">
            <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>
            <span>Download Individual PDF</span>
          </button>
          <button type="button" id="wa-pass-btn" class="w-full py-3 px-4 bg-emerald-600/20 border border-emerald-500/50 hover:bg-emerald-600/30 text-emerald-300 font-headline font-bold text-xs uppercase tracking-wider rounded flex items-center justify-center gap-2 min-h-[44px]">
            <span class="material-symbols-outlined text-[18px]">chat</span>
            <span>Share via WhatsApp</span>
          </button>
          <button type="button" id="share-pass-btn" class="hidden w-full py-3 px-4 bg-surface-card border border-border-dark text-text-on-dark-heading font-headline font-semibold text-xs uppercase tracking-wider rounded flex items-center justify-center gap-2 min-h-[44px]">
            <span class="material-symbols-outlined text-[18px]">share</span>
            <span>Share Pass</span>
          </button>
          <div class="pt-3 border-t border-border-dark flex flex-col sm:flex-row gap-2">
            <a href="<?= e(url_for('/dashboard')) ?>" class="flex-1 py-2.5 px-4 text-center bg-surface-dark-base border border-border-dark rounded text-xs font-headline font-semibold text-text-on-dark-heading hover:border-accent-gold">View My Dashboard</a>
            <button type="button" id="register-another-btn" class="flex-1 py-2.5 px-4 bg-surface-dark-base border border-border-dark rounded text-xs font-headline font-semibold text-accent-gold hover:border-accent-gold">Register Another Student</button>
          </div>
        </div>
      </div>
    </div>

    <?php endif; ?>
  </div>
</main>

<script src="<?= e(url_for('/assets/js/qrcode.min.js')) ?>"></script>
<script src="<?= e(url_for('/assets/js/ticket-pdf.js')) ?>"></script>
<script src="<?= e(url_for('/assets/js/ticket-renderer.js')) ?>"></script>
<script>
window.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('reg-form');
  if (!form) return;

  var base = window.DHISHAN_CONFIG.basePath || '';
  var googleEmail = <?= json_encode($user['email']) ?>;
  var emailModifiedByUser = false;
  var emailInput = document.getElementById('email');
  var ccSelect = document.getElementById('country_code_select');
  var ccCustom = document.getElementById('custom_country_code');
  var rollInput = document.getElementById('roll_number');
  var rollMsg = document.getElementById('roll-availability-msg');
  var reviewPanel = document.getElementById('review-panel');
  var successPanel = document.getElementById('success-panel');
  var globalErr = document.getElementById('form-global-error');
  var idempotencyKey = (crypto && crypto.randomUUID) ? crypto.randomUUID() : ('idem-' + Date.now() + '-' + Math.random().toString(36).slice(2));
  var issuedTicketPayload = null;

  emailInput.addEventListener('input', function () { emailModifiedByUser = true; });
  document.getElementById('prefill-google-email').addEventListener('click', function () {
    emailInput.value = googleEmail;
    emailModifiedByUser = false;
  });

  ccSelect.addEventListener('change', function () {
    if (ccSelect.value === 'OTHER') {
      ccCustom.classList.remove('hidden');
      ccCustom.focus();
    } else {
      ccCustom.classList.add('hidden');
    }
  });

  function getCountryCode() {
    return ccSelect.value === 'OTHER' ? (ccCustom.value.trim() || '+91') : ccSelect.value;
  }

  function clearErrors() {
    globalErr.classList.add('hidden');
    document.querySelectorAll('[data-err]').forEach(function (el) {
      el.classList.add('hidden');
      el.textContent = '';
    });
  }

  function showFieldError(field, msg) {
    var el = document.querySelector('[data-err="' + field + '"]');
    if (el) {
      el.textContent = msg;
      el.classList.remove('hidden');
    }
  }

  async function checkRollAvailability() {
    var raw = rollInput.value.trim();
    if (!raw) return false;
    rollMsg.textContent = 'Checking roll number availability...';
    rollMsg.className = 'text-[11px] mt-1 text-text-muted';
    try {
      var res = await fetch(base + '/api/registrations/check-roll?event_id=' + encodeURIComponent(window.DHISHAN_CONFIG.eventId) + '&roll_number=' + encodeURIComponent(raw), { cache: 'no-store' });
      var json = await res.json();
      if (json.available) {
        rollMsg.textContent = '✓ ' + json.message;
        rollMsg.className = 'text-[11px] mt-1 text-emerald-400';
        return true;
      } else {
        rollMsg.textContent = '✕ ' + (json.message || 'Unavailable');
        rollMsg.className = 'text-[11px] mt-1 text-red-400';
        return false;
      }
    } catch (_) {
      rollMsg.textContent = 'Could not verify roll number right now.';
      return true;
    }
  }

  document.getElementById('check-roll-btn').addEventListener('click', checkRollAvailability);
  rollInput.addEventListener('blur', checkRollAvailability);

  function collectPayload() {
    return {
      event_id: window.DHISHAN_CONFIG.eventId,
      full_name: document.getElementById('full_name').value.trim(),
      roll_number: rollInput.value.trim(),
      department: document.getElementById('department').value,
      academic_year: document.getElementById('academic_year').value,
      email: emailInput.value.trim(),
      country_code: getCountryCode(),
      mobile_number: document.getElementById('mobile_number').value.trim(),
      idempotency_key: idempotencyKey
    };
  }

  function clientValidate(p) {
    clearErrors();
    var ok = true;
    if (p.full_name.length < 2) { showFieldError('full_name', 'Full name is required (min 2 chars).'); ok = false; }
    if (!/^[A-Za-z0-9\s\-_\/.]{4,30}$/.test(p.roll_number)) { showFieldError('roll_number', 'Enter a valid college roll number.'); ok = false; }
    if (!p.department) { showFieldError('department', 'Department is required.'); ok = false; }
    if (!p.academic_year) { showFieldError('academic_year', 'Academic year is required.'); ok = false; }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(p.email)) { showFieldError('email', 'Enter a valid email address.'); ok = false; }
    if (!/^[0-9\s\-().]{6,16}$/.test(p.mobile_number)) { showFieldError('mobile_number', 'Enter a valid numeric mobile number.'); ok = false; }
    if (p.country_code === '+91') {
      var d = p.mobile_number.replace(/\D/g, '');
      if (d.length === 11 && d[0] === '0') d = d.slice(1);
      if (!/^[6-9][0-9]{9}$/.test(d)) {
        showFieldError('mobile_number', 'Indian (+91) mobile number must be 10 digits starting with 6–9.');
        ok = false;
      }
    }
    return ok;
  }

  function setStep(step) {
    ['pill-step-1', 'pill-step-2', 'pill-step-3'].forEach(function (id, idx) {
      var el = document.getElementById(id);
      if (idx + 1 === step) {
        el.className = 'px-3 py-1 rounded bg-accent-gold text-surface-dark-base font-bold';
      } else {
        el.className = 'px-3 py-1 rounded bg-surface-dark-alt border border-border-dark text-text-muted font-medium';
      }
    });
  }

  document.getElementById('to-review-btn').addEventListener('click', async function () {
    var p = collectPayload();
    if (!clientValidate(p)) return;
    var available = await checkRollAvailability();
    if (!available) return;

    document.getElementById('rev-name').textContent = p.full_name;
    document.getElementById('rev-roll').textContent = p.roll_number.toUpperCase();
    document.getElementById('rev-dept').textContent = p.department;
    document.getElementById('rev-year').textContent = p.academic_year;
    document.getElementById('rev-email').textContent = p.email;
    document.getElementById('rev-phone').textContent = p.country_code + ' ' + p.mobile_number;

    form.classList.add('hidden');
    reviewPanel.classList.remove('hidden');
    setStep(2);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  document.getElementById('back-to-edit-btn').addEventListener('click', function () {
    reviewPanel.classList.add('hidden');
    form.classList.remove('hidden');
    setStep(1);
  });

  var confirmBtn = document.getElementById('confirm-booking-btn');
  confirmBtn.addEventListener('click', async function () {
    clearErrors();
    confirmBtn.disabled = true;
    confirmBtn.textContent = 'Processing Atomic Registration...';
    var p = collectPayload();

    try {
      var res = await fetch(base + '/api/registrations', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken
        },
        body: JSON.stringify(p)
      });
      var json = await res.json();
      if (!res.ok || !json.ok) {
        if (json.errors) {
          Object.keys(json.errors).forEach(function (k) { showFieldError(k, json.errors[k]); });
          reviewPanel.classList.add('hidden');
          form.classList.remove('hidden');
          setStep(1);
        }
        throw new Error(json.message || 'Registration failed.');
      }

      if (window.refreshDhishanCapacity) window.refreshDhishanCapacity();

      document.getElementById('suc-booking-ref').textContent = json.booking_reference;
      document.getElementById('suc-ticket-ref').textContent = json.ticket_reference;

      // Fetch authorized ticket payload to render preview
      var tRes = await fetch(base + '/api/tickets/' + encodeURIComponent(json.ticket_id) + '/payload', { cache: 'no-store' });
      var tJson = await tRes.json();
      issuedTicketPayload = tJson.ticket;

      reviewPanel.classList.add('hidden');
      successPanel.classList.remove('hidden');
      setStep(3);

      await window.DhishanTicket.renderToCanvas(issuedTicketPayload, document.getElementById('success-pass-canvas'));
      if (navigator.share) {
        document.getElementById('share-pass-btn').classList.remove('hidden');
      }
    } catch (err) {
      globalErr.textContent = err.message || 'Network or server error occurred.';
      globalErr.classList.remove('hidden');
    } finally {
      confirmBtn.disabled = false;
      confirmBtn.textContent = 'Confirm Registration & Generate Pass';
    }
  });

  document.getElementById('dl-png-btn').addEventListener('click', function () {
    if (issuedTicketPayload) window.DhishanTicket.downloadPng(issuedTicketPayload);
  });
  document.getElementById('dl-pdf-btn').addEventListener('click', function () {
    if (issuedTicketPayload) window.DhishanTicket.downloadPdf(issuedTicketPayload);
  });
  document.getElementById('wa-pass-btn').addEventListener('click', async function () {
    if (!issuedTicketPayload) return;
    var res = await window.DhishanTicket.shareViaWhatsApp(issuedTicketPayload);
    if (res && res.mode === 'wa_link_with_download') {
      alert('Your Event Pass (' + res.filename + ') has been downloaded. Attach it in the opened WhatsApp chat!');
    }
  });
  document.getElementById('share-pass-btn').addEventListener('click', function () {
    if (issuedTicketPayload) window.DhishanTicket.shareTicket(issuedTicketPayload);
  });
  document.getElementById('register-another-btn').addEventListener('click', function () {
    form.reset();
    if (!emailModifiedByUser) emailInput.value = googleEmail;
    rollMsg.textContent = 'One active pass per college roll number.';
    rollMsg.className = 'text-[11px] mt-1 text-text-muted';
    idempotencyKey = (crypto && crypto.randomUUID) ? crypto.randomUUID() : ('idem-' + Date.now() + '-' + Math.random().toString(36).slice(2));
    issuedTicketPayload = null;
    successPanel.classList.add('hidden');
    form.classList.remove('hidden');
    setStep(1);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
