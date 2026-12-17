<?php
use App\Core\Auth;
use App\Core\CSRF;

$currentUser = $user ?? Auth::user();
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$base = base_path();
if ($base !== '' && strpos($currentUri, $base) === 0) {
    $currentUri = substr($currentUri, strlen($base)) ?: '/';
}
$supabaseUrl = app_config('supabase_url', '');
$supabaseAnon = app_config('supabase_anon_key', '');
$defaultEventId = app_config('default_event_id', '');
$pageTitle = $title ?? "DHISHAN '27 — Keynote Talk Series | Government College Of Engineering, Karad";
$pageDesc = $metaDescription ?? "Official Individual Registration & Digital Event Pass Portal for DHISHAN '27 (Aavishkar'27 Track 01) at Government College Of Engineering, Karad — 09th January 2027, Open Theatre, GCEK.";
$ogImageUrl = full_url('/assets/images/og-preview.png');
$canonicalUrl = full_url($currentUri);
?>
<!DOCTYPE html>
<html class="dark" lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($pageDesc) ?>">
  <meta name="theme-color" content="#08090C">
  <link rel="canonical" href="<?= e($canonicalUrl) ?>">

  <!-- Open Graph / WhatsApp / Instagram / LinkedIn / Discord Preview -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="DHISHAN '27 • Government College Of Engineering, Karad">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($pageDesc) ?>">
  <meta property="og:url" content="<?= e($canonicalUrl) ?>">
  <meta property="og:image" content="<?= e($ogImageUrl) ?>">
  <meta property="og:image:secure_url" content="<?= e($ogImageUrl) ?>">
  <meta property="og:image:type" content="image/png">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="DHISHAN '27 Official Event Pass & Keynote Talk Series — Government College Of Engineering, Karad">

  <!-- Twitter / X Large Card Preview -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= e($pageTitle) ?>">
  <meta name="twitter:description" content="<?= e($pageDesc) ?>">
  <meta name="twitter:image" content="<?= e($ogImageUrl) ?>">

  <link rel="icon" type="image/png" href="<?= e(url_for('/assets/images/dhishan-logo-alt.png')) ?>">
  <link rel="apple-touch-icon" href="<?= e(url_for('/assets/images/dhishan-logo-alt.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Inter:wght@300;400;500;600;700&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script>
    tailwind.config = {
      darkMode: "class",
      theme: {
        extend: {
          colors: {
            "surface-dark-base": "#08090C",
            "surface-dark-alt": "#171D29",
            "surface-card": "#171A23",
            "surface-light": "#F5F4F0",
            "accent-gold": "#C6A45B",
            "accent-gold-light": "#E5C884",
            "accent-silver": "#B7BEC8",
            "accent-bronze": "#9B6947",
            "text-on-dark-heading": "#FFFFFF",
            "text-on-dark-body": "#B9BEC9",
            "text-muted": "#7E8594",
            "border-dark": "#343943"
          },
          fontFamily: {
            headline: ["Poppins", "sans-serif"],
            display: ["Cinzel", "serif"],
            body: ["Inter", "sans-serif"]
          }
        }
      }
    };
  </script>
  <link rel="stylesheet" href="<?= e(url_for('/assets/css/dhishan.css')) ?>">
  <script>
    window.DHISHAN_CONFIG = {
      basePath: <?= json_encode(base_path()) ?>,
      csrfToken: <?= json_encode(CSRF::token()) ?>,
      eventId: <?= json_encode($defaultEventId) ?>,
      supabaseUrl: <?= json_encode($supabaseUrl) ?>,
      supabaseAnonKey: <?= json_encode($supabaseAnon) ?>
    };
  </script>
</head>
<body class="bg-surface-dark-base text-text-on-dark-body min-h-screen flex flex-col antialiased selection:bg-accent-gold selection:text-surface-dark-base">

  <!-- GLOBAL FIXED HEADER -->
  <header class="fixed top-0 w-full z-50 bg-[#08090C]/95 backdrop-blur-xl border-b border-border-dark/80 pt-safe">
    <div class="max-w-7xl mx-auto h-16 px-4 sm:px-6 flex items-center justify-between gap-3">
      <a href="<?= e(url_for('/')) ?>" class="flex items-center gap-3 min-w-0 group">
        <img alt="DHISHAN Logo" class="h-10 w-auto object-contain transition-transform group-hover:scale-105" src="<?= e(url_for('/assets/images/dhishan-logo.png')) ?>">
        <div class="flex flex-col min-w-0">
          <span class="font-headline font-bold text-base text-text-on-dark-heading tracking-tight leading-none truncate">DHISHAN '27</span>
          <span class="text-[10px] text-accent-gold font-medium uppercase tracking-wider leading-none mt-1 truncate">Government College Of Engineering, Karad</span>
        </div>
      </a>

      <!-- Desktop Navigation -->
      <nav class="hidden md:flex items-center gap-1 lg:gap-1.5">
        <a href="<?= e(url_for('/')) ?>" class="px-3 py-1.5 rounded text-sm font-headline font-medium <?= $currentUri === '/' ? 'text-accent-gold bg-surface-dark-alt border border-accent-gold/40' : 'text-text-on-dark-heading hover:text-accent-gold hover:bg-surface-card' ?> transition-colors">Home</a>
        <a href="<?= e(url_for('/register')) ?>" class="px-3 py-1.5 rounded text-sm font-headline font-medium <?= $currentUri === '/register' ? 'text-accent-gold bg-surface-dark-alt border border-accent-gold/40' : 'text-text-on-dark-heading hover:text-accent-gold hover:bg-surface-card' ?> transition-colors">Register</a>
        <a href="<?= e(url_for('/verify')) ?>" class="px-3 py-1.5 rounded text-sm font-headline font-medium <?= $currentUri === '/verify' ? 'text-accent-gold bg-surface-dark-alt border border-accent-gold/40' : 'text-text-on-dark-heading hover:text-accent-gold hover:bg-surface-card' ?> transition-colors">Verify Pass</a>
        <?php if ($currentUser): ?>
          <a href="<?= e(url_for('/dashboard')) ?>" class="px-3 py-1.5 rounded text-sm font-headline font-medium <?= strpos($currentUri, '/dashboard') === 0 ? 'text-accent-gold bg-surface-dark-alt border border-accent-gold/40' : 'text-text-on-dark-heading hover:text-accent-gold hover:bg-surface-card' ?> transition-colors">My Passes</a>
          <?php if (in_array($currentUser['role'], ['super_admin', 'event_admin', 'entry_coordinator'], true)): ?>
            <a href="<?= e(url_for('/scanner')) ?>" class="px-3 py-1.5 rounded text-sm font-headline font-medium <?= strpos($currentUri, '/scanner') === 0 ? 'text-accent-gold bg-surface-dark-alt border border-accent-gold/40' : 'text-accent-silver hover:text-accent-gold hover:bg-surface-card' ?> transition-colors">QR Scanner</a>
          <?php endif; ?>
          <?php if (Auth::isAdminManager()): ?>
            <a href="<?= e(url_for('/admin')) ?>" class="px-3 py-1.5 rounded text-sm font-headline font-medium <?= strpos($currentUri, '/admin') === 0 ? 'text-accent-gold bg-surface-dark-alt border border-accent-gold/40' : 'text-accent-gold-light hover:bg-surface-card' ?> transition-colors">Admin</a>
          <?php endif; ?>
          <a href="<?= e(url_for('/logout')) ?>" class="ml-2 px-3.5 py-1.5 rounded text-xs font-headline font-semibold uppercase tracking-wider border border-border-dark text-text-on-dark-body hover:border-accent-gold hover:text-accent-gold transition-colors">Sign Out</a>
        <?php else: ?>
          <a href="<?= e(url_for('/login')) ?>" class="ml-2 px-4 py-2 rounded text-xs font-headline font-bold uppercase tracking-wider bg-accent-gold text-surface-dark-base hover:brightness-110 transition-all">Sign In / Register</a>
        <?php endif; ?>
      </nav>

      <!-- Mobile Hamburger Button -->
      <div class="flex items-center md:hidden">
        <button aria-label="Open Navigation Menu" class="w-11 h-11 flex items-center justify-center text-text-on-dark-heading hover:text-accent-gold transition-colors" onclick="document.getElementById('mobile-drawer').classList.remove('translate-x-full');document.getElementById('drawer-backdrop').classList.remove('opacity-0','pointer-events-none');" type="button">
          <span class="material-symbols-outlined text-[26px]">menu</span>
        </button>
      </div>
    </div>
  </header>

  <!-- MOBILE NAVIGATION DRAWER & BACKDROP -->
  <div class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm opacity-0 pointer-events-none transition-opacity duration-300" id="drawer-backdrop" onclick="document.getElementById('mobile-drawer').classList.add('translate-x-full');this.classList.add('opacity-0','pointer-events-none');"></div>
  <aside class="fixed top-0 right-0 bottom-0 z-50 w-4/5 max-w-sm bg-surface-dark-alt transform translate-x-full transition-transform duration-300 ease-in-out flex flex-col justify-between pt-safe pb-safe border-l border-border-dark" id="mobile-drawer">
    <div class="p-5 flex flex-col gap-5 overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-border-dark/70">
        <div class="flex items-center gap-2.5">
          <img alt="DHISHAN Logo" class="h-8 w-auto object-contain" src="<?= e(url_for('/assets/images/dhishan-logo.png')) ?>">
          <span class="font-headline font-bold text-base text-text-on-dark-heading">DHISHAN '27</span>
        </div>
        <button aria-label="Close Navigation Menu" class="w-10 h-10 flex items-center justify-center text-text-on-dark-body hover:text-accent-gold transition-colors" onclick="document.getElementById('mobile-drawer').classList.add('translate-x-full');document.getElementById('drawer-backdrop').classList.add('opacity-0','pointer-events-none');" type="button">
          <span class="material-symbols-outlined text-[22px]">close</span>
        </button>
      </div>
      <nav class="flex flex-col gap-1.5">
        <a class="px-3.5 py-2.5 rounded font-headline font-medium text-sm text-text-on-dark-heading hover:text-accent-gold hover:bg-surface-card" href="<?= e(url_for('/')) ?>">Home</a>
        <a class="px-3.5 py-2.5 rounded font-headline font-medium text-sm text-text-on-dark-heading hover:text-accent-gold hover:bg-surface-card" href="<?= e(url_for('/register')) ?>">Individual Registration</a>
        <a class="px-3.5 py-2.5 rounded font-headline font-medium text-sm text-text-on-dark-heading hover:text-accent-gold hover:bg-surface-card" href="<?= e(url_for('/verify')) ?>">Verify Pass</a>
        <?php if ($currentUser): ?>
          <a class="px-3.5 py-2.5 rounded font-headline font-medium text-sm text-accent-gold bg-surface-card border-l-2 border-accent-gold" href="<?= e(url_for('/dashboard')) ?>">Student Dashboard &amp; Passes</a>
          <?php if (in_array($currentUser['role'], ['super_admin', 'event_admin', 'entry_coordinator'], true)): ?>
            <a class="px-3.5 py-2.5 rounded font-headline font-medium text-sm text-text-on-dark-heading hover:text-accent-gold hover:bg-surface-card" href="<?= e(url_for('/scanner')) ?>">Gate QR Scanner</a>
          <?php endif; ?>
          <?php if (Auth::isAdminManager()): ?>
            <a class="px-3.5 py-2.5 rounded font-headline font-medium text-sm text-accent-gold-light hover:bg-surface-card" href="<?= e(url_for('/admin')) ?>">Admin Console</a>
            <a class="px-3.5 py-2.5 rounded font-headline font-medium text-sm text-text-on-dark-heading hover:text-accent-gold hover:bg-surface-card" href="<?= e(url_for('/admin/roster')) ?>">Student Verification Roster</a>
            <a class="px-3.5 py-2.5 rounded font-headline font-medium text-sm text-text-on-dark-heading hover:text-accent-gold hover:bg-surface-card" href="<?= e(url_for('/admin/audit')) ?>">Audit Logs</a>
          <?php endif; ?>
          <a class="px-3.5 py-2.5 rounded font-headline font-medium text-sm text-red-400 hover:bg-surface-card mt-2" href="<?= e(url_for('/logout')) ?>">Sign Out (<?= e($currentUser['email']) ?>)</a>
        <?php else: ?>
          <a class="px-3.5 py-3 rounded font-headline font-bold text-sm text-surface-dark-base bg-accent-gold text-center mt-2" href="<?= e(url_for('/login')) ?>">Sign In / Create Account</a>
        <?php endif; ?>
      </nav>
    </div>
    <div class="p-5 bg-surface-dark-base border-t border-border-dark/60">
      <p class="text-[11px] font-bold text-accent-gold uppercase tracking-wider">Government College Of Engineering, Karad</p>
      <p class="text-[11px] text-text-muted mt-0.5">(An Autonomous Institute of Govt. of Maharashtra)</p>
    </div>
  </aside>
