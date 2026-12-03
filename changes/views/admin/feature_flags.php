<?php require __DIR__ . '/../layouts/admin_header.php';

$flagsByKey = [];
foreach ($flags as $f) {
    $flagsByKey[$f['flag_key']] = $f;
}

$publicSections = $publicSections ?? \App\Core\SectionGate::getPublicSections();
$comingSoonSettings = $comingSoonSettings ?? [];

$activeCount = count(array_filter($flags, fn($f) => !empty($f['is_enabled'])));
$disabledCount = count($flags) - $activeCount;
$liveSectionsCount = 0;
foreach ($publicSections as $sk => $sm) {
    $isLive = isset($flagsByKey[$sk]) ? !empty($flagsByKey[$sk]['is_enabled']) : !empty($sm['default_enabled']);
    if ($isLive) $liveSectionsCount++;
}
?>

<style>
  .ff-card {
    background: var(--admin-card-bg);
    border: 1px solid var(--admin-border-subtle);
    border-radius: 14px;
    padding: 1.25rem;
    transition: border-color 0.2s ease, transform 0.2s ease;
  }
  .ff-card.is-online {
    border-color: rgba(16, 185, 129, 0.38);
  }
  .ff-card.is-disabled {
    border-color: rgba(239, 68, 68, 0.28);
  }
  .ff-title {
    font-family: 'Outfit', sans-serif;
    font-weight: 800;
    color: var(--admin-text-main);
    margin: 0;
  }
  .ff-muted {
    color: var(--admin-text-muted);
    font-size: 0.82rem;
  }
  .ff-section-banner {
    background: var(--admin-card-bg);
    border: 1px solid var(--admin-border-subtle);
    border-radius: 16px;
    padding: 1.5rem;
    margin-bottom: 1.75rem;
  }
  .ff-preset-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1rem;
    padding-bottom: 1.25rem;
    margin-bottom: 1.25rem;
    border-bottom: 1px solid var(--admin-border-subtle);
  }
  .ff-section-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr));
    gap: 1rem;
  }
  .ff-sec-card {
    background: var(--admin-bg-surface);
    border: 1px solid var(--admin-border-subtle);
    border-radius: 12px;
    padding: 1.1rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 0.85rem;
    transition: border-color 0.2s ease;
  }
  .ff-sec-card.is-online {
    border-color: rgba(16, 185, 129, 0.45);
  }
  .ff-sec-card.is-disabled {
    border-color: rgba(245, 158, 11, 0.3);
  }
  .ff-search-input {
    width: 100%;
    background: var(--admin-bg-surface);
    border: 1px solid var(--admin-border-subtle);
    border-radius: 8px;
    padding: 0.45rem 0.75rem 0.45rem 2.1rem;
    color: var(--admin-text-main);
    font-size: 0.84rem;
  }
  .ts-toggle-switch {
    position: relative;
    display: inline-block;
    width: 46px;
    height: 24px;
    margin: 0;
    cursor: pointer;
    flex-shrink: 0;
  }
  .ts-toggle-switch input {
    opacity: 0;
    width: 0;
    height: 0;
    position: absolute;
  }
  .ts-toggle-slider {
    position: absolute;
    cursor: pointer;
    inset: 0;
    background-color: #475569;
    transition: background-color 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.25s ease;
    border-radius: 9999px;
  }
  .ts-toggle-slider::before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: #ffffff;
    transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    border-radius: 50%;
    box-shadow: 0 1px 3px rgba(0,0,0,0.35);
  }
  .ts-toggle-switch input:checked + .ts-toggle-slider {
    background-color: #10b981;
    box-shadow: 0 0 12px rgba(16, 185, 129, 0.4);
  }
  .ts-toggle-switch input:checked + .ts-toggle-slider::before {
    transform: translateX(22px);
  }
  .ff-cs-form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
  }
</style>

<div class="admin-content-inner">
  <!-- Topbar -->
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.75rem;">
    <div>
      <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.3rem; flex-wrap: wrap;">
        <span class="ts-badge ts-badge-pink">PUBLIC LAUNCH CONTROL &amp; FEATURE FLAGS</span>
        <span class="ff-muted">Enable/Disable Public Sections &amp; Platform Capabilities Live</span>
      </div>
      <h1 class="ff-title" style="font-size: 1.65rem;">Public Sections &amp; Feature Flags</h1>
    </div>

    <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
      <a href="<?= url('/prompts') ?>" target="_blank" class="ts-btn ts-btn-outline ts-btn-sm">
        <i data-lucide="external-link"></i> Open Prompts
      </a>
      <a href="<?= url('/?preview_coming_soon=1') ?>" target="_blank" class="ts-btn ts-btn-outline ts-btn-sm">
        <i data-lucide="eye"></i> Preview Coming Soon
      </a>
      <button type="submit" form="flagsForm" class="ts-btn ts-btn-primary ts-btn-sm">
        <i data-lucide="save"></i> Save All Flags
      </button>
    </div>
  </div>

  <!-- Telemetry Overview HUD -->
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.75rem;">
    <div class="ff-card is-online" style="display: flex; align-items: center; gap: 0.9rem;">
      <div style="width: 44px; height: 44px; border-radius: 10px; background: rgba(16,185,129,0.14); display: flex; align-items: center; justify-content: center; color: #10b981;">
        <i data-lucide="globe" style="width: 22px; height: 22px;"></i>
      </div>
      <div>
        <div style="font-size: 1.35rem; font-weight: 800; color: #10b981;" id="stat-live-sections"><?= $liveSectionsCount ?> / <?= count($publicSections) ?></div>
        <div class="ff-muted" style="text-transform: uppercase; font-weight: 700; font-size: 0.72rem;">Live Public Sections</div>
      </div>
    </div>

    <div class="ff-card" style="display: flex; align-items: center; gap: 0.9rem;">
      <div style="width: 44px; height: 44px; border-radius: 10px; background: rgba(56,189,248,0.14); display: flex; align-items: center; justify-content: center; color: #38bdf8;">
        <i data-lucide="check-circle-2" style="width: 22px; height: 22px;"></i>
      </div>
      <div>
        <div style="font-size: 1.35rem; font-weight: 800; color: #38bdf8;" id="stat-active-count"><?= $activeCount ?></div>
        <div class="ff-muted" style="text-transform: uppercase; font-weight: 700; font-size: 0.72rem;">Total Enabled Flags</div>
      </div>
    </div>

    <div class="ff-card is-disabled" style="display: flex; align-items: center; gap: 0.9rem;">
      <div style="width: 44px; height: 44px; border-radius: 10px; background: rgba(245,158,11,0.14); display: flex; align-items: center; justify-content: center; color: #f59e0b;">
        <i data-lucide="clock" style="width: 22px; height: 22px;"></i>
      </div>
      <div>
        <div style="font-size: 1.35rem; font-weight: 800; color: #f59e0b;" id="stat-disabled-count"><?= $disabledCount ?></div>
        <div class="ff-muted" style="text-transform: uppercase; font-weight: 700; font-size: 0.72rem;">Coming Soon / Disabled</div>
      </div>
    </div>
  </div>

  <!-- ========================================================================= -->
  <!-- PUBLIC SECTIONS LAUNCH CONTROL CENTER -->
  <!-- ========================================================================= -->
  <div class="ff-section-banner">
    <div class="ff-preset-bar">
      <div>
        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
          <span class="ts-badge ts-badge-green">PUBLIC VISIBILITY ENGINE</span>
        </div>
        <h2 class="ff-title" style="font-size: 1.25rem;">🌐 Public Sections Launch Control</h2>
        <p class="ff-muted" style="margin: 0.25rem 0 0 0;">
          Disabled sections automatically show the branded <strong>Coming Soon</strong> screen with a <strong>Go to Prompts</strong> CTA button. Toggle any section live anytime!
        </p>
      </div>

      <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
        <form action="<?= url('/admin/feature-flags/preset') ?>" method="POST" style="margin: 0;" onsubmit="return confirm('Activate Prompts-Only Mode? Prompts Library will stay LIVE and all other public sections will show Coming Soon.');">
          <input type="hidden" name="preset" value="prompts_only">
          <button type="submit" class="ts-btn ts-btn-primary ts-btn-sm">
            🎯 Prompts-Only Mode (Others Coming Soon)
          </button>
        </form>
        <form action="<?= url('/admin/feature-flags/preset') ?>" method="POST" style="margin: 0;" onsubmit="return confirm('Enable ALL public sections across the site?');">
          <input type="hidden" name="preset" value="enable_all">
          <button type="submit" class="ts-btn ts-btn-outline ts-btn-sm">
            🚀 Launch All Public Sections
          </button>
        </form>
      </div>
    </div>

    <div class="ff-section-grid">
      <?php foreach ($publicSections as $secKey => $secMeta):
        $secEnabled = isset($flagsByKey[$secKey]) ? !empty($flagsByKey[$secKey]['is_enabled']) : !empty($secMeta['default_enabled']);
      ?>
        <div class="ff-sec-card <?= $secEnabled ? 'is-online' : 'is-disabled' ?>" id="sec-card-<?= htmlspecialchars($secKey) ?>">
          <div>
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.55rem;">
              <div style="display: inline-flex; align-items: center; gap: 0.45rem;">
                <i data-lucide="<?= htmlspecialchars($secMeta['icon']) ?>" style="width: 17px; height: 17px; color: <?= htmlspecialchars($secMeta['accent']) ?>;"></i>
                <strong style="color: var(--admin-text-main); font-size: 0.94rem;"><?= htmlspecialchars($secMeta['title']) ?></strong>
              </div>
              <span class="ts-badge <?= $secEnabled ? 'ts-badge-green' : 'ts-badge-amber' ?>" id="sec-badge-<?= htmlspecialchars($secKey) ?>" style="font-size: 0.64rem; font-weight: 800;">
                <?= $secEnabled ? 'LIVE' : 'COMING SOON' ?>
              </span>
            </div>
            <p class="ff-muted" style="margin: 0; line-height: 1.45;"><?= htmlspecialchars($secMeta['description']) ?></p>
          </div>

          <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 0.7rem; border-top: 1px solid var(--admin-border-subtle); gap: 0.5rem;">
            <div style="display: flex; align-items: center; gap: 0.6rem;">
              <a href="<?= url($secMeta['preview_url']) ?>" target="_blank" class="ff-muted" style="text-decoration: none; font-family: var(--admin-font-mono); font-size: 0.74rem; color: #38bdf8;">
                <?= htmlspecialchars($secMeta['preview_url']) ?> ↗
              </a>
            </div>
            <label class="ts-toggle-switch" title="Toggle <?= htmlspecialchars($secMeta['title']) ?>">
              <input type="checkbox"
                     data-section-toggle="1"
                     id="sec-toggle-<?= htmlspecialchars($secKey) ?>"
                     <?= $secEnabled ? 'checked' : '' ?>
                     onchange="handleFlagToggle('<?= htmlspecialchars($secKey) ?>', this)">
              <span class="ts-toggle-slider"></span>
            </label>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Coming Soon Customization Settings -->
  <div class="ff-section-banner">
    <h3 class="ff-title" style="font-size: 1.1rem; margin-bottom: 0.3rem;">🎨 Coming Soon Screen Customization</h3>
    <p class="ff-muted" style="margin: 0 0 1.15rem 0;">Customize the message and badge visitors see on disabled public sections.</p>

    <form action="<?= url('/admin/feature-flags/coming-soon-settings') ?>" method="POST">
      <div class="ff-cs-form-grid">
        <div>
          <label class="admin-modal-label">Default Headline</label>
          <input type="text" name="coming_soon_headline" value="<?= htmlspecialchars($comingSoonSettings['coming_soon_headline'] ?? 'This Section Is Launching Soon') ?>" class="admin-modal-input">
        </div>
        <div>
          <label class="admin-modal-label">Status / ETA Pill Text</label>
          <input type="text" name="coming_soon_eta" value="<?= htmlspecialchars($comingSoonSettings['coming_soon_eta'] ?? 'Rolling Out Soon') ?>" class="admin-modal-input" placeholder="e.g. Launching Q1 2026 or Rolling Out Soon">
        </div>
      </div>

      <div style="margin-bottom: 1rem;">
        <label class="admin-modal-label">Coming Soon Message</label>
        <textarea name="coming_soon_message" rows="2" class="admin-modal-textarea"><?= htmlspecialchars($comingSoonSettings['coming_soon_message'] ?? '') ?></textarea>
      </div>

      <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <label style="display: inline-flex; align-items: center; gap: 0.55rem; cursor: pointer; font-size: 0.85rem; color: var(--admin-text-main);">
          <input type="checkbox" name="coming_soon_show_nav_badges" value="1" <?= ($comingSoonSettings['coming_soon_show_nav_badges'] ?? '1') !== '0' ? 'checked' : '' ?> style="width: 17px; height: 17px; accent-color: #10b981;">
          <span>Show disabled sections in top navbar with a subtle <strong>SOON</strong> badge (uncheck to hide them from navbar)</span>
        </label>

        <button type="submit" class="ts-btn ts-btn-primary ts-btn-sm">
          <i data-lucide="save"></i> Save Coming Soon Settings
        </button>
      </div>
    </form>
  </div>

  <!-- ========================================================================= -->
  <!-- ALL PLATFORM FEATURE FLAGS MATRIX -->
  <!-- ========================================================================= -->
  <div class="ff-section-banner">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
      <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
        <button type="button" onclick="filterFlagCategory('all')" id="fcat-btn-all" class="ts-btn ts-btn-sm ts-btn-primary" style="font-size: 0.75rem; border-radius: 9999px;">
          All (<?= count($flags) ?>)
        </button>
        <button type="button" onclick="filterFlagCategory('modules')" id="fcat-btn-modules" class="ts-btn ts-btn-sm ts-btn-outline" style="font-size: 0.75rem; border-radius: 9999px;">
          🌐 Public Sections
        </button>
        <button type="button" onclick="filterFlagCategory('community')" id="fcat-btn-community" class="ts-btn ts-btn-sm ts-btn-outline" style="font-size: 0.75rem; border-radius: 9999px;">
          👥 Community
        </button>
        <button type="button" onclick="filterFlagCategory('ux')" id="fcat-btn-ux" class="ts-btn ts-btn-sm ts-btn-outline" style="font-size: 0.75rem; border-radius: 9999px;">
          ✨ UX &amp; Theme
        </button>
        <button type="button" onclick="filterFlagCategory('integrations')" id="fcat-btn-integrations" class="ts-btn ts-btn-sm ts-btn-outline" style="font-size: 0.75rem; border-radius: 9999px;">
          🔌 Integrations
        </button>
        <button type="button" onclick="filterFlagCategory('security')" id="fcat-btn-security" class="ts-btn ts-btn-sm ts-btn-outline" style="font-size: 0.75rem; border-radius: 9999px;">
          🛡️ Security
        </button>
        <button type="button" onclick="filterFlagCategory('seo')" id="fcat-btn-seo" class="ts-btn ts-btn-sm ts-btn-outline" style="font-size: 0.75rem; border-radius: 9999px;">
          📡 SEO &amp; Feeds
        </button>
      </div>

      <div style="position: relative; width: 260px;">
        <input type="text" id="flagSearchInput" oninput="searchFlags()" placeholder="Search flags &amp; keys..." class="ff-search-input">
        <i data-lucide="search" style="position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); width: 14px; height: 14px; color: var(--admin-text-muted);"></i>
      </div>
    </div>

    <form action="<?= url('/admin/feature-flags/save') ?>" method="POST" id="flagsForm">
      <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 330px), 1fr)); gap: 1.15rem;" id="flagsGrid">
        <?php foreach ($flags as $flag):
          $isEnabled = !empty($flag['is_enabled']);
        ?>
          <div class="ff-card flag-item-card <?= $isEnabled ? 'is-online' : 'is-disabled' ?>"
               id="flag-card-<?= htmlspecialchars($flag['flag_key']) ?>"
               data-category="<?= htmlspecialchars($flag['category']) ?>"
               data-search="<?= htmlspecialchars(strtolower($flag['name'] . ' ' . $flag['flag_key'] . ' ' . ($flag['description'] ?? ''))) ?>"
               style="display: flex; flex-direction: column; justify-content: space-between;">
            <div>
              <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                <span class="ts-badge flag-status-badge <?= $isEnabled ? 'ts-badge-green' : 'ts-badge-pink' ?>"
                      id="badge-status-<?= htmlspecialchars($flag['flag_key']) ?>"
                      style="font-size: 0.65rem; text-transform: uppercase;">
                  <?= $isEnabled ? 'ONLINE' : 'DISABLED' ?>
                </span>
                <span class="ts-badge ts-badge-cyan" style="font-size: 0.65rem; font-family: monospace;">
                  <?= htmlspecialchars($flag['category']) ?>
                </span>
              </div>
              <h4 style="font-size: 1rem; color: var(--admin-text-main); margin: 0 0 0.35rem 0;"><?= htmlspecialchars($flag['name']) ?></h4>
              <p class="ff-muted" style="line-height: 1.45; margin: 0 0 0.75rem 0;"><?= htmlspecialchars($flag['description'] ?? '') ?></p>
              <div class="ff-muted" style="font-size: 0.72rem; font-family: var(--admin-font-mono);">
                Key: <code><?= htmlspecialchars($flag['flag_key']) ?></code>
              </div>
            </div>

            <div style="border-top: 1px solid var(--admin-border-subtle); padding-top: 0.85rem; margin-top: 0.9rem; display: flex; justify-content: space-between; align-items: center;">
              <span class="flag-status-label" id="label-status-<?= htmlspecialchars($flag['flag_key']) ?>" style="font-size: 0.8rem; color: <?= $isEnabled ? '#10b981' : '#f59e0b' ?>; font-weight: 700;">
                <?= $isEnabled ? 'Active on Public Site' : 'Coming Soon / Deactivated' ?>
              </span>

              <label class="ts-toggle-switch">
                <input type="checkbox"
                       name="<?= htmlspecialchars($flag['flag_key']) ?>"
                       value="1"
                       id="input-flag-<?= htmlspecialchars($flag['flag_key']) ?>"
                       <?= $isEnabled ? 'checked' : '' ?>
                       onchange="handleFlagToggle('<?= htmlspecialchars($flag['flag_key']) ?>', this)">
                <span class="ts-toggle-slider"></span>
              </label>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div style="margin-top: 1.75rem; border-top: 1px solid var(--admin-border-subtle); padding-top: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <span class="ff-muted">💡 Switches update live via AJAX immediately, or click Save All Flags to batch-sync.</span>
        <button type="submit" class="ts-btn ts-btn-primary">
          <i data-lucide="save"></i> Deploy Feature Flag Changes
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function syncFlagVisualState(flagKey, isChecked) {
  var card = document.getElementById('flag-card-' + flagKey);
  var badge = document.getElementById('badge-status-' + flagKey);
  var label = document.getElementById('label-status-' + flagKey);
  var gridCheckbox = document.getElementById('input-flag-' + flagKey);

  if (gridCheckbox) gridCheckbox.checked = isChecked;
  if (badge) {
    badge.innerText = isChecked ? 'ONLINE' : 'DISABLED';
    badge.className = 'ts-badge flag-status-badge ' + (isChecked ? 'ts-badge-green' : 'ts-badge-pink');
  }
  if (label) {
    label.innerText = isChecked ? 'Active on Public Site' : 'Coming Soon / Deactivated';
    label.style.color = isChecked ? '#10b981' : '#f59e0b';
  }
  if (card) {
    card.classList.toggle('is-online', isChecked);
    card.classList.toggle('is-disabled', !isChecked);
  }

  var secCard = document.getElementById('sec-card-' + flagKey);
  var secBadge = document.getElementById('sec-badge-' + flagKey);
  var secToggle = document.getElementById('sec-toggle-' + flagKey);
  if (secToggle) secToggle.checked = isChecked;
  if (secBadge) {
    secBadge.innerText = isChecked ? 'LIVE' : 'COMING SOON';
    secBadge.className = 'ts-badge ' + (isChecked ? 'ts-badge-green' : 'ts-badge-amber');
  }
  if (secCard) {
    secCard.classList.toggle('is-online', isChecked);
    secCard.classList.toggle('is-disabled', !isChecked);
  }
  updateTelemetryHUD();
}

async function handleFlagToggle(flagKey, checkbox) {
  var isChecked = checkbox.checked;
  syncFlagVisualState(flagKey, isChecked);

  try {
    var fd = new FormData();
    fd.append('flag_key', flagKey);
    fd.append('is_enabled', isChecked ? '1' : '0');

    var res = await fetch('<?= url('/admin/feature-flags/toggle') ?>', {
      method: 'POST',
      body: fd
    });

    var data = await res.json();
    if (data && data.success) {
      if (typeof showToast === 'function') {
        showToast('Flag "' + flagKey + '" is now ' + (isChecked ? 'LIVE ⚡' : 'COMING SOON 🔒'), 'success');
      }
    } else {
      throw new Error((data && data.error) ? data.error : 'Server rejected toggle');
    }
  } catch (err) {
    syncFlagVisualState(flagKey, !isChecked);
    if (typeof showToast === 'function') {
      showToast('Failed to update flag: ' + err.message, 'error');
    }
  }
}

function updateTelemetryHUD() {
  var allCheckboxes = document.querySelectorAll('#flagsGrid input[type="checkbox"]');
  var active = 0;
  allCheckboxes.forEach(function(cb) { if (cb.checked) active++; });
  var disabled = allCheckboxes.length - active;

  var actEl = document.getElementById('stat-active-count');
  var disEl = document.getElementById('stat-disabled-count');
  if (actEl) actEl.innerText = active;
  if (disEl) disEl.innerText = disabled;

  var secCheckboxes = document.querySelectorAll('input[data-section-toggle="1"]');
  var secLive = 0;
  secCheckboxes.forEach(function(cb) { if (cb.checked) secLive++; });
  var secEl = document.getElementById('stat-live-sections');
  if (secEl) secEl.innerText = secLive + ' / ' + secCheckboxes.length;
}

function filterFlagCategory(cat) {
  document.querySelectorAll('[id^="fcat-btn-"]').forEach(function(b) {
    b.classList.remove('ts-btn-primary');
    b.classList.add('ts-btn-outline');
  });
  var btn = document.getElementById('fcat-btn-' + cat);
  if (btn) {
    btn.classList.remove('ts-btn-outline');
    btn.classList.add('ts-btn-primary');
  }

  document.querySelectorAll('.flag-item-card').forEach(function(c) {
    var cardCat = c.getAttribute('data-category');
    c.style.display = (cat === 'all' || cardCat === cat) ? 'flex' : 'none';
  });
}

function searchFlags() {
  var query = (document.getElementById('flagSearchInput').value || '').toLowerCase().trim();
  document.querySelectorAll('.flag-item-card').forEach(function(c) {
    var searchData = c.getAttribute('data-search') || '';
    c.style.display = (!query || searchData.includes(query)) ? 'flex' : 'none';
  });
}
</script>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
