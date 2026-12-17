<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="flex-1 px-4 sm:px-6 pt-24 pb-24 bg-surface-dark-base">
  <div class="max-w-7xl mx-auto space-y-6">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-5 bg-surface-dark-alt border border-border-dark rounded">
      <div>
        <span class="text-xs font-bold text-accent-gold uppercase tracking-wider">Governance &amp; Security</span>
        <h1 class="font-headline font-bold text-2xl text-text-on-dark-heading mt-0.5">Audit Logs, Announcements &amp; Roles</h1>
      </div>
      <div class="flex flex-wrap gap-2 text-xs font-headline">
        <a href="<?= e(url_for('/admin')) ?>" class="px-3.5 py-2 rounded bg-surface-dark-base border border-border-dark text-text-on-dark-heading hover:border-accent-gold">Registrations</a>
        <a href="<?= e(url_for('/admin/roster')) ?>" class="px-3.5 py-2 rounded bg-surface-dark-base border border-border-dark text-text-on-dark-heading hover:border-accent-gold">Roster Verification</a>
        <a href="<?= e(url_for('/admin/audit')) ?>" class="px-3.5 py-2 rounded bg-accent-gold text-surface-dark-base font-bold">Audit &amp; Roles</a>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Publish Announcement -->
      <section class="p-5 bg-surface-dark-alt border border-border-dark rounded space-y-3">
        <h2 class="font-headline font-bold text-base text-text-on-dark-heading">Publish Event Announcement</h2>
        <form id="announcement-form" class="space-y-3 text-xs">
          <input type="text" id="ann-title" required placeholder="Announcement title" class="w-full px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-text-on-dark-heading">
          <textarea id="ann-body" rows="3" required placeholder="Message visible on Student Dashboard..." class="w-full px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-text-on-dark-heading"></textarea>
          <select id="ann-priority" class="px-3 py-2 bg-surface-dark-base border border-border-dark rounded text-text-on-dark-heading">
            <option value="normal">Normal</option>
            <option value="important">Important</option>
          </select>
          <button type="submit" class="px-4 py-2 bg-accent-gold text-surface-dark-base font-headline font-bold uppercase rounded">Publish Announcement</button>
        </form>
      </section>

      <!-- Super Admin Role Management -->
      <?php if (\App\Core\Auth::isSuperAdmin()): ?>
      <section class="p-5 bg-surface-dark-alt border border-accent-gold/40 rounded space-y-3">
        <h2 class="font-headline font-bold text-base text-accent-gold">Volunteer &amp; Staff Role Management (Super Admin)</h2>
        <p class="text-[11px] text-text-muted">Promote gate volunteers to <code>entry_coordinator</code> (QR scanner access only). Only Super Admins can delete records, change seat capacity, or manage roles.</p>
        <div class="max-h-64 overflow-y-auto space-y-2 text-xs">
          <?php
            $roleLabels = [
              'student' => 'student (Attendee)',
              'entry_coordinator' => 'entry_coordinator (Volunteer — Scanner Only)',
              'event_admin' => 'event_admin (Limited Admin)',
              'super_admin' => 'super_admin (Full Control)',
            ];
          ?>
          <?php foreach ($staff as $st): ?>
            <div class="p-2.5 bg-surface-dark-base border border-border-dark rounded flex items-center justify-between gap-2">
              <div class="min-w-0">
                <strong class="text-text-on-dark-heading block truncate"><?= e($st['full_name']) ?></strong>
                <span class="text-text-muted block truncate"><?= e($st['email']) ?></span>
              </div>
              <select onchange="updateUserRole('<?= e($st['id']) ?>', this.value)" class="px-2 py-1.5 bg-surface-card border border-border-dark rounded text-xs text-text-on-dark-heading">
                <?php foreach ($roleLabels as $r => $lbl): ?>
                  <option value="<?= e($r) ?>" <?= $st['role'] === $r ? 'selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>
    </div>

    <!-- Audit Logs -->
    <section class="p-5 bg-surface-dark-alt border border-border-dark rounded">
      <h2 class="font-headline font-bold text-base text-text-on-dark-heading mb-3">Administrative Audit Trail</h2>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
          <thead>
            <tr class="border-b border-border-dark text-[10px] uppercase text-text-muted">
              <th class="py-2 pr-3">Timestamp</th>
              <th class="py-2 pr-3">Admin</th>
              <th class="py-2 pr-3">Action</th>
              <th class="py-2 pr-3">Target</th>
              <th class="py-2">Metadata</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-dark/60">
            <?php if (empty($auditLogs)): ?>
              <tr><td colspan="5" class="py-5 text-center text-text-muted">No audit events recorded yet.</td></tr>
            <?php else: ?>
              <?php foreach ($auditLogs as $log): ?>
              <tr>
                <td class="py-2.5 pr-3 font-mono text-text-muted whitespace-nowrap"><?= e($log['created_at']) ?></td>
                <td class="py-2.5 pr-3"><?= e($log['admin_email'] ?? 'System') ?></td>
                <td class="py-2.5 pr-3 font-mono text-accent-gold font-bold"><?= e($log['action']) ?></td>
                <td class="py-2.5 pr-3 font-mono"><?= e($log['target_type'] . ':' . $log['target_id']) ?></td>
                <td class="py-2.5 font-mono text-[11px] text-text-muted break-all"><?= e(is_string($log['metadata']) ? $log['metadata'] : json_encode($log['metadata'])) ?></td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

  </div>
</main>

<script>
var base = window.DHISHAN_CONFIG.basePath || '';
document.getElementById('announcement-form').addEventListener('submit', async function (e) {
  e.preventDefault();
  var res = await fetch(base + '/api/admin/announcements', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken },
    body: JSON.stringify({
      event_id: window.DHISHAN_CONFIG.eventId,
      title: document.getElementById('ann-title').value,
      body: document.getElementById('ann-body').value,
      priority: document.getElementById('ann-priority').value
    })
  });
  if (res.ok) window.location.reload();
});

async function updateUserRole(userId, role) {
  var res = await fetch(base + '/api/admin/roles', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.DHISHAN_CONFIG.csrfToken },
    body: JSON.stringify({ user_id: userId, role: role })
  });
  var json = await res.json();
  if (!res.ok) alert(json.message || 'Role update failed');
}
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
