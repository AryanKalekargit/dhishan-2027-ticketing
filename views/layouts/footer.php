<?php
$currentUser = $user ?? \App\Core\Auth::user();
?>
  <!-- UNIFIED FOOTER -->
  <footer class="w-full bg-surface-dark-alt px-5 py-10 border-t border-border-dark mt-auto">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-start gap-8">
      <div class="flex flex-col gap-3 max-w-md">
        <div class="flex items-center gap-3">
          <img alt="DHISHAN Logo" class="h-9 w-auto object-contain" src="<?= e(url_for('/assets/images/dhishan-logo.png')) ?>">
          <div class="flex flex-col">
            <span class="font-headline font-bold text-lg text-text-on-dark-heading leading-none">DHISHAN '27</span>
            <span class="text-[10px] text-accent-gold uppercase tracking-wider mt-1">Keynote Talk Series • Aavishkar'27</span>
          </div>
        </div>
        <p class="text-xs text-text-muted leading-relaxed">
          <strong class="text-text-on-dark-body">Government College Of Engineering, Karad</strong><br>
          (An Autonomous Institute of Govt. of Maharashtra)<br>
          Vidyanagar, Karad, Maharashtra — 415124 • Estd. 1960
        </p>
        <span class="text-[11px] font-mono text-accent-gold">Track 01 • DHISHAN Keynote Talks • 09th January 2027 • Open Theatre, GCEK</span>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-3 gap-6 sm:gap-10 text-xs">
        <div class="flex flex-col gap-2">
          <span class="font-headline font-bold text-text-on-dark-heading uppercase tracking-wider">Ticketing</span>
          <a class="text-accent-gold font-semibold" href="<?= e(url_for('/register')) ?>">Individual Pass Registration</a>
          <a class="text-text-muted hover:text-accent-gold transition-colors" href="<?= e(url_for('/dashboard')) ?>">Student Dashboard</a>
          <a class="text-text-muted hover:text-accent-gold transition-colors" href="<?= e(url_for('/verify')) ?>">Verify Pass Authenticity</a>
        </div>
        <div class="flex flex-col gap-2">
          <span class="font-headline font-bold text-text-on-dark-heading uppercase tracking-wider">Event</span>
          <a class="text-text-muted hover:text-accent-gold transition-colors" href="<?= e(url_for('/#rules')) ?>">Secretariat Rules</a>
          <a class="text-text-muted hover:text-accent-gold transition-colors" href="<?= e(url_for('/#speakers')) ?>">Keynote Speakers</a>
          <a class="text-text-muted hover:text-accent-gold transition-colors" href="<?= e(url_for('/#protocol')) ?>">Seating &amp; Entry</a>
        </div>
        <div class="flex flex-col gap-2">
          <span class="font-headline font-bold text-text-on-dark-heading uppercase tracking-wider">Rules</span>
          <span class="text-text-muted">1 Registration = 1 Attendee</span>
          <span class="text-text-muted">1 Roll No. = 1 Active Pass</span>
          <span class="text-text-muted">Individual QR Verification</span>
        </div>
      </div>
    </div>

    <div class="max-w-7xl mx-auto mt-8 pt-4 border-t border-border-dark flex flex-col sm:flex-row items-center justify-between text-xs text-text-muted gap-2 pb-14 md:pb-0">
      <p>© 2026–2027 DHISHAN Secretariat, Government College Of Engineering, Karad. All rights reserved.</p>
      <p class="font-mono text-[11px]">Web Domain Head — <span class="text-accent-gold font-semibold">Aryan Kalekar</span> (<a href="tel:+919860171767" class="text-accent-gold hover:underline">+91 98601 71767</a>) • Aavishkar'27</p>
    </div>
  </footer>

  <!-- MOBILE BOTTOM FIXED APP NAVIGATION -->
  <nav class="fixed bottom-0 inset-x-0 z-40 pb-safe bg-[#08090C]/95 backdrop-blur-xl border-t border-border-dark/80 md:hidden">
    <div class="flex justify-around items-center h-14 px-2">
      <a class="flex flex-col items-center justify-center gap-0.5 min-w-[56px] h-12 text-text-muted hover:text-accent-gold transition-colors" href="<?= e(url_for('/')) ?>">
        <span class="material-symbols-outlined text-[20px]">home</span>
        <span class="text-[10px] font-headline">Home</span>
      </a>
      <a class="flex flex-col items-center justify-center gap-0.5 min-w-[56px] h-12 text-accent-gold transition-colors" href="<?= e(url_for('/register')) ?>">
        <span class="material-symbols-outlined text-[20px]">confirmation_number</span>
        <span class="text-[10px] font-headline font-semibold">Register</span>
      </a>
      <a class="flex flex-col items-center justify-center gap-0.5 min-w-[56px] h-12 text-text-muted hover:text-accent-gold transition-colors" href="<?= e(url_for('/dashboard')) ?>">
        <span class="material-symbols-outlined text-[20px]">badge</span>
        <span class="text-[10px] font-headline">My Pass</span>
      </a>
      <a class="flex flex-col items-center justify-center gap-0.5 min-w-[56px] h-12 text-text-muted hover:text-accent-gold transition-colors" href="<?= e(url_for('/verify')) ?>">
        <span class="material-symbols-outlined text-[20px]">verified</span>
        <span class="text-[10px] font-headline">Verify</span>
      </a>
    </div>
  </nav>

  <?php if (!empty(app_config('supabase_url', '')) && !empty(app_config('supabase_anon_key', ''))): ?>
  <script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2/dist/umd/supabase.min.js"></script>
  <?php endif; ?>
  <script src="<?= e(url_for('/assets/js/capacity-realtime.js')) ?>"></script>
</body>
</html>
