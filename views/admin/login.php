<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="flex-1 flex items-center justify-center px-5 pt-24 pb-24 bg-surface-dark-base tech-grid-bg">
  <div class="w-full max-w-md bg-surface-dark-alt border border-accent-gold/50 rounded p-6 sm:p-8 shadow-2xl">
    <div class="flex flex-col items-center text-center mb-6">
      <div class="w-12 h-12 rounded-full bg-surface-dark-base border border-accent-gold/50 flex items-center justify-center text-accent-gold mb-3">
        <span class="material-symbols-outlined text-[24px]">admin_panel_settings</span>
      </div>
      <span class="text-[11px] font-bold text-accent-gold uppercase tracking-wider">Government College Of Engineering, Karad</span>
      <h1 class="font-headline font-bold text-2xl text-text-on-dark-heading mt-1">DHISHAN Admin Portal</h1>
      <p class="text-xs text-text-muted mt-1.5 leading-relaxed">
        Restricted access. Only authorized DHISHAN administrators may sign in here.
      </p>
    </div>

    <div id="admin-login-error" class="hidden mb-4 p-3 rounded bg-red-500/10 border border-red-500/40 text-xs text-red-300"></div>

    <form id="admin-login-form" class="space-y-4">
      <div>
        <label for="adm-email" class="block text-xs font-headline font-semibold text-text-on-dark-heading mb-1">Administrator Email <span class="text-accent-gold">*</span></label>
        <input type="email" id="adm-email" required maxlength="180" autocomplete="username" placeholder="admin@gmail.com" class="w-full px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[44px]">
      </div>
      <div>
        <label for="adm-password" class="block text-xs font-headline font-semibold text-text-on-dark-heading mb-1">Password <span class="text-accent-gold">*</span></label>
        <input type="password" id="adm-password" required autocomplete="current-password" placeholder="Enter administrator password" class="w-full px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[44px]">
      </div>

      <button type="submit" id="adm-submit-btn" class="w-full py-3.5 px-4 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded hover:brightness-110 transition-all min-h-[48px]">
        Sign In to Admin Console
      </button>
    </form>

    <div class="mt-6 pt-4 border-t border-border-dark text-center">
      <a href="<?= e(url_for('/')) ?>" class="text-xs text-text-muted hover:text-accent-gold transition-colors">← Return to DHISHAN Home</a>
    </div>
  </div>
</main>

<script>
window.addEventListener('DOMContentLoaded', function () {
  var base = window.DHISHAN_CONFIG.basePath || '';
  var form = document.getElementById('admin-login-form');
  var errBox = document.getElementById('admin-login-error');
  var btn = document.getElementById('adm-submit-btn');

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    errBox.classList.add('hidden');
    errBox.textContent = '';

    btn.disabled = true;
    btn.textContent = 'Verifying Credentials...';

    try {
      var res = await fetch(base + '/api/admin/login', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken
        },
        body: JSON.stringify({
          email: document.getElementById('adm-email').value.trim(),
          password: document.getElementById('adm-password').value
        })
      });
      var json = await res.json();
      if (!res.ok || !json.ok) {
        throw new Error(json.error || 'Administrator authentication failed.');
      }
      window.location.replace(base + '/admin');
    } catch (err) {
      errBox.textContent = err.message;
      errBox.classList.remove('hidden');
      btn.disabled = false;
      btn.textContent = 'Sign In to Admin Console';
    }
  });
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
