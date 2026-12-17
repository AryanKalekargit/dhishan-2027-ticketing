<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="flex-1 flex items-center justify-center px-5 pt-24 pb-24 bg-surface-dark-base tech-grid-bg">
  <div class="w-full max-w-md bg-surface-dark-alt border border-border-dark rounded p-6 sm:p-8 shadow-2xl">
    <div class="flex flex-col items-center text-center mb-5">
      <img src="<?= e(url_for('/assets/images/dhishan-logo.png')) ?>" alt="DHISHAN" class="h-14 w-auto mb-3">
      <span class="text-[11px] font-bold text-accent-gold uppercase tracking-wider">Government College Of Engineering, Karad</span>
      <h1 class="font-headline font-bold text-2xl text-text-on-dark-heading mt-1">DHISHAN '27 Account</h1>
      <p class="text-xs text-text-on-dark-body mt-1.5 leading-relaxed">
        Register directly using your email address and a password, or sign in to view your passes.
      </p>
    </div>

    <!-- Mode Tabs -->
    <div class="grid grid-cols-2 gap-1.5 p-1 bg-surface-dark-base border border-border-dark rounded mb-5">
      <button type="button" id="tab-register" class="py-2 rounded text-xs font-headline font-bold uppercase tracking-wider transition-colors min-h-[40px] <?= $mode === 'register' ? 'bg-accent-gold text-surface-dark-base' : 'text-text-muted hover:text-text-on-dark-heading' ?>">
        Create Account
      </button>
      <button type="button" id="tab-login" class="py-2 rounded text-xs font-headline font-bold uppercase tracking-wider transition-colors min-h-[40px] <?= $mode === 'login' ? 'bg-accent-gold text-surface-dark-base' : 'text-text-muted hover:text-text-on-dark-heading' ?>">
        Sign In
      </button>
    </div>

    <div id="auth-error" class="hidden mb-4 p-3 rounded bg-red-500/10 border border-red-500/40 text-xs text-red-300"></div>

    <!-- CREATE ACCOUNT FORM -->
    <form id="register-account-form" class="<?= $mode === 'register' ? '' : 'hidden' ?> space-y-3.5">
      <div>
        <label for="reg-name" class="block text-xs font-headline font-semibold text-text-on-dark-heading mb-1">Your Name <span class="text-accent-gold">*</span></label>
        <input type="text" id="reg-name" required maxlength="120" placeholder="e.g. Enter your full name" class="w-full px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[44px]">
      </div>
      <div>
        <label for="reg-email" class="block text-xs font-headline font-semibold text-text-on-dark-heading mb-1">Email Address <span class="text-accent-gold">*</span></label>
        <input type="email" id="reg-email" required maxlength="180" placeholder="you@example.com" class="w-full px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[44px]">
      </div>
      <div>
        <label for="reg-password" class="block text-xs font-headline font-semibold text-text-on-dark-heading mb-1">Create Password <span class="text-accent-gold">*</span></label>
        <input type="password" id="reg-password" required minlength="8" maxlength="128" placeholder="Minimum 8 characters" class="w-full px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[44px]">
      </div>
      <div>
        <label for="reg-password-confirm" class="block text-xs font-headline font-semibold text-text-on-dark-heading mb-1">Confirm Password <span class="text-accent-gold">*</span></label>
        <input type="password" id="reg-password-confirm" required minlength="8" maxlength="128" placeholder="Re-enter password" class="w-full px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[44px]">
      </div>

      <button type="submit" id="reg-submit-btn" class="w-full py-3.5 px-4 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded hover:brightness-110 transition-all min-h-[48px]">
        Create Account &amp; Continue
      </button>
    </form>

    <!-- SIGN IN FORM -->
    <form id="login-account-form" class="<?= $mode === 'login' ? '' : 'hidden' ?> space-y-3.5">
      <div>
        <label for="login-email" class="block text-xs font-headline font-semibold text-text-on-dark-heading mb-1">Email Address <span class="text-accent-gold">*</span></label>
        <input type="email" id="login-email" required maxlength="180" placeholder="you@example.com" class="w-full px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[44px]">
      </div>
      <div>
        <label for="login-password" class="block text-xs font-headline font-semibold text-text-on-dark-heading mb-1">Password <span class="text-accent-gold">*</span></label>
        <input type="password" id="login-password" required placeholder="Enter your password" class="w-full px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading min-h-[44px]">
      </div>

      <button type="submit" id="login-submit-btn" class="w-full py-3.5 px-4 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded hover:brightness-110 transition-all min-h-[48px]">
        Sign In &amp; Continue
      </button>
    </form>

    <div class="mt-5 p-3 bg-surface-dark-base border border-border-dark rounded text-[11px] text-text-muted leading-relaxed">
      <strong class="text-accent-gold block mb-0.5">Individual Registration Rule:</strong>
      1 registration = 1 attendee = 1 ticket. Your account can submit separate registrations for different valid college roll numbers.
    </div>

    <div class="mt-5 pt-4 border-t border-border-dark text-center">
      <a href="<?= e(url_for('/')) ?>" class="text-xs text-text-muted hover:text-accent-gold transition-colors">← Return to Home</a>
    </div>
  </div>
</main>

<script>
window.addEventListener('DOMContentLoaded', function () {
  var base = window.DHISHAN_CONFIG.basePath || '';
  var nextUrl = <?= json_encode($next) ?>;
  var errBox = document.getElementById('auth-error');

  var tabReg = document.getElementById('tab-register');
  var tabLogin = document.getElementById('tab-login');
  var regForm = document.getElementById('register-account-form');
  var loginForm = document.getElementById('login-account-form');
  var regEmail = document.getElementById('reg-email');

  function showErr(msg) {
    errBox.textContent = msg;
    errBox.classList.remove('hidden');
  }
  function clearErr() {
    errBox.classList.add('hidden');
    errBox.textContent = '';
  }

  function switchTab(mode) {
    clearErr();
    if (mode === 'register') {
      tabReg.className = 'py-2 rounded text-xs font-headline font-bold uppercase tracking-wider transition-colors min-h-[40px] bg-accent-gold text-surface-dark-base';
      tabLogin.className = 'py-2 rounded text-xs font-headline font-bold uppercase tracking-wider transition-colors min-h-[40px] text-text-muted hover:text-text-on-dark-heading';
      regForm.classList.remove('hidden');
      loginForm.classList.add('hidden');
    } else {
      tabLogin.className = 'py-2 rounded text-xs font-headline font-bold uppercase tracking-wider transition-colors min-h-[40px] bg-accent-gold text-surface-dark-base';
      tabReg.className = 'py-2 rounded text-xs font-headline font-bold uppercase tracking-wider transition-colors min-h-[40px] text-text-muted hover:text-text-on-dark-heading';
      loginForm.classList.remove('hidden');
      regForm.classList.add('hidden');
    }
  }

  tabReg.addEventListener('click', function () { switchTab('register'); });
  tabLogin.addEventListener('click', function () { switchTab('login'); });

  regForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    clearErr();
    var name = document.getElementById('reg-name').value.trim();
    var email = regEmail.value.trim();
    var pw = document.getElementById('reg-password').value;
    var pw2 = document.getElementById('reg-password-confirm').value;

    if (pw.length < 8) return showErr('Password must be at least 8 characters.');
    if (pw !== pw2) return showErr('Passwords do not match.');

    var btn = document.getElementById('reg-submit-btn');
    btn.disabled = true;
    btn.textContent = 'Creating Account...';

    try {
      var res = await fetch(base + '/api/auth/register', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken
        },
        body: JSON.stringify({
          full_name: name,
          email: email,
          password: pw
        })
      });
      var json = await res.json();
      if (!res.ok || !json.ok) {
        throw new Error(json.error || 'Could not create account.');
      }
      window.location.replace(base + nextUrl);
    } catch (err) {
      showErr(err.message);
      btn.disabled = false;
      btn.textContent = 'Create Account & Continue';
    }
  });

  loginForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    clearErr();
    var email = document.getElementById('login-email').value.trim();
    var pw = document.getElementById('login-password').value;

    var btn = document.getElementById('login-submit-btn');
    btn.disabled = true;
    btn.textContent = 'Signing In...';

    try {
      var res = await fetch(base + '/api/auth/login', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken
        },
        body: JSON.stringify({ email: email, password: pw })
      });
      var json = await res.json();
      if (!res.ok || !json.ok) {
        throw new Error(json.error || 'Sign in failed.');
      }
      var target = nextUrl;
      if (json.user && json.user.role === 'entry_coordinator' && nextUrl === '/register') {
        target = '/scanner';
      }
      window.location.replace(base + target);
    } catch (err) {
      showErr(err.message);
      btn.disabled = false;
      btn.textContent = 'Sign In & Continue';
    }
  });
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
