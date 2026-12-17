<?php require __DIR__ . '/../layouts/header.php'; ?>

  <!-- MAIN DHISHAN SHOWCASE -->
  <main class="flex-1 flex flex-col relative w-full pt-16 pb-16 md:pb-10 bg-surface-dark-base overflow-x-hidden">

    <!-- 1. HERO SECTION -->
    <section class="relative w-full px-5 py-12 md:py-16 flex flex-col items-start overflow-hidden bg-surface-dark-base border-b border-border-dark/60 tech-grid-bg">
      <div class="absolute -right-12 sm:right-4 md:right-10 lg:right-16 -top-6 sm:top-2 md:top-1/2 md:-translate-y-1/2 w-64 h-64 sm:w-80 sm:h-80 md:w-[440px] md:h-[440px] lg:w-[520px] lg:h-[520px] pointer-events-none opacity-25 sm:opacity-30 select-none flex items-center justify-center z-0">
        <div class="absolute w-3/4 h-3/4 bg-accent-gold/15 rounded-full blur-3xl"></div>
        <img alt="DHISHAN Logo Watermark" class="w-full h-full object-contain filter contrast-125" src="<?= e(url_for('/assets/images/dhishan-logo.png')) ?>">
      </div>

      <div class="relative z-10 max-w-5xl mx-auto w-full flex flex-col items-start">
        <div class="flex flex-wrap items-center gap-2 mb-3">
          <span class="px-2.5 py-1 bg-surface-dark-alt border border-border-dark rounded text-[10px] font-bold text-accent-gold uppercase tracking-wider">
            Government College Of Engineering, Karad
          </span>
          <span class="px-2.5 py-1 bg-surface-dark-alt border border-border-dark rounded text-[10px] font-bold text-text-on-dark-heading uppercase tracking-wider">
            TRACK 01 • SPEAKER SERIES
          </span>
          <span class="px-2.5 py-1 bg-surface-dark-alt border border-border-dark rounded text-[10px] font-bold text-accent-gold uppercase tracking-wider">
            09TH JANUARY, 2027
          </span>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1 bg-surface-dark-alt border border-border-dark rounded mb-4">
          <span class="w-2 h-2 rounded-full bg-accent-gold animate-pulse"></span>
          <span class="text-xs font-bold text-accent-gold uppercase tracking-wider">DHISHAN — KEYNOTE TALKS</span>
        </div>

        <h1 class="font-headline font-extrabold text-4xl sm:text-6xl tracking-tight text-text-on-dark-heading uppercase leading-none mt-1">
          <span class="text-transparent bg-clip-text bg-gradient-to-r from-white via-text-on-dark-heading to-accent-gold">DHISHAN '27</span>
        </h1>

        <p class="font-headline text-lg sm:text-2xl font-semibold text-accent-gold mt-3">
          Ideas Worth Listening To.
        </p>

        <p class="text-sm sm:text-base text-text-on-dark-body mt-2 max-w-2xl leading-relaxed">
          Where inspiring speakers, researchers, and innovators take the main stage at Aavishkar'27 to share fresh ideas in technology, science, entrepreneurship, and leadership.
        </p>

        <!-- Event Highlights Bar -->
        <div class="flex flex-wrap items-center gap-3 mt-6 py-2.5 px-4 bg-surface-dark-alt border border-border-dark rounded">
          <div class="flex items-center gap-1.5 text-xs text-text-on-dark-heading font-medium">
            <span class="material-symbols-outlined text-accent-gold text-[18px]">record_voice_over</span>
            <span>4 Inspiring Keynote Talks</span>
          </div>
          <span class="text-border-dark hidden sm:inline">•</span>
          <div class="flex items-center gap-1.5 text-xs text-text-on-dark-heading font-medium">
            <span class="material-symbols-outlined text-accent-gold text-[18px]">stadium</span>
            <span>Open Theatre, GCEK</span>
          </div>
          <span class="text-border-dark hidden sm:inline">•</span>
          <div class="flex items-center gap-1.5 text-xs text-text-on-dark-heading font-medium">
            <span class="material-symbols-outlined text-accent-gold text-[18px]">qr_code_2</span>
            <span>Individual Verified QR Pass</span>
          </div>
        </div>

        <!-- LIVE REAL-TIME CAPACITY PANEL -->
        <?php if ($event): ?>
        <div class="mt-6 w-full max-w-2xl p-4 sm:p-5 bg-surface-dark-alt border border-accent-gold/40 rounded" id="live-capacity-widget">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div class="flex items-center gap-2">
              <span class="w-2 h-2 rounded-full <?= $event['registration_status'] === 'open' ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400' ?>" id="cap-dot"></span>
              <span class="text-xs font-headline font-bold uppercase tracking-wider text-accent-gold">Live Auditorium Seat Capacity</span>
            </div>
            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider border <?= $event['registration_status'] === 'open' ? 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30' : 'bg-amber-500/10 text-amber-300 border-amber-500/30' ?>" id="cap-status">
              <?= e(strtoupper($event['registration_status'])) ?>
            </span>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-left">
            <div class="p-2.5 bg-surface-dark-base rounded border border-border-dark">
              <span class="text-[10px] text-text-muted uppercase font-bold block">Total Seats</span>
              <span class="font-headline font-bold text-lg text-text-on-dark-heading" data-cap="total"><?= (int)$event['total_capacity'] ?></span>
            </div>
            <div class="p-2.5 bg-surface-dark-base rounded border border-border-dark">
              <span class="text-[10px] text-text-muted uppercase font-bold block">Confirmed</span>
              <span class="font-headline font-bold text-lg text-accent-gold" data-cap="confirmed"><?= (int)$event['confirmed_attendees'] ?></span>
            </div>
            <div class="p-2.5 bg-surface-dark-base rounded border border-border-dark">
              <span class="text-[10px] text-text-muted uppercase font-bold block">Remaining</span>
              <span class="font-headline font-bold text-lg text-emerald-400" data-cap="remaining"><?= (int)$event['remaining_capacity'] ?></span>
            </div>
            <div class="p-2.5 bg-surface-dark-base rounded border border-border-dark">
              <span class="text-[10px] text-text-muted uppercase font-bold block">Occupancy</span>
              <span class="font-headline font-bold text-lg text-accent-silver" data-cap="occupancy"><?= e((string)$event['occupancy_percentage']) ?>%</span>
            </div>
          </div>

          <div class="mt-3 w-full h-2 bg-surface-dark-base rounded-full overflow-hidden border border-border-dark">
            <div class="h-full bg-accent-gold transition-all duration-500" data-cap-bar style="width: <?= min(100, (float)$event['occupancy_percentage']) ?>%"></div>
          </div>
          <p class="text-[11px] text-text-muted mt-2">
            1 registration = 1 attendee = 1 QR pass. One unique college roll number receives one active pass.
          </p>
        </div>
        <?php endif; ?>

        <div class="flex flex-col sm:flex-row w-full sm:w-auto gap-3 mt-7">
          <a href="<?= e(url_for($user ? '/register' : '/login?next=' . urlencode('/register'))) ?>" class="w-full sm:w-auto px-6 py-3.5 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded hover:brightness-110 active:scale-95 transition-all flex items-center justify-center gap-2 min-h-[44px]">
            <span class="material-symbols-outlined text-[18px]">confirmation_number</span>
            <span><?= $user ? 'REGISTER INDIVIDUAL PASS' : 'CREATE ACCOUNT / SIGN IN TO REGISTER' ?></span>
          </a>
          <?php if ($user): ?>
            <a href="<?= e(url_for('/dashboard')) ?>" class="w-full sm:w-auto px-6 py-3.5 bg-surface-dark-alt border border-accent-gold/50 hover:border-accent-gold text-accent-gold font-headline font-semibold text-xs uppercase tracking-wider rounded transition-all flex items-center justify-center gap-2 min-h-[44px]">
              <span class="material-symbols-outlined text-[18px]">badge</span>
              <span>MY DASHBOARD &amp; PASSES</span>
            </a>
          <?php endif; ?>
          <button class="w-full sm:w-auto px-6 py-3.5 bg-surface-dark-alt border border-border-dark hover:border-accent-gold text-text-on-dark-heading font-headline font-semibold text-xs uppercase tracking-wider rounded active:scale-95 transition-all flex items-center justify-center gap-2 min-h-[44px]" onclick="document.getElementById('speakers').scrollIntoView({behavior: 'smooth'})" type="button">
            <span>EXPLORE SPEAKERS</span>
            <span class="material-symbols-outlined text-[18px]">south</span>
          </button>
        </div>

        <div class="mt-8 pt-4 w-full flex flex-wrap items-center justify-between gap-2 text-xs text-text-muted border-t border-border-dark">
          <span class="flex items-center gap-1.5 text-text-on-dark-body">
            <span class="material-symbols-outlined text-[16px] text-accent-gold">account_balance</span>
            Government College Of Engineering, Karad (An Autonomous Institute of Govt. of Maharashtra)
          </span>
          <span class="text-accent-gold font-mono tracking-widest font-bold">ESTD. 1960</span>
        </div>
      </div>
    </section>

    <!-- 2. SECRETARIAT ANNOUNCEMENTS — STRICT RULES TO FOLLOW (PLACED AT TOP) -->
    <section class="w-full px-5 py-8 md:py-10 bg-surface-dark-alt border-b border-accent-gold/40" id="rules">
      <div class="max-w-5xl mx-auto">
        <div class="p-5 sm:p-6 bg-surface-dark-base border border-accent-gold/60 rounded shadow-xl">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b border-border-dark">
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-accent-gold text-[22px]">gavel</span>
              <div>
                <span class="text-[10px] font-bold text-accent-gold uppercase tracking-wider block">Mandatory Notice • Strict Rules To Follow</span>
                <h2 class="font-headline font-bold text-lg sm:text-xl text-text-on-dark-heading">Secretariat Announcements &amp; Entry Rules</h2>
              </div>
            </div>
            <span class="px-2.5 py-1 rounded bg-accent-gold/15 border border-accent-gold/40 text-accent-gold text-[10px] font-bold uppercase tracking-wider">Strict Compliance</span>
          </div>

          <ul class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs text-text-on-dark-body mb-4">
            <li class="p-3 bg-surface-dark-alt border border-border-dark rounded flex items-start gap-2.5">
              <span class="material-symbols-outlined text-accent-gold text-[18px] shrink-0 mt-0.5">person</span>
              <span><strong class="text-text-on-dark-heading">Individual Pass Only:</strong> Every student must register separately using their own details (1 registration = 1 attendee = 1 ticket). No group bookings.</span>
            </li>
            <li class="p-3 bg-surface-dark-alt border border-border-dark rounded flex items-start gap-2.5">
              <span class="material-symbols-outlined text-accent-gold text-[18px] shrink-0 mt-0.5">badge</span>
              <span><strong class="text-text-on-dark-heading">One Roll Number = One Pass:</strong> Duplicate college roll numbers are automatically rejected across all Google accounts.</span>
            </li>
            <li class="p-3 bg-surface-dark-alt border border-border-dark rounded flex items-start gap-2.5">
              <span class="material-symbols-outlined text-accent-gold text-[18px] shrink-0 mt-0.5">qr_code_scanner</span>
              <span><strong class="text-text-on-dark-heading">Gate Verification Required:</strong> Carry your individual QR pass (PNG or PDF) and valid college ID card to Open Theatre, GCEK. Each QR scans only once.</span>
            </li>
            <li class="p-3 bg-surface-dark-alt border border-border-dark rounded flex items-start gap-2.5">
              <span class="material-symbols-outlined text-accent-gold text-[18px] shrink-0 mt-0.5">verified_user</span>
              <span><strong class="text-text-on-dark-heading">Accurate Details Mandatory:</strong> Registrations are verified against official college records. Mismatched or fake entries may be revoked.</span>
            </li>
          </ul>

          <?php if (!empty($announcements)): ?>
          <div class="space-y-2.5 pt-3 border-t border-border-dark">
            <?php foreach ($announcements as $ann): ?>
              <div class="p-3.5 bg-surface-dark-alt border border-accent-gold/30 rounded">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-accent-gold text-[16px]">campaign</span>
                  <p class="font-headline font-semibold text-sm text-accent-gold"><?= e($ann['title']) ?></p>
                </div>
                <p class="text-xs text-text-on-dark-body mt-1 leading-relaxed"><?= e($ann['body']) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- 3. ABOUT DHISHAN SECTION -->
    <section class="w-full px-5 py-12 md:py-16 bg-surface-dark-base border-b border-border-dark/60">
      <div class="max-w-5xl mx-auto">
        <div class="flex items-center gap-2 mb-2">
          <span class="h-4 w-1 bg-accent-gold rounded"></span>
          <span class="text-xs font-bold text-accent-gold uppercase tracking-wider">About DHISHAN</span>
        </div>
        <h2 class="font-headline font-bold text-2xl sm:text-3xl text-text-on-dark-heading mb-4 tracking-tight">
          Where Ideas Meet Action
        </h2>
        <p class="text-sm sm:text-base text-text-on-dark-body leading-relaxed mb-8 max-w-3xl">
          Hosted by <strong class="text-text-on-dark-heading">Government College Of Engineering, Karad</strong>, DHISHAN is Aavishkar’s main keynote talk series. It brings students face-to-face with experienced leaders across technology, science, entrepreneurship, and communication.
        </p>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div class="p-5 bg-surface-dark-alt rounded border border-border-dark flex flex-col gap-2">
            <div class="p-2.5 bg-surface-dark-base rounded self-start text-accent-gold">
              <span class="material-symbols-outlined text-[24px]">psychology</span>
            </div>
            <h3 class="font-headline font-bold text-base text-text-on-dark-heading">Real-World Insights</h3>
            <p class="text-xs text-text-on-dark-body leading-relaxed">
              Learn directly from speakers who build products, lead teams, and solve practical industry challenges.
            </p>
          </div>

          <div class="p-5 bg-surface-dark-alt rounded border border-border-dark flex flex-col gap-2">
            <div class="p-2.5 bg-surface-dark-base rounded self-start text-accent-silver">
              <span class="material-symbols-outlined text-[24px]">hub</span>
            </div>
            <h3 class="font-headline font-bold text-base text-text-on-dark-heading">Diverse Perspectives</h3>
            <p class="text-xs text-text-on-dark-body leading-relaxed">
              Combining engineering skills with storytelling, startups, science communication, and creative thinking.
            </p>
          </div>

          <div class="p-5 bg-surface-dark-alt rounded border border-border-dark flex flex-col gap-2">
            <div class="p-2.5 bg-surface-dark-base rounded self-start text-accent-bronze">
              <span class="material-symbols-outlined text-[24px]">forum</span>
            </div>
            <h3 class="font-headline font-bold text-base text-text-on-dark-heading">Open Q&amp;A Sessions</h3>
            <p class="text-xs text-text-on-dark-body leading-relaxed">
              Ask questions directly to speakers and gain clear career and technical guidance.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- 4. DHISHAN'27 — SPEAKER LINEUP -->
    <section class="w-full px-5 py-12 md:py-16 bg-surface-dark-alt border-b border-border-dark/60" id="speakers">
      <div class="max-w-5xl mx-auto">
        <div class="flex flex-col gap-2 mb-8">
          <div class="flex items-center gap-2">
            <span class="h-4 w-1 bg-accent-gold rounded"></span>
            <span class="text-xs font-bold text-accent-gold uppercase tracking-wider">DHISHAN 2027 SPEAKERS</span>
          </div>
          <h2 class="font-headline font-bold text-2xl sm:text-3xl text-text-on-dark-heading">DHISHAN’27 Keynote Stage</h2>
          <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-surface-dark-base border border-border-dark rounded text-text-muted mt-1 self-start">
            <span class="material-symbols-outlined text-[16px] text-accent-gold">info</span>
            <span class="text-xs">Sample speaker schedule — official timings shared by the secretariat.</span>
          </div>
        </div>

        <div class="flex flex-col gap-6">
          <div class="relative p-6 bg-surface-dark-base rounded border border-accent-gold/40 flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="px-2.5 py-1 bg-accent-gold text-surface-dark-base font-headline font-bold text-[10px] uppercase tracking-wider rounded">
                OPENING KEYNOTE
              </span>
              <span class="text-xs text-text-muted font-mono flex items-center gap-1">
                <span class="material-symbols-outlined text-[15px] text-accent-gold">schedule</span>
                DHISHAN '27 FEATURED
              </span>
            </div>

            <div class="flex items-start gap-4">
              <div class="w-16 h-16 rounded bg-surface-dark-alt border border-accent-gold flex items-center justify-center font-headline font-bold text-accent-gold text-2xl shrink-0">
                AM
              </div>
              <div class="flex flex-col min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                  <span class="font-headline font-bold text-xl text-text-on-dark-heading">Aarav Mehta</span>
                  <span class="px-2 py-0.5 rounded bg-accent-gold/15 text-accent-gold text-[10px] font-bold tracking-wider uppercase border border-accent-gold/30">SPEAKER 01</span>
                </div>
                <span class="text-xs text-accent-gold font-medium mt-0.5">Technology &amp; AI Creator</span>
                <p class="text-xs text-text-muted mt-1">Builder of AI tools and automated software systems</p>
              </div>
            </div>

            <div class="bg-surface-dark-alt border border-border-dark p-3.5 rounded">
              <span class="text-[10px] text-accent-gold uppercase font-bold tracking-wider block mb-1">TALK TOPIC</span>
              <p class="font-headline font-semibold text-sm text-text-on-dark-heading">Building Practical AI &amp; Smart Systems</p>
            </div>

            <div class="flex items-center justify-between pt-2">
              <span class="text-xs text-text-muted">Draft Program Schedule</span>
              <button class="px-4 py-2.5 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded flex items-center gap-1.5 hover:brightness-110 transition-all min-h-[44px]" onclick="openSpeakerModal('Aarav Mehta', 'Technology & AI Creator', 'Building Practical AI & Smart Systems', 'A clear look at how modern AI assistants work, how students can build useful tools, and the engineering practices that make automation reliable.')" type="button">
                <span>Session Details</span>
                <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
              </button>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="p-5 bg-surface-dark-base rounded border border-border-dark hover:border-accent-gold/40 flex flex-col justify-between transition-colors">
              <div class="flex flex-col gap-3">
                <div class="flex items-center justify-between">
                  <div class="w-12 h-12 rounded bg-surface-dark-alt border border-accent-silver/40 flex items-center justify-center font-headline font-bold text-accent-silver text-base">MK</div>
                  <span class="px-2 py-0.5 bg-surface-dark-alt rounded text-[10px] font-bold text-text-muted tracking-wider">#02</span>
                </div>
                <div>
                  <h3 class="font-headline font-bold text-base text-text-on-dark-heading">Mira Kapoor</h3>
                  <p class="text-xs text-accent-silver mt-0.5">Lifestyle &amp; Entrepreneurship</p>
                </div>
                <div class="bg-surface-dark-alt p-2.5 rounded text-xs border border-border-dark">
                  <span class="text-[9px] text-text-muted font-bold uppercase block tracking-wider mb-0.5">TOPIC</span>
                  <p class="font-medium text-text-on-dark-heading">Zero to One: Building Scalable Digital Ventures</p>
                </div>
              </div>
              <button class="mt-4 w-full py-2.5 px-3 bg-surface-card hover:bg-surface-dark-alt border border-border-dark text-text-on-dark-heading text-xs font-headline font-bold uppercase rounded flex items-center justify-center gap-1 transition-colors min-h-[44px]" onclick="openSpeakerModal('Mira Kapoor', 'Lifestyle & Entrepreneurship Creator', 'Zero to One: Building Scalable Digital Ventures', 'How early-stage digital products grow from a simple idea to sustainable businesses with loyal users.')" type="button">
                <span>Details</span>
                <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
              </button>
            </div>

            <div class="p-5 bg-surface-dark-base rounded border border-border-dark hover:border-accent-gold/40 flex flex-col justify-between transition-colors">
              <div class="flex flex-col gap-3">
                <div class="flex items-center justify-between">
                  <div class="w-12 h-12 rounded bg-surface-dark-alt border border-accent-bronze/40 flex items-center justify-center font-headline font-bold text-accent-bronze text-base">RD</div>
                  <span class="px-2 py-0.5 bg-surface-dark-alt rounded text-[10px] font-bold text-text-muted tracking-wider">#03</span>
                </div>
                <div>
                  <h3 class="font-headline font-bold text-base text-text-on-dark-heading">Rohan Desai</h3>
                  <p class="text-xs text-accent-bronze mt-0.5">Science Communicator</p>
                </div>
                <div class="bg-surface-dark-alt p-2.5 rounded text-xs border border-border-dark">
                  <span class="text-[9px] text-text-muted font-bold uppercase block tracking-wider mb-0.5">TOPIC</span>
                  <p class="font-medium text-text-on-dark-heading">Making Deep Science Easy to Understand</p>
                </div>
              </div>
              <button class="mt-4 w-full py-2.5 px-3 bg-surface-card hover:bg-surface-dark-alt border border-border-dark text-text-on-dark-heading text-xs font-headline font-bold uppercase rounded flex items-center justify-center gap-1 transition-colors min-h-[44px]" onclick="openSpeakerModal('Rohan Desai', 'Science Communicator', 'Making Deep Science Easy to Understand', 'Turning complex physics and biotech research into clear, engaging stories that inspire young students.')" type="button">
                <span>Details</span>
                <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
              </button>
            </div>

            <div class="sm:col-span-2 p-5 bg-surface-dark-base rounded border border-border-dark hover:border-accent-gold/40 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-colors">
              <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded bg-surface-dark-alt border border-accent-gold/40 flex items-center justify-center font-headline font-bold text-accent-gold text-base shrink-0">KN</div>
                <div class="min-w-0">
                  <div class="flex items-center gap-2">
                    <h3 class="font-headline font-bold text-base text-text-on-dark-heading">Kiara Nair</h3>
                    <span class="px-2 py-0.5 bg-surface-dark-alt rounded text-[10px] font-bold text-text-muted tracking-wider">#04</span>
                  </div>
                  <p class="text-xs text-accent-gold mt-0.5">Digital Storyteller &amp; Public Speaker</p>
                  <p class="text-xs text-text-on-dark-body mt-1 font-medium">
                    <span class="text-text-muted text-[10px] font-bold uppercase">TOPIC:</span> Speaking with Clarity &amp; Impact
                  </p>
                </div>
              </div>
              <button class="py-2.5 px-4 bg-surface-card hover:bg-surface-dark-alt border border-border-dark text-text-on-dark-heading text-xs font-headline font-bold uppercase rounded flex items-center justify-center gap-1 transition-colors shrink-0 min-h-[44px]" onclick="openSpeakerModal('Kiara Nair', 'Digital Storyteller & Public Speaker', 'Speaking with Clarity & Impact', 'Practical tips on stage confidence, connecting with an audience, and sharing ideas that motivate people to act.')" type="button">
                <span>Details</span>
                <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 5. SEATING & ENTRY -->
    <section class="w-full px-5 py-12 bg-surface-dark-base border-b border-border-dark/60" id="protocol">
      <div class="max-w-5xl mx-auto p-6 sm:p-7 rounded bg-surface-dark-alt border border-border-dark flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="max-w-2xl">
          <span class="text-xs font-bold text-accent-gold uppercase tracking-wider">Track 01 • Seating &amp; Entry</span>
          <h2 class="font-headline font-bold text-xl sm:text-2xl text-text-on-dark-heading mt-1 mb-2">Individual Pass Issuance &amp; Entry</h2>
          <p class="text-xs sm:text-sm text-text-on-dark-body leading-relaxed">
            Every delegate pass is issued strictly on an individual basis (<strong class="text-text-on-dark-heading">1 Registration = 1 Attendee = 1 Ticket</strong>) and locked to your verified college roll number. Download your official PNG or PDF pass after confirmation and present the QR code at <strong class="text-text-on-dark-heading">Open Theatre, GCEK</strong> on <strong class="text-text-on-dark-heading">09th January 2027</strong>.
          </p>
        </div>
        <div class="flex flex-col sm:flex-row md:flex-col gap-2.5 shrink-0">
          <a href="<?= e(url_for('/register')) ?>" class="inline-flex items-center justify-center gap-2 px-5 py-3 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded hover:brightness-110 transition-all min-h-[44px]">
            <span>Proceed to Registration</span>
            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
          </a>
          <a href="<?= e(url_for('/verify')) ?>" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-surface-card hover:bg-surface-dark-base border border-border-dark text-text-on-dark-heading font-headline font-semibold text-xs uppercase tracking-wider rounded transition-colors min-h-[44px]">
            <span>Verify Pass Reference</span>
          </a>
        </div>
      </div>
    </section>

    <!-- 6. AAVISHKAR COMMITTEE & DHISHAN LEADERSHIP -->
    <section class="w-full px-5 py-12 md:py-16 bg-surface-dark-alt" id="leadership">
      <div class="max-w-5xl mx-auto space-y-10">

        <!-- Part A: Aavishkar'27 Central Committee -->
        <div>
          <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
            <div>
              <div class="flex items-center gap-2 mb-1">
                <span class="h-4 w-1 bg-accent-gold rounded"></span>
                <span class="text-xs font-bold text-accent-gold uppercase tracking-wider">Aavishkar'27 Central Leadership</span>
              </div>
              <h2 class="font-headline font-bold text-2xl sm:text-3xl text-text-on-dark-heading tracking-tight">Aavishkar Committee</h2>
            </div>
            <span class="text-xs text-text-muted">Government College Of Engineering, Karad</span>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Secretary -->
            <div class="p-5 rounded bg-surface-dark-base border border-accent-gold/40 flex flex-col justify-between">
              <div>
                <span class="px-2.5 py-0.5 rounded bg-accent-gold/15 text-accent-gold text-[10px] font-mono font-bold uppercase tracking-wider border border-accent-gold/30">Apex Lead</span>
                <h3 class="font-headline font-bold text-lg text-text-on-dark-heading mt-3">Aditya Butala</h3>
                <p class="text-xs text-accent-gold font-medium mt-0.5">Secretary • Aavishkar'27</p>
              </div>
              <div class="mt-4 pt-3 border-t border-border-dark/70 flex items-center justify-between">
                <span class="text-[11px] text-text-muted">Contact</span>
                <a href="tel:+917058616516" class="text-xs font-mono font-bold text-accent-gold hover:underline flex items-center gap-1">
                  <span class="material-symbols-outlined text-[14px]">call</span>
                  <span>+91 70586 16516</span>
                </a>
              </div>
            </div>

            <!-- Joint Secretary 1 -->
            <div class="p-5 rounded bg-surface-dark-base border border-border-dark flex flex-col justify-between">
              <div>
                <span class="px-2.5 py-0.5 rounded bg-surface-dark-alt text-accent-silver text-[10px] font-mono font-bold uppercase tracking-wider border border-border-dark">Joint Secretariat</span>
                <h3 class="font-headline font-bold text-lg text-text-on-dark-heading mt-3">Pratik Pachpute</h3>
                <p class="text-xs text-text-muted font-medium mt-0.5">Joint Secretary • Aavishkar'27</p>
              </div>
              <div class="mt-4 pt-3 border-t border-border-dark/70 flex items-center justify-between">
                <span class="text-[11px] text-text-muted">Contact</span>
                <a href="tel:+919607524675" class="text-xs font-mono font-bold text-accent-gold hover:underline flex items-center gap-1">
                  <span class="material-symbols-outlined text-[14px]">call</span>
                  <span>+91 96075 24675</span>
                </a>
              </div>
            </div>

            <!-- Joint Secretary 2 -->
            <div class="p-5 rounded bg-surface-dark-base border border-border-dark flex flex-col justify-between">
              <div>
                <span class="px-2.5 py-0.5 rounded bg-surface-dark-alt text-accent-silver text-[10px] font-mono font-bold uppercase tracking-wider border border-border-dark">Joint Secretariat</span>
                <h3 class="font-headline font-bold text-lg text-text-on-dark-heading mt-3">Janhavi Kamble</h3>
                <p class="text-xs text-text-muted font-medium mt-0.5">Joint Secretary • Aavishkar'27</p>
              </div>
              <div class="mt-4 pt-3 border-t border-border-dark/70 flex items-center justify-between">
                <span class="text-[11px] text-text-muted">Contact</span>
                <a href="tel:+918788748988" class="text-xs font-mono font-bold text-accent-gold hover:underline flex items-center gap-1">
                  <span class="material-symbols-outlined text-[14px]">call</span>
                  <span>+91 87887 48988</span>
                </a>
              </div>
            </div>
          </div>
        </div>

        <!-- Part B: Grand Event Heads & Domain Leadership -->
        <div>
          <div class="flex items-center gap-2 mb-5">
            <span class="h-4 w-1 bg-accent-gold rounded"></span>
            <span class="text-xs font-bold text-accent-gold uppercase tracking-wider">DHISHAN '27 • Event Heads &amp; Core Domain</span>
          </div>

          <div class="space-y-4">
            <!-- 1. Featured Grand Card: DHISHAN Head — Nikhil Patil -->
            <div class="relative p-6 sm:p-7 rounded bg-gradient-to-br from-[#08090C] via-[#10141E] to-[#1A150B] border border-accent-gold/70 shadow-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-5">
              <div class="flex items-start sm:items-center gap-4">
                <div class="w-14 h-14 rounded bg-surface-dark-alt border-2 border-accent-gold flex items-center justify-center text-accent-gold shrink-0">
                  <span class="material-symbols-outlined text-[28px]">workspace_premium</span>
                </div>
                <div>
                  <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded bg-accent-gold text-surface-dark-base text-[10px] font-headline font-bold uppercase tracking-wider">DHISHAN Head</span>
                    <span class="text-[11px] font-mono text-accent-gold-light uppercase tracking-wider">Track 01 • Overall Lead</span>
                  </div>
                  <h3 class="font-headline font-extrabold text-xl sm:text-2xl text-text-on-dark-heading tracking-tight">Nikhil Patil</h3>
                  <p class="text-xs text-text-on-dark-body mt-0.5">Event Coordination, Speaker Curation &amp; Delegate Operations • DHISHAN'27</p>
                </div>
              </div>
              <div class="flex flex-col sm:items-end justify-center pt-3 sm:pt-0 border-t sm:border-t-0 border-border-dark/60 shrink-0">
                <span class="text-[10px] text-text-muted uppercase tracking-wider font-mono mb-1">Direct Contact</span>
                <a href="tel:+919561727691" class="px-4 py-2.5 rounded bg-surface-dark-alt border border-accent-gold/50 hover:border-accent-gold text-sm font-mono font-bold text-accent-gold flex items-center gap-2 transition-colors min-h-[44px]">
                  <span class="material-symbols-outlined text-[16px]">call</span>
                  <span>+91 95617 27691</span>
                </a>
              </div>
            </div>

            <!-- 2. Web Domain Head & 3. Refreshment Head -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <!-- 2. Web Domain Head — Aryan Kalekar -->
              <div class="p-6 rounded bg-gradient-to-br from-[#08090C] to-[#131823] border border-accent-silver/45 flex flex-col justify-between gap-4">
                <div class="flex items-start gap-3.5">
                  <div class="w-12 h-12 rounded bg-surface-dark-alt border border-accent-silver/60 flex items-center justify-center text-accent-silver shrink-0">
                    <span class="material-symbols-outlined text-[24px]">terminal</span>
                  </div>
                  <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                      <span class="px-2.5 py-0.5 rounded bg-accent-silver/15 text-accent-silver text-[10px] font-headline font-bold uppercase tracking-wider border border-accent-silver/30">Web Domain Head</span>
                    </div>
                    <h3 class="font-headline font-bold text-lg sm:text-xl text-text-on-dark-heading">Aryan Kalekar</h3>
                    <p class="text-xs text-text-on-dark-body mt-0.5">Ticketing Architecture, QR Security &amp; Portal Systems • Aavishkar'27</p>
                  </div>
                </div>
                <div class="pt-3 border-t border-border-dark/70 flex items-center justify-between">
                  <span class="text-text-muted font-mono uppercase text-[10px]">Contact</span>
                  <a href="tel:+919860171767" class="text-xs font-mono font-bold text-accent-gold hover:underline flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[15px]">call</span>
                    <span>+91 98601 71767</span>
                  </a>
                </div>
              </div>

              <!-- 3. Refreshment Head — Ritesh Patil -->
              <div class="p-6 rounded bg-gradient-to-br from-[#08090C] to-[#17130E] border border-accent-bronze/60 flex flex-col justify-between gap-4">
                <div class="flex items-start gap-3.5">
                  <div class="w-12 h-12 rounded bg-surface-dark-alt border border-accent-gold/50 flex items-center justify-center text-accent-gold shrink-0">
                    <span class="material-symbols-outlined text-[24px]">local_cafe</span>
                  </div>
                  <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                      <span class="px-2.5 py-0.5 rounded bg-accent-bronze/20 text-accent-gold-light text-[10px] font-headline font-bold uppercase tracking-wider border border-accent-bronze/40">Refreshment Head</span>
                    </div>
                    <h3 class="font-headline font-bold text-lg sm:text-xl text-text-on-dark-heading">Ritesh Patil</h3>
                    <p class="text-xs text-text-on-dark-body mt-0.5">Guest Hospitality, Delegate Refreshments &amp; Venue Care • DHISHAN'27</p>
                  </div>
                </div>
                <div class="pt-3 border-t border-border-dark/70 flex items-center justify-between">
                  <span class="text-text-muted font-mono uppercase text-[10px]">Contact</span>
                  <a href="tel:+918657106462" class="text-xs font-mono font-bold text-accent-gold hover:underline flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[15px]">call</span>
                    <span>+91 86571 06462</span>
                  </a>
                </div>
              </div>
            </div>

          </div>
        </div>

      </div>
    </section>

  </main>

  <!-- MODAL: SPEAKER DETAIL MODAL -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm opacity-0 pointer-events-none transition-opacity duration-200" id="speaker-modal">
    <div class="bg-surface-dark-alt border border-border-dark w-full max-w-md p-6 rounded flex flex-col gap-4 text-left shadow-2xl">
      <div class="flex items-start justify-between">
        <div class="flex flex-col">
          <span class="text-[11px] font-bold text-accent-gold uppercase tracking-wider">Speaker Session</span>
          <h3 class="font-headline font-bold text-lg text-text-on-dark-heading mt-0.5" id="sm-name">Speaker Name</h3>
          <span class="text-xs text-text-muted" id="sm-title">Professional Title</span>
        </div>
        <button class="w-9 h-9 flex items-center justify-center text-text-muted hover:text-text-on-dark-heading" onclick="closeSpeakerModal()" type="button">
          <span class="material-symbols-outlined text-[20px]">close</span>
        </button>
      </div>
      <div class="bg-surface-dark-base p-3.5 rounded border border-border-dark">
        <span class="text-[10px] text-accent-gold uppercase font-bold tracking-wider block mb-1">Talk Topic</span>
        <p class="font-headline font-semibold text-sm text-text-on-dark-heading" id="sm-topic">Draft Topic Title</p>
      </div>
      <p class="text-xs text-text-on-dark-body leading-relaxed" id="sm-desc"></p>
      <button class="w-full py-2.5 bg-surface-card hover:bg-surface-dark-base border border-border-dark text-text-on-dark-heading font-headline font-semibold text-xs uppercase tracking-wider rounded min-h-[44px]" onclick="closeSpeakerModal()" type="button">
        Close Window
      </button>
    </div>
  </div>

  <script>
    function openSpeakerModal(name, title, topic, desc) {
      document.getElementById('sm-name').innerText = name;
      document.getElementById('sm-title').innerText = title;
      document.getElementById('sm-topic').innerText = topic;
      document.getElementById('sm-desc').innerText = desc;
      document.getElementById('speaker-modal').classList.remove('opacity-0', 'pointer-events-none');
    }
    function closeSpeakerModal() {
      document.getElementById('speaker-modal').classList.add('opacity-0', 'pointer-events-none');
    }
  </script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
