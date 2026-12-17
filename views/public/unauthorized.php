<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="flex-1 flex items-center justify-center px-5 pt-24 pb-24 bg-surface-dark-base">
  <div class="max-w-md w-full bg-surface-dark-alt border border-red-500/40 rounded p-8 text-center">
    <span class="material-symbols-outlined text-4xl text-red-400 mb-2">lock</span>
    <h1 class="font-headline font-bold text-xl text-text-on-dark-heading">Access Restricted</h1>
    <p class="text-xs text-text-on-dark-body mt-2"><?= e($errorMessage ?? 'You do not have permission to view this resource.') ?></p>
    <a href="<?= e(url_for('/dashboard')) ?>" class="inline-block mt-5 px-5 py-2.5 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase rounded">Go to Dashboard</a>
  </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
