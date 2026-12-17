<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="flex-1 flex items-center justify-center px-5 pt-24 pb-24 bg-surface-dark-base">
  <div class="w-full max-w-md bg-surface-dark-alt border border-border-dark rounded p-6 text-center">
    <div class="w-12 h-12 rounded-full border-2 border-accent-gold border-t-transparent animate-spin mx-auto mb-4" id="cb-spinner"></div>
    <h1 class="font-headline font-bold text-lg text-text-on-dark-heading">Verifying Google Session</h1>
    <p class="text-xs text-text-muted mt-2" id="cb-status">Establishing secure session with DHISHAN servers...</p>
    <div id="cb-error" class="hidden mt-4 p-3 rounded bg-red-500/10 border border-red-500/40 text-xs text-red-300"></div>
    <a id="cb-retry" href="<?= e(url_for('/login')) ?>" class="hidden mt-4 inline-block px-4 py-2 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase rounded">Return to Sign In</a>
  </div>
</main>

<script>
  window.addEventListener('DOMContentLoaded', async function () {
    const statusEl = document.getElementById('cb-status');
    const errEl = document.getElementById('cb-error');
    const retryEl = document.getElementById('cb-retry');
    const spinner = document.getElementById('cb-spinner');

    function showErr(msg) {
      spinner.classList.add('hidden');
      statusEl.textContent = 'Authentication could not be completed.';
      errEl.textContent = msg;
      errEl.classList.remove('hidden');
      retryEl.classList.remove('hidden');
    }

    try {
      if (!window.supabase || !window.DHISHAN_CONFIG.supabaseUrl || !window.DHISHAN_CONFIG.supabaseAnonKey) {
        throw new Error('Supabase configuration is missing.');
      }
      const client = window.supabase.createClient(window.DHISHAN_CONFIG.supabaseUrl, window.DHISHAN_CONFIG.supabaseAnonKey);

      const params = new URLSearchParams(window.location.search);
      const code = params.get('code');
      let accessToken = null;

      if (code) {
        const { data, error } = await client.auth.exchangeCodeForSession(code);
        if (error) throw error;
        accessToken = data?.session?.access_token || null;
      } else {
        const { data, error } = await client.auth.getSession();
        if (error) throw error;
        accessToken = data?.session?.access_token || null;
      }

      if (!accessToken) {
        throw new Error('No verified Google session token was received.');
      }

      const resp = await fetch(window.DHISHAN_CONFIG.basePath + '/api/auth/session', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken
        },
        body: JSON.stringify({ access_token: accessToken })
      });
      const json = await resp.json();
      if (!resp.ok || !json.ok) {
        throw new Error(json.error || 'Server rejected session verification.');
      }

      const next = sessionStorage.getItem('dhishan_auth_next') || '/register';
      sessionStorage.removeItem('dhishan_auth_next');
      window.location.replace(window.DHISHAN_CONFIG.basePath + next);
    } catch (e) {
      showErr(e.message || 'Sign-in failed.');
    }
  });
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
