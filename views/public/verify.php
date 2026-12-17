<?php require __DIR__ . '/../layouts/header.php';
$prefillRef = ($ref !== '' && $ref !== 'DH27-') ? $ref : 'DH27-';
?>

<main class="flex-1 px-5 pt-24 pb-24 bg-surface-dark-base tech-grid-bg">
  <div class="max-w-lg mx-auto bg-surface-dark-alt border border-border-dark rounded p-6 sm:p-8">
    <span class="text-xs font-bold text-accent-gold uppercase tracking-wider">Public Pass Authenticity Check</span>
    <h1 class="font-headline font-bold text-2xl text-text-on-dark-heading mt-1">Verify DHISHAN '27 Ticket</h1>
    <p class="text-xs text-text-on-dark-body mt-2 leading-relaxed">
      Enter the 6-digit Pass ID after <code>DH27-</code> (e.g. <code>DH27-123456</code>) to verify whether a pass is active or revoked. Personal contact details are never exposed publicly.
    </p>

    <form method="GET" action="<?= e(url_for('/verify')) ?>" class="mt-5 flex flex-col sm:flex-row gap-2.5" id="verify-form">
      <input type="text" id="verify-ref" name="ref" value="<?= e($prefillRef) ?>" placeholder="DH27-123456" inputmode="numeric" maxlength="14" required class="flex-1 px-3.5 py-2.5 bg-surface-dark-base border border-border-dark rounded text-sm text-text-on-dark-heading uppercase font-mono min-h-[44px]">
      <button type="submit" class="px-5 py-2.5 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded hover:brightness-110 min-h-[44px]">Verify</button>
    </form>

    <?php if ($result !== null): ?>
      <div class="mt-6 p-4 rounded border <?= $result['valid'] ? 'bg-emerald-500/10 border-emerald-500/40' : 'bg-red-500/10 border-red-500/40' ?>">
        <div class="flex items-center gap-2 font-headline font-bold text-sm <?= $result['valid'] ? 'text-emerald-300' : 'text-red-300' ?>">
          <span class="material-symbols-outlined text-[20px]"><?= $result['valid'] ? 'verified' : 'cancel' ?></span>
          <span><?= e($result['status']) ?></span>
        </div>
        <p class="text-xs text-text-on-dark-body mt-1.5"><?= e($result['message']) ?></p>
        <?php if (!empty($result['ticket_reference'])): ?>
          <p class="text-[11px] font-mono text-text-muted mt-2">Ref: <?= e($result['ticket_reference']) ?> • <?= e($result['event_name'] ?? 'DHISHAN 2027') ?></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</main>

<script>
(function () {
  var inp = document.getElementById('verify-ref');
  if (!inp) return;
  function normalizePassInput() {
    var v = inp.value.toUpperCase().replace(/\s+/g, '');
    v = v.replace(/^(DH27-)+/, 'DH27-');
    if (v.indexOf('DH27-') !== 0) {
      var digits = v.replace(/[^A-Z0-9]/g, '');
      if (digits.indexOf('DH27') === 0) digits = digits.slice(4);
      v = 'DH27-' + digits;
    }
    inp.value = v;
  }
  inp.addEventListener('focus', function () {
    setTimeout(function () {
      var len = inp.value.length;
      inp.setSelectionRange(len, len);
    }, 0);
  });
  inp.addEventListener('input', normalizePassInput);
})();
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
