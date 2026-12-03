<?php require __DIR__ . '/../layouts/header.php'; ?>

<style>
  .ts-cs-wrapper {
    position: relative;
    padding: 3.5rem 0 5rem 0;
    overflow: hidden;
  }

  .ts-cs-backdrop-glow {
    position: absolute;
    inset: -120px 0 auto 0;
    height: 460px;
    background: radial-gradient(ellipse 65% 55% at 50% 10%, rgba(56, 189, 248, 0.16), rgba(99, 102, 241, 0.08) 45%, transparent 75%);
    pointer-events: none;
    z-index: 0;
  }

  [data-theme="light"] .ts-cs-backdrop-glow,
  .theme-light .ts-cs-backdrop-glow {
    background: radial-gradient(ellipse 65% 55% at 50% 10%, rgba(14, 165, 233, 0.12), rgba(99, 102, 241, 0.06) 45%, transparent 75%);
  }

  .ts-cs-container {
    position: relative;
    z-index: 1;
    max-width: 960px;
    margin: 0 auto;
    padding: 0 1.25rem;
  }

  .ts-cs-hero-card {
    background: var(--ts-bg-surface);
    border: 1px solid var(--ts-border-main);
    border-radius: 22px;
    padding: 3rem 2.25rem;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
    position: relative;
    overflow: hidden;
  }

  [data-theme="light"] .ts-cs-hero-card,
  .theme-light .ts-cs-hero-card {
    background: #ffffff;
    border-color: rgba(15, 23, 42, 0.1);
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
  }

  .ts-cs-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.4rem 1rem;
    border-radius: 9999px;
    font-size: 0.78rem;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    background: rgba(56, 189, 248, 0.12);
    color: var(--ts-primary);
    border: 1px solid rgba(56, 189, 248, 0.3);
    margin-bottom: 1.4rem;
  }

  .ts-cs-pulse-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #10b981;
    box-shadow: 0 0 10px rgba(16, 185, 129, 0.8);
    animation: tsCsPulse 2s infinite;
  }

  @keyframes tsCsPulse {
    0%, 100% { transform: scale(1); opacity: 0.85; }
    50% { transform: scale(1.35); opacity: 1; }
  }

  .ts-cs-icon-badge {
    width: 68px;
    height: 68px;
    border-radius: 18px;
    margin: 0 auto 1.25rem auto;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, rgba(56, 189, 248, 0.16), rgba(99, 102, 241, 0.16));
    border: 1px solid rgba(56, 189, 248, 0.28);
    color: var(--ts-primary);
  }

  .ts-cs-title {
    font-family: 'Outfit', sans-serif;
    font-size: clamp(1.9rem, 4.2vw, 3rem);
    font-weight: 800;
    line-height: 1.15;
    color: var(--ts-text-primary);
    margin: 0 0 0.75rem 0;
    letter-spacing: -0.02em;
  }

  .ts-cs-subtitle {
    font-size: 1.05rem;
    font-weight: 600;
    color: var(--ts-primary);
    margin: 0 0 0.85rem 0;
  }

  .ts-cs-desc {
    max-width: 640px;
    margin: 0 auto 2rem auto;
    color: var(--ts-text-secondary);
    font-size: 0.98rem;
    line-height: 1.65;
  }

  .ts-cs-cta-row {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.9rem;
    flex-wrap: wrap;
    margin-bottom: 2.25rem;
  }

  .ts-cs-primary-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.95rem 2rem;
    border-radius: 12px;
    font-size: 1rem;
    font-weight: 800;
    text-decoration: none;
    color: #ffffff;
    background: linear-gradient(135deg, #0ea5e9, #6366f1);
    box-shadow: 0 10px 28px rgba(14, 165, 233, 0.35);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }

  .ts-cs-primary-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 34px rgba(14, 165, 233, 0.45);
    color: #ffffff;
  }

  .ts-cs-secondary-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.92rem 1.65rem;
    border-radius: 12px;
    font-size: 0.95rem;
    font-weight: 700;
    text-decoration: none;
    color: #ec4899;
    background: rgba(236, 72, 153, 0.1);
    border: 1px solid rgba(236, 72, 153, 0.35);
    transition: transform 0.2s ease, background 0.2s ease;
  }

  .ts-cs-secondary-btn:hover {
    transform: translateY(-2px);
    background: rgba(236, 72, 153, 0.18);
  }

  .ts-cs-live-banner {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 1rem;
    margin: 0 auto 2.25rem auto;
    max-width: 720px;
    text-align: left;
  }

  .ts-cs-live-card {
    display: flex;
    align-items: center;
    gap: 0.9rem;
    padding: 1rem 1.15rem;
    border-radius: 14px;
    background: var(--ts-bg-surface-elevated);
    border: 1px solid var(--ts-border-main);
    text-decoration: none;
    transition: border-color 0.2s ease, transform 0.2s ease;
  }

  .ts-cs-live-card:hover {
    border-color: var(--ts-primary);
    transform: translateY(-2px);
  }

  [data-theme="light"] .ts-cs-live-card,
  .theme-light .ts-cs-live-card {
    background: #f8fafc;
    border-color: rgba(15, 23, 42, 0.1);
  }

  .ts-cs-live-icon {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }

  .ts-cs-live-icon.is-text {
    background: rgba(16, 185, 129, 0.14);
    color: #10b981;
  }

  .ts-cs-live-icon.is-image {
    background: rgba(236, 72, 153, 0.14);
    color: #ec4899;
  }

  .ts-cs-live-title {
    font-weight: 800;
    font-size: 0.92rem;
    color: var(--ts-text-primary);
    display: flex;
    align-items: center;
    gap: 0.45rem;
  }

  .ts-cs-live-meta {
    font-size: 0.78rem;
    color: var(--ts-text-secondary);
    margin-top: 0.15rem;
  }

  .ts-cs-live-pill {
    font-size: 0.62rem;
    font-weight: 800;
    padding: 0.1rem 0.45rem;
    border-radius: 999px;
    background: rgba(16, 185, 129, 0.16);
    color: #10b981;
    text-transform: uppercase;
  }

  .ts-cs-notify-box {
    max-width: 560px;
    margin: 0 auto;
    padding: 1.25rem;
    border-radius: 14px;
    background: var(--ts-bg-surface-elevated);
    border: 1px solid var(--ts-border-main);
  }

  [data-theme="light"] .ts-cs-notify-box,
  .theme-light .ts-cs-notify-box {
    background: #f8fafc;
    border-color: rgba(15, 23, 42, 0.1);
  }

  .ts-cs-notify-label {
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--ts-text-primary);
    margin-bottom: 0.65rem;
    display: block;
  }

  .ts-cs-notify-form {
    display: flex;
    gap: 0.6rem;
    flex-wrap: wrap;
  }

  .ts-cs-notify-input {
    flex: 1 1 220px;
    padding: 0.65rem 0.95rem;
    border-radius: 10px;
    border: 1px solid var(--ts-border-main);
    background: var(--ts-bg-surface);
    color: var(--ts-text-primary);
    font-size: 0.9rem;
  }

  [data-theme="light"] .ts-cs-notify-input,
  .theme-light .ts-cs-notify-input {
    background: #ffffff;
    border-color: rgba(15, 23, 42, 0.15);
    color: #0f172a;
  }

  .ts-cs-notify-msg {
    font-size: 0.8rem;
    margin-top: 0.55rem;
    min-height: 1.1rem;
  }

  .ts-cs-roadmap {
    margin-top: 2rem;
    background: var(--ts-bg-surface);
    border: 1px solid var(--ts-border-main);
    border-radius: 18px;
    padding: 1.5rem;
  }

  [data-theme="light"] .ts-cs-roadmap,
  .theme-light .ts-cs-roadmap {
    background: #ffffff;
    border-color: rgba(15, 23, 42, 0.1);
  }

  .ts-cs-roadmap-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-bottom: 1.1rem;
  }

  .ts-cs-roadmap-title {
    font-family: 'Outfit', sans-serif;
    font-size: 1rem;
    font-weight: 800;
    color: var(--ts-text-primary);
    margin: 0;
  }

  .ts-cs-roadmap-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(195px, 1fr));
    gap: 0.75rem;
  }

  .ts-cs-module-chip {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.65rem 0.85rem;
    border-radius: 10px;
    background: var(--ts-bg-surface-elevated);
    border: 1px solid var(--ts-border-main);
    text-decoration: none;
    color: var(--ts-text-primary);
    font-size: 0.82rem;
    font-weight: 600;
    transition: border-color 0.2s ease;
  }

  .ts-cs-module-chip.is-live {
    border-color: rgba(16, 185, 129, 0.45);
  }

  .ts-cs-module-chip.is-current {
    border-color: var(--ts-primary);
  }

  .ts-cs-chip-tag {
    font-size: 0.62rem;
    font-weight: 800;
    padding: 0.12rem 0.45rem;
    border-radius: 999px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
  }

  .ts-cs-chip-tag.live {
    background: rgba(16, 185, 129, 0.16);
    color: #10b981;
  }

  .ts-cs-chip-tag.soon {
    background: rgba(148, 163, 184, 0.15);
    color: var(--ts-text-secondary);
  }

  .ts-cs-admin-bar {
    margin-top: 1.5rem;
    padding: 1rem 1.25rem;
    border-radius: 14px;
    border: 1px dashed rgba(99, 102, 241, 0.45);
    background: rgba(99, 102, 241, 0.08);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.85rem;
  }

  .ts-cs-admin-info {
    font-size: 0.84rem;
    color: var(--ts-text-primary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
  }

  .ts-cs-admin-actions {
    display: flex;
    gap: 0.55rem;
    flex-wrap: wrap;
  }

  @media (max-width: 640px) {
    .ts-cs-hero-card {
      padding: 2rem 1.25rem;
    }
    .ts-cs-primary-btn,
    .ts-cs-secondary-btn {
      width: 100%;
      justify-content: center;
    }
  }
</style>

<section class="ts-cs-wrapper">
  <div class="ts-cs-backdrop-glow"></div>

  <div class="ts-cs-container">
    <div class="ts-cs-hero-card">
      <div class="ts-cs-status-pill">
        <span class="ts-cs-pulse-dot"></span>
        <span>Coming Soon &bull; <?= htmlspecialchars($customEta ?? 'Rolling Out Soon') ?></span>
      </div>

      <div class="ts-cs-icon-badge">
        <i data-lucide="<?= htmlspecialchars($section['icon'] ?? 'sparkles') ?>" style="width: 30px; height: 30px;"></i>
      </div>

      <h1 class="ts-cs-title"><?= htmlspecialchars($section['title'] ?? 'Coming Soon') ?></h1>
      <p class="ts-cs-subtitle"><?= htmlspecialchars($section['tagline'] ?? $customHeadline ?? 'Launching Soon on TechScout') ?></p>
      <p class="ts-cs-desc">
        <?= htmlspecialchars($section['description'] ?? $customMessage ?? 'This public module is currently being prepared for launch. Explore our live AI Prompt Library right now!') ?>
      </p>

      <!-- Primary CTAs to Prompts (Text default + Image Prompts) -->
      <div class="ts-cs-cta-row">
        <a href="<?= url('/prompts') ?>" class="ts-cs-primary-btn" onclick="if(window.tsTrackEvent){window.tsTrackEvent('coming_soon_cta_click',{target:'text_prompts',from_section:<?= json_encode($section['flag_key'] ?? 'unknown') ?>});}">
          <i data-lucide="terminal" style="width: 19px; height: 19px;"></i>
          <span>Go to Prompts Library</span>
          <i data-lucide="arrow-right" style="width: 18px; height: 18px;"></i>
        </a>

        <a href="<?= url('/prompts/images') ?>" class="ts-cs-secondary-btn" onclick="if(window.tsTrackEvent){window.tsTrackEvent('coming_soon_cta_click',{target:'image_prompts',from_section:<?= json_encode($section['flag_key'] ?? 'unknown') ?>});}">
          <i data-lucide="image" style="width: 18px; height: 18px;"></i>
          <span>Explore AI Image Prompts</span>
        </a>
      </div>

      <!-- Live Prompt Types Highlight Cards -->
      <div class="ts-cs-live-banner">
        <a href="<?= url('/prompts') ?>" class="ts-cs-live-card">
          <div class="ts-cs-live-icon is-text">
            <i data-lucide="terminal" style="width: 20px; height: 20px;"></i>
          </div>
          <div>
            <div class="ts-cs-live-title">
              <span>Text &amp; LLM Prompts</span>
              <span class="ts-cs-live-pill">LIVE</span>
            </div>
            <div class="ts-cs-live-meta">
              <?= number_format((int)($textPromptCount ?? 0)) ?> curated system &amp; coding prompts (Default)
            </div>
          </div>
        </a>

        <a href="<?= url('/prompts/images') ?>" class="ts-cs-live-card">
          <div class="ts-cs-live-icon is-image">
            <i data-lucide="palette" style="width: 20px; height: 20px;"></i>
          </div>
          <div>
            <div class="ts-cs-live-title">
              <span>AI Image Prompts</span>
              <span class="ts-cs-live-pill">LIVE</span>
            </div>
            <div class="ts-cs-live-meta">
              <?= number_format((int)($imagePromptCount ?? 0)) ?> visual image prompts for Flux, Midjourney &amp; DALL-E
            </div>
          </div>
        </a>
      </div>

      <!-- Launch Notification Signup -->
      <div class="ts-cs-notify-box">
        <label for="csNotifyEmail" class="ts-cs-notify-label">
          🔔 Get notified the moment <?= htmlspecialchars($section['short_label'] ?? 'this section') ?> goes live
        </label>
        <form id="csNotifyForm" class="ts-cs-notify-form" onsubmit="return submitComingSoonNotify(event)">
          <input type="email" id="csNotifyEmail" class="ts-cs-notify-input" placeholder="you@example.com" required>
          <button type="submit" id="csNotifyBtn" class="ts-btn ts-btn-primary ts-btn-sm">
            Notify Me
          </button>
        </form>
        <div id="csNotifyStatus" class="ts-cs-notify-msg"></div>
      </div>
    </div>

    <!-- Platform Launch Roadmap Strip -->
    <?php if (!empty($allSections)): ?>
      <div class="ts-cs-roadmap">
        <div class="ts-cs-roadmap-head">
          <h2 class="ts-cs-roadmap-title">Platform Module Rollout Status</h2>
          <span class="ts-badge ts-badge-green">Prompts Active Now</span>
        </div>
        <div class="ts-cs-roadmap-grid">
          <?php foreach ($allSections as $secKey => $secMeta): ?>
            <?php
              $isSecLive = !empty($secMeta['is_enabled']);
              $isCurrent = ($secKey === ($section['flag_key'] ?? ''));
            ?>
            <a href="<?= url($secMeta['preview_url']) ?>" class="ts-cs-module-chip <?= $isSecLive ? 'is-live' : '' ?> <?= $isCurrent ? 'is-current' : '' ?>">
              <span style="display: inline-flex; align-items: center; gap: 0.45rem;">
                <i data-lucide="<?= htmlspecialchars($secMeta['icon'] ?? 'layers') ?>" style="width: 14px; height: 14px;"></i>
                <span><?= htmlspecialchars($secMeta['short_label'] ?? $secMeta['title']) ?></span>
              </span>
              <span class="ts-cs-chip-tag <?= $isSecLive ? 'live' : 'soon' ?>">
                <?= $isSecLive ? 'LIVE' : 'SOON' ?>
              </span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <!-- Admin Quick Controls (Visible Only to Logged-in Administrators) -->
    <?php if (!empty($isAdmin)): ?>
      <div class="ts-cs-admin-bar">
        <div class="ts-cs-admin-info">
          <i data-lucide="shield-check" style="width: 18px; height: 18px; color: #6366f1;"></i>
          <span><strong>Admin Mode:</strong> <code><?= htmlspecialchars($section['flag_key'] ?? '') ?></code> is currently disabled for public visitors.</span>
        </div>
        <div class="ts-cs-admin-actions">
          <button type="button" id="csAdminEnableBtn" onclick="enableSectionFromComingSoon('<?= htmlspecialchars($section['flag_key'] ?? '') ?>')" class="ts-btn ts-btn-primary ts-btn-sm">
            ⚡ Enable This Section Now
          </button>
          <a href="<?= htmlspecialchars(url($requestedPath ?? '/') . '?admin_preview=1') ?>" class="ts-btn ts-btn-outline ts-btn-sm">
            👁️ Preview Live Page
          </a>
          <a href="<?= url('/admin/feature-flags') ?>" class="ts-btn ts-btn-outline ts-btn-sm">
            ⚙️ Manage All Sections
          </a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<script>
async function submitComingSoonNotify(e) {
  e.preventDefault();
  var emailInput = document.getElementById('csNotifyEmail');
  var statusEl = document.getElementById('csNotifyStatus');
  var btn = document.getElementById('csNotifyBtn');
  if (!emailInput || !emailInput.value.trim()) return false;

  btn.disabled = true;
  btn.textContent = 'Saving...';
  statusEl.textContent = '';

  try {
    var res = await fetch('<?= url('/api/v1/newsletter/subscribe') ?>', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email: emailInput.value.trim(), source: 'coming_soon_<?= htmlspecialchars($section['flag_key'] ?? 'general') ?>' })
    });
    var data = await res.json();
    if (res.ok && (data.success || data.status === 'ok' || data.message)) {
      statusEl.style.color = '#10b981';
      statusEl.textContent = data.message || 'You are on the launch list! We will notify you as soon as this goes live.';
      emailInput.value = '';
      if (window.tsTrackEvent) {
        window.tsTrackEvent('coming_soon_notify_signup', { section: <?= json_encode($section['flag_key'] ?? 'unknown') ?> });
      }
    } else {
      statusEl.style.color = '#f59e0b';
      statusEl.textContent = data.error || data.message || 'Could not save right now. Please try again.';
    }
  } catch (err) {
    statusEl.style.color = '#ef4444';
    statusEl.textContent = 'Network error. Please try again shortly.';
  } finally {
    btn.disabled = false;
    btn.textContent = 'Notify Me';
  }
  return false;
}

async function enableSectionFromComingSoon(flagKey) {
  if (!flagKey) return;
  var btn = document.getElementById('csAdminEnableBtn');
  if (btn) {
    btn.disabled = true;
    btn.textContent = 'Enabling...';
  }
  try {
    var fd = new FormData();
    fd.append('flag_key', flagKey);
    fd.append('is_enabled', '1');
    var res = await fetch('<?= url('/admin/feature-flags/toggle') ?>', {
      method: 'POST',
      body: fd
    });
    var data = await res.json();
    if (data && data.success) {
      window.location.reload();
    } else {
      alert((data && data.error) ? data.error : 'Failed to enable section.');
      if (btn) { btn.disabled = false; btn.textContent = '⚡ Enable This Section Now'; }
    }
  } catch (err) {
    alert('Request failed: ' + err.message);
    if (btn) { btn.disabled = false; btn.textContent = '⚡ Enable This Section Now'; }
  }
}

document.addEventListener('DOMContentLoaded', function() {
  if (window.lucide) lucide.createIcons();
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
