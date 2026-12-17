<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="flex-1 flex items-center justify-center px-5 pt-24 pb-24 bg-surface-dark-base">
  <div class="max-w-md w-full bg-surface-dark-alt border border-border-dark rounded p-8 text-center">
    <span class="material-symbols-outlined text-4xl text-accent-gold mb-2">search_off</span>
    <h1 class="font-headline font-bold text-2xl text-text-on-dark-heading">404 — Page Not Found</h1>
    <p class="text-xs text-text-on-dark-body mt-2">The requested DHISHAN page could not be located.</p>
    <a href="<?= e(url_for('/')) ?>" class="inline-block mt-5 px-5 py-2.5 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase rounded">Back to Home</a>
  </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
