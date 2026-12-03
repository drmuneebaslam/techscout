<?php require __DIR__ . '/../layouts/admin_header.php'; ?>

<div style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
  <div>
    <h1 style="font-size: 2rem; color: var(--admin-text-primary); margin: 0 0 0.25rem 0; font-family: 'Outfit', sans-serif; font-weight: 800;">
      Ad Placements &amp; Monetization Control Center
    </h1>
    <p style="color: var(--admin-text-secondary); font-size: 0.92rem; margin: 0;">Manage display slots, popunders, sponsor contracts, crypto platform wallets, and creator tip ledgers.</p>
  </div>

  <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
    <button onclick="openNewAdModal()" class="admin-btn admin-btn-primary">
      <i data-lucide="plus-circle"></i> Create Ad Campaign
    </button>
    <a href="<?= url('/sponsor') ?>" target="_blank" class="admin-btn admin-btn-outline" style="color: #38bdf8; border-color: rgba(56,189,248,0.3);">
      <i data-lucide="external-link"></i> Public Sponsor Portal ↗
    </a>
  </div>
</div>

<!-- Ad Creation & Editing Modal (Dual Theme) -->
<div id="adFormModal" style="display: none; position: fixed; inset: 0; background: rgba(5,7,11,0.85); backdrop-filter: blur(8px); z-index: 9999; align-items: center; justify-content: center; padding: 1.5rem;">
  <div class="admin-card" style="width: 100%; max-width: 720px; padding: 2rem; border-radius: 16px; border: 1px solid var(--admin-border-main); max-height: 90vh; overflow-y: auto;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
      <h2 id="modalAdTitle" style="font-size: 1.35rem; color: var(--admin-text-primary); margin: 0;">Create Ad Placement</h2>
      <button onclick="document.getElementById('adFormModal').style.display='none'" style="background: none; border: none; color: var(--admin-text-tertiary); font-size: 1.5rem; cursor: pointer;">&times;</button>
    </div>

    <form id="adminAdForm" action="<?= url('/admin/advertisements/save') ?>" method="POST" enctype="multipart/form-data">
      <input type="hidden" name="id" id="ad_id" value="">

      <div style="margin-bottom: 1.25rem;">
        <label class="admin-form-label" style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--admin-text-primary); margin-bottom: 0.4rem;">Campaign / Sponsor Name *</label>
        <input type="text" name="title" id="ad_title" placeholder="e.g. AWS Cloud Credits Sponsorship" class="admin-input" required>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
        <div>
          <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--admin-text-primary); margin-bottom: 0.4rem;">Slot Location</label>
          <select name="slot_location" id="ad_slot_location" class="admin-select">
            <option value="header_banner">Header Banner (Top)</option>
            <option value="article_inline">Article Inline (Between sections)</option>
            <option value="sidebar_sticky">Sidebar Sticky (Right)</option>
            <option value="category_featured">Category Featured</option>
            <option value="popunder_direct">Direct Link / Popunder Trigger</option>
          </select>
        </div>

        <div>
          <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--admin-text-primary); margin-bottom: 0.4rem;">Contract Budget (USD)</label>
          <input type="number" step="0.01" name="cost_usd" id="ad_cost_usd" placeholder="299.00" class="admin-input">
        </div>
      </div>

      <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
        <div>
          <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--admin-text-primary); margin-bottom: 0.4rem;">Destination Target URL *</label>
          <input type="url" name="target_url" id="ad_target_url" placeholder="https://..." class="admin-input" required>
        </div>

        <div>
          <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--admin-text-primary); margin-bottom: 0.4rem;">Status</label>
          <select name="status" id="ad_status" class="admin-select">
            <option value="active">Active</option>
            <option value="paused">Paused</option>
            <option value="completed">Completed</option>
          </select>
        </div>
      </div>

      <!-- MISTAKE-23 Compliance: Direct File Upload Button + Image URL with Preview -->
      <div style="margin-bottom: 1.5rem; background: var(--admin-bg-surface); padding: 1.25rem; border-radius: 12px; border: 1px dashed var(--admin-border-main);">
        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--admin-text-primary); margin-bottom: 0.5rem;">
          Banner Creative Image (Upload Button or Direct URL)
        </label>
        
        <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 0.75rem; flex-wrap: wrap;">
          <input type="file" id="ad_file_input" accept="image/*" onchange="handleAdCreativeUpload(this)" style="display: none;">
          <button type="button" onclick="document.getElementById('ad_file_input').click()" class="admin-btn admin-btn-outline" style="font-size: 0.82rem;">
            <i data-lucide="upload"></i> Upload Image Creative
          </button>
          <span id="ad_upload_status" style="font-size: 0.78rem; color: var(--admin-text-secondary);">PNG, JPG, WebP supported</span>
        </div>

        <input type="text" name="image_url" id="ad_image_url" placeholder="Or enter direct image URL (https://... or /storage/uploads/...)" class="admin-input" oninput="previewAdImage(this.value)">

        <div id="ad_preview_wrap" style="display: none; margin-top: 1rem; text-align: center;">
          <img id="ad_preview_img" src="" alt="Ad Creative Preview" style="max-height: 140px; max-width: 100%; border-radius: 8px; border: 1px solid var(--admin-border-main); object-fit: contain;">
        </div>
      </div>

      <div style="flex-wrap: wrap; align-items: center; display: flex; justify-content: flex-end; gap: 0.75rem;">
        <button type="button" onclick="document.getElementById('adFormModal').style.display='none'" class="admin-btn admin-btn-outline">Cancel</button>
        <button type="submit" class="admin-btn admin-btn-primary">Save Campaign 🚀</button>
      </div>
    </form>
  </div>
</div>

<!-- 4 Navigation Sub-Tabs -->
<div style="flex-wrap: wrap; align-items: center; display: flex; gap: 0.5rem; border-bottom: 1px solid var(--admin-border-main); margin-bottom: 1.75rem; overflow-x: auto;">
  <a href="<?= url('/admin/advertisements?tab=ads') ?>" class="ts-subtab-link <?= (($activeTab ?? 'ads') === 'ads') ? 'active' : '' ?>">
    📢 Display Banners &amp; Ad Slots (<?= count($ads ?? []) ?>)
  </a>
  <a href="<?= url('/admin/advertisements?tab=sponsored') ?>" class="ts-subtab-link <?= (($activeTab ?? '') === 'sponsored') ? 'active' : '' ?>">
    🪙 Sponsored Submissions &amp; Crypto Reviews (<?= count($sponsoredSubmissions ?? []) ?>)
    <?php 
      $pendingCount = count(array_filter($sponsoredSubmissions ?? [], fn($s) => ($s['status'] ?? '') === 'pending_review' || ($s['status'] ?? '') === 'pending'));
    ?>
    <?php if ($pendingCount > 0): ?>
      <span class="admin-pill-badge badge-warning" style="font-size: 0.65rem;"><?= $pendingCount ?> PENDING</span>
    <?php endif; ?>
  </a>
  <a href="<?= url('/admin/advertisements?tab=settings') ?>" class="ts-subtab-link <?= (($activeTab ?? '') === 'settings') ? 'active' : '' ?>">
    ⚡ Copy Ad, Prompt Vault &amp; Pricing
  </a>
  <a href="<?= url('/admin/advertisements?tab=tips') ?>" class="ts-subtab-link <?= (($activeTab ?? '') === 'tips' || ($activeTab ?? '') === 'payouts') ? 'active' : '' ?>">
    💰 Creator Tips &amp; Payouts Ledger
    <?php
      $pendingTipsCount = count(array_filter($authorTips ?? [], fn($t) => ($t['status'] ?? '') === 'pending'));
    ?>
    <?php if ($pendingTipsCount > 0): ?>
      <span class="admin-pill-badge badge-cyan" style="font-size: 0.65rem;"><?= $pendingTipsCount ?> PENDING</span>
    <?php endif; ?>
  </a>
</div>

<!-- TAB 1: DISPLAY BANNERS & POPUNDERS -->
<?php if (($activeTab ?? 'ads') === 'ads'): ?>
  <?php
    $activeAdsCnt = count(array_filter($ads ?? [], fn($a) => ($a['status'] ?? '') === 'active'));
    $totalImpr = array_sum(array_map(fn($a) => (int)($a['impression_count'] ?? 0), $ads ?? []));
    $totalClicks = array_sum(array_map(fn($a) => (int)($a['click_count'] ?? 0), $ads ?? []));
    $avgCtr = $totalImpr > 0 ? round(($totalClicks / $totalImpr) * 100, 2) : 0;
    $totalRevenueAds = array_sum(array_map(fn($a) => (float)($a['cost_usd'] ?? 0), $ads ?? []));
  ?>
  <div class="admin-stat-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <div class="admin-stat-card" style="border-top: 3px solid #10b981;">
      <div class="admin-stat-label">Active Placements</div>
      <div class="admin-stat-val" style="color: #10b981;"><?= number_format($activeAdsCnt) ?> / <?= count($ads ?? []) ?></div>
    </div>
    <div class="admin-stat-card" style="border-top: 3px solid #38bdf8;">
      <div class="admin-stat-label">Total Impressions</div>
      <div class="admin-stat-val" style="color: #38bdf8;"><?= number_format($totalImpr) ?></div>
    </div>
    <div class="admin-stat-card" style="border-top: 3px solid #6366f1;">
      <div class="admin-stat-label">Total Clicks (Avg CTR)</div>
      <div class="admin-stat-val" style="color: #818cf8;"><?= number_format($totalClicks) ?> <span style="font-size: 0.82rem;">(<?= $avgCtr ?>%)</span></div>
    </div>
    <div class="admin-stat-card" style="border-top: 3px solid #f59e0b;">
      <div class="admin-stat-label">Contract Value (USD)</div>
      <div class="admin-stat-val" style="color: #f59e0b;">$<?= number_format($totalRevenueAds, 2) ?></div>
    </div>
  </div>

  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Campaign, Creative &amp; Slot</th>
          <th>Target URL</th>
          <th>Budget</th>
          <th>Impressions</th>
          <th>Clicks &amp; CTR</th>
          <th>Status</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($ads)): ?>
          <?php foreach ($ads as $ad): ?>
            <tr>
              <td>
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                  <?php if (!empty($ad['image_url'])): ?>
                    <img src="<?= htmlspecialchars(image_url($ad['image_url'])) ?>" alt="Creative" style="width: 56px; height: 36px; object-fit: cover; border-radius: 6px; border: 1px solid var(--admin-border-subtle); flex-shrink: 0;">
                  <?php endif; ?>
                  <div>
                    <div style="font-weight: 700; color: var(--admin-text-primary); font-size: 0.94rem;"><?= htmlspecialchars($ad['title']) ?></div>
                    <div style="font-size: 0.74rem; color: #818cf8; margin-top: 0.15rem; font-family: var(--admin-font-mono);"><?= htmlspecialchars($ad['slot_location']) ?></div>
                  </div>
                </div>
              </td>
              <td>
                <a href="<?= htmlspecialchars($ad['target_url']) ?>" target="_blank" style="color: #38bdf8; font-size: 0.84rem; text-decoration: none;">
                  <?= htmlspecialchars(substr($ad['target_url'], 0, 35)) ?>... ↗
                </a>
              </td>
              <td style="font-family: var(--admin-font-mono); font-weight: 700; color: #10b981;">
                $<?= number_format((float)($ad['cost_usd'] ?? 0), 2) ?>
              </td>
              <td style="font-family: var(--admin-font-mono); color: var(--admin-text-secondary);"><?= number_format((int)$ad['impression_count']) ?></td>
              <td style="font-family: var(--admin-font-mono); color: #38bdf8; font-weight: 700;">
                <?= number_format((int)$ad['click_count']) ?>
                <span style="font-size: 0.74rem; color: var(--admin-text-secondary);">(<?= $ad['impression_count'] > 0 ? round(($ad['click_count'] / $ad['impression_count']) * 100, 2) : 0 ?>%)</span>
              </td>
              <td>
                <span class="admin-pill-badge <?= $ad['status'] === 'active' ? 'badge-success' : 'badge-warning' ?>">
                  <?= ucfirst(htmlspecialchars($ad['status'])) ?>
                </span>
              </td>
              <td style="text-align: right; white-space: nowrap;">
                <div style="display: inline-flex; gap: 0.4rem;">
                  <form action="<?= url('/admin/advertisements/toggle/' . (int)$ad['id']) ?>" method="POST" style="margin: 0;">
                    <button type="submit" class="admin-btn admin-btn-outline admin-btn-sm" title="<?= $ad['status'] === 'active' ? 'Pause Placement' : 'Activate Placement' ?>">
                      <?= $ad['status'] === 'active' ? '⏸ Pause' : '▶ Live' ?>
                    </button>
                  </form>
                  <button onclick="editAd(<?= htmlspecialchars(json_encode($ad), ENT_QUOTES, 'UTF-8') ?>)" class="admin-btn admin-btn-outline admin-btn-sm">Edit</button>
                  <form action="<?= url('/admin/advertisements/delete/' . $ad['id']) ?>" method="POST" onsubmit="return confirm('Permanently delete this ad campaign?');" style="margin: 0;">
                    <button type="submit" class="admin-btn admin-btn-outline admin-btn-sm" style="color: #ef4444; border-color: rgba(239,68,68,0.3);">Del</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="7" style="text-align: center; padding: 3rem; color: var(--admin-text-secondary);">No active direct display campaigns configured.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

<!-- TAB 2: SPONSORED SUBMISSIONS & CRYPTO REVIEWS -->
<?php elseif (($activeTab ?? '') === 'sponsored'): ?>
  <div class="admin-table-wrap" style="padding: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
      <div>
        <h3 style="font-size: 1.15rem; color: var(--admin-text-primary); margin: 0 0 0.25rem 0;">Sponsored Tools &amp; Posts Verification Queue</h3>
        <p style="color: var(--admin-text-secondary); font-size: 0.82rem; margin: 0;">Verify advertiser crypto transaction hashes (TXIDs) on-chain and approve placements.</p>
      </div>
      <a href="<?= url('/sponsor') ?>" target="_blank" class="admin-btn admin-btn-outline admin-btn-sm" style="color: #38bdf8; border-color: rgba(56,189,248,0.3);">
        View Public Sponsor Page ↗
      </a>
    </div>

    <table class="admin-table">
      <thead>
        <tr>
          <th>Type &amp; Title</th>
          <th>Sponsor Brand &amp; Contact</th>
          <th>Amount &amp; Crypto TXID</th>
          <th>Submitted At</th>
          <th>Status</th>
          <th style="width: 180px; text-align: right;">Review Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($sponsoredSubmissions)): ?>
          <?php foreach ($sponsoredSubmissions as $sub): ?>
            <?php
              $coin = strtoupper($sub['crypto_currency'] ?? 'USDT');
              $txid = $sub['crypto_txid'] ?? '';
              $explorerUrl = '#';
              if ($coin === 'BTC') $explorerUrl = 'https://mempool.space/tx/' . urlencode($txid);
              elseif ($coin === 'ETH') $explorerUrl = 'https://etherscan.io/tx/' . urlencode($txid);
              elseif ($coin === 'SOL') $explorerUrl = 'https://solscan.io/tx/' . urlencode($txid);
              else $explorerUrl = 'https://etherscan.io/tx/' . urlencode($txid);
            ?>
            <tr>
              <td>
                <div style="flex-wrap: wrap; align-items: center; display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.25rem;">
                  <span class="admin-pill-badge <?= $sub['type'] === 'tool' ? 'badge-cyan' : 'badge-warning' ?>" style="font-size: 0.65rem;">
                    <?= strtoupper(htmlspecialchars($sub['type'])) ?>
                  </span>
                  <strong style="color: var(--admin-text-primary); font-size: 0.92rem;"><?= htmlspecialchars($sub['title']) ?></strong>
                </div>
                <?php if (!empty($sub['target_url'])): ?>
                  <a href="<?= htmlspecialchars($sub['target_url']) ?>" target="_blank" style="color: #38bdf8; font-size: 0.78rem; text-decoration: none;">
                    <?= htmlspecialchars(substr($sub['target_url'], 0, 40)) ?>... ↗
                  </a>
                <?php endif; ?>
              </td>
              <td>
                <div style="font-weight: 600; color: var(--admin-text-primary); font-size: 0.85rem;"><?= htmlspecialchars($sub['author_name']) ?></div>
                <div style="font-size: 0.78rem; color: var(--admin-text-secondary);"><?= htmlspecialchars($sub['author_email']) ?></div>
              </td>
              <td>
                <div style="font-weight: 800; color: #10b981; font-family: var(--admin-font-mono); font-size: 0.9rem;">
                  $<?= number_format((float)$sub['pricing_amount_usd'], 2) ?> USD (<?= htmlspecialchars($sub['crypto_currency']) ?>)
                </div>
                <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 0.2rem; flex-wrap: wrap;">
                  <code style="font-size: 0.72rem; color: #38bdf8; background: rgba(56,189,248,0.08); padding: 0.15rem 0.4rem; border-radius: 4px; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= htmlspecialchars($sub['crypto_txid']) ?>">
                    <?= htmlspecialchars($sub['crypto_txid']) ?>
                  </code>
                  <button type="button" onclick="openOnChainInspector(<?= (int)$sub['id'] ?>, '<?= htmlspecialchars(addslashes($coin)) ?>', '<?= htmlspecialchars(addslashes($txid)) ?>', <?= (float)$sub['pricing_amount_usd'] ?>, 'sponsored')" class="admin-btn admin-btn-outline admin-btn-sm" style="font-size: 0.65rem; padding: 0.1rem 0.4rem; color: #38bdf8; border-color: rgba(56,189,248,0.3);" title="On-Chain Forensic Verification">
                    ⚡ Verify On-Chain
                  </button>
                  <a href="<?= htmlspecialchars($explorerUrl) ?>" target="_blank" class="admin-btn admin-btn-outline admin-btn-sm" style="font-size: 0.65rem; padding: 0.1rem 0.35rem; color: #818cf8;" title="View on Blockchain Explorer">
                    ↗
                  </a>
                </div>
              </td>
              <td>
                <?= \App\Core\DateHelper::render($sub['created_at'], 'M j, Y • g:i A', 'datetime') ?>
              </td>
              <td>
                <span class="admin-pill-badge <?= $sub['status'] === 'approved' ? 'badge-success' : ($sub['status'] === 'rejected' ? 'badge-danger' : 'badge-warning') ?>">
                  <?= ucfirst(str_replace('_', ' ', htmlspecialchars($sub['status']))) ?>
                </span>
              </td>
              <td style="text-align: right;">
                <div style="display: inline-flex; gap: 0.4rem; justify-content: flex-end;">
                  <?php if ($sub['status'] !== 'approved'): ?>
                    <form action="<?= url('/admin/sponsored/approve/' . $sub['id']) ?>" method="POST" style="margin: 0;">
                      <input type="hidden" name="create_placement" value="1">
                      <button type="submit" class="admin-btn admin-btn-outline admin-btn-sm" style="color: #10b981; border-color: rgba(16,185,129,0.3); font-size: 0.72rem; padding: 0.2rem 0.5rem;" title="Approve &amp; Activate Placement">
                        Approve ✓
                      </button>
                    </form>
                  <?php endif; ?>
                  <?php if ($sub['status'] !== 'rejected'): ?>
                    <form action="<?= url('/admin/sponsored/reject/' . $sub['id']) ?>" method="POST" style="margin: 0;">
                      <button type="submit" class="admin-btn admin-btn-outline admin-btn-sm" style="color: #ef4444; border-color: rgba(239,68,68,0.3); font-size: 0.72rem; padding: 0.2rem 0.5rem;" title="Mark as Rejected">
                        Reject ✗
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" style="text-align: center; padding: 3rem; color: var(--admin-text-secondary);">No sponsored submissions received yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

<!-- TAB 3: PROMPT COPY AD, VAULT CONTROLS, PRICING & WALLETS -->
<?php elseif (($activeTab ?? '') === 'settings'): ?>
  <?php
    $copyAdEnabled = ($platformSettings['prompt_copy_ad_enabled'] ?? '1') === '1';
    $copyAdUrl = $platformSettings['ad_direct_link_url'] ?? 'https://omg10.com/4/11737440';
    $copyAdRotation = $platformSettings['ad_direct_link_rotation_urls'] ?? '';
    $copyAdRotMode = $platformSettings['prompt_copy_ad_rotation_mode'] ?? 'primary';
    $copyAdCooldown = $platformSettings['prompt_copy_ad_cooldown_mode'] ?? 'every_click';
    $copyAdExempt = ($platformSettings['prompt_copy_ad_respect_exemptions'] ?? '0') === '1';

    $vaultBlur = ($platformSettings['prompt_vault_blur_enabled'] ?? '1') === '1';
    $vaultVisPct = (int)($platformSettings['prompt_vault_visible_pct'] ?? 38);
    $vaultAntiCopy = ($platformSettings['prompt_vault_anticopy_enabled'] ?? '1') === '1';
    $vaultUnlockClick = ($platformSettings['prompt_vault_unlock_on_click'] ?? '1') === '1';
    $vaultBtnLabel = $platformSettings['prompt_vault_btn_label'] ?? 'Unlock & Copy Full Prompt';
    $vaultCopiedLabel = $platformSettings['prompt_vault_copied_label'] ?? 'Prompt Copied to Clipboard!';
    $vaultHintText = $platformSettings['prompt_vault_hint_text'] ?? 'Clicking reveals the hidden text, copies the full prompt instantly, and opens a sponsor tab to keep prompts free.';
  ?>
  <style>
    .ad-ctrl-section {
      background: var(--admin-bg-base);
      border: 1px solid var(--admin-border-subtle);
      border-radius: 14px;
      padding: 1.4rem 1.5rem;
      margin-bottom: 1.5rem;
    }
    .ad-ctrl-head {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      flex-wrap: wrap;
      gap: 0.75rem;
      margin-bottom: 1.1rem;
      padding-bottom: 0.85rem;
      border-bottom: 1px solid var(--admin-border-subtle);
    }
    .ad-ctrl-title {
      font-size: 1.05rem;
      font-weight: 800;
      color: var(--admin-text-primary);
      margin: 0 0 0.2rem 0;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .ad-ctrl-sub {
      font-size: 0.8rem;
      color: var(--admin-text-secondary);
      margin: 0;
    }
    .ad-toggle-card {
      display: flex;
      align-items: flex-start;
      gap: 0.7rem;
      padding: 0.85rem 1rem;
      border-radius: 10px;
      background: var(--admin-card-bg);
      border: 1px solid var(--admin-border-subtle);
      cursor: pointer;
    }
    .ad-toggle-card input[type="checkbox"] {
      width: 18px;
      height: 18px;
      margin-top: 2px;
      accent-color: #6366f1;
      flex-shrink: 0;
    }
    .ad-ctrl-grid-2 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 1rem;
    }
    .ad-ctrl-grid-3 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 1rem;
    }
  </style>

  <div class="admin-card" style="padding: 1.75rem; border-radius: 16px; border: 1px solid var(--admin-border-main); max-width: 1040px; margin: 0 auto;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; border-bottom: 1px solid var(--admin-border-main); padding-bottom: 1.15rem; margin-bottom: 1.5rem;">
      <div>
        <h3 style="font-size: 1.35rem; color: var(--admin-text-primary); margin: 0 0 0.3rem 0;">
          ⚡ Prompt Copy-Button Ad, Vault Protection &amp; Monetization Hub
        </h3>
        <p style="color: var(--admin-text-secondary); font-size: 0.86rem; margin: 0;">
          Full control over the link opened when users click <strong>Copy Prompt</strong>, smart link rotation, frequency caps, prompt blur/anti-copy rules, sponsorship pricing, and crypto treasury wallets.
        </p>
      </div>
      <a href="<?= url('/prompts/images') ?>" target="_blank" class="admin-btn admin-btn-outline admin-btn-sm" style="color: #38bdf8; border-color: rgba(56,189,248,0.35);">
        👁️ Preview Live Prompts ↗
      </a>
    </div>

    <form action="<?= url('/admin/advertisements/settings') ?>" method="POST">

      <!-- SECTION 1: PROMPT COPY-BUTTON AD LINK & SMART ROTATION -->
      <div class="ad-ctrl-section" style="border-color: rgba(99,102,241,0.35);">
        <div class="ad-ctrl-head">
          <div>
            <h4 class="ad-ctrl-title">
              <i data-lucide="mouse-pointer-click" style="width: 18px; color: #818cf8;"></i>
              <span>1. Prompt Copy-Button Ad Trigger &amp; Smart Link Rotation</span>
            </h4>
            <p class="ad-ctrl-sub">Controls the exact URL opened in a new tab whenever visitors click "Unlock &amp; Copy Full Prompt".</p>
          </div>
          <span class="admin-pill-badge <?= $copyAdEnabled ? 'badge-success' : 'badge-warning' ?>">
            <?= $copyAdEnabled ? 'COPY AD ACTIVE' : 'COPY AD PAUSED' ?>
          </span>
        </div>

        <div class="ad-ctrl-grid-2" style="margin-bottom: 1.1rem;">
          <label class="ad-toggle-card">
            <input type="checkbox" name="prompt_copy_ad_enabled" value="1" <?= $copyAdEnabled ? 'checked' : '' ?>>
            <div>
              <strong style="display: block; font-size: 0.85rem; color: var(--admin-text-primary);">Enable Ad Launch on Copy Button Click</strong>
              <span style="font-size: 0.75rem; color: var(--admin-text-secondary);">Turn off anytime to let users copy prompts without opening an ad tab.</span>
            </div>
          </label>

          <label class="ad-toggle-card">
            <input type="checkbox" name="prompt_copy_ad_respect_exemptions" value="1" <?= $copyAdExempt ? 'checked' : '' ?>>
            <div>
              <strong style="display: block; font-size: 0.85rem; color: var(--admin-text-primary);">Skip Copy Ad for Exempt Roles &amp; Donors</strong>
              <span style="font-size: 0.75rem; color: var(--admin-text-secondary);">When ON, Admins, VIPs &amp; Tip Donors bypass the ad tab when copying prompts.</span>
            </div>
          </label>
        </div>

        <div class="ad-ctrl-grid-2" style="margin-bottom: 1rem;">
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--admin-text-primary);">Primary Copy-Button Direct Ad URL *</label>
            <div style="display: flex; gap: 0.45rem;">
              <input type="url" id="ad_direct_link_url_input" name="ad_direct_link_url" value="<?= htmlspecialchars($copyAdUrl) ?>" class="admin-input" placeholder="https://..." required style="flex: 1; font-family: var(--admin-font-mono); font-size: 0.82rem;">
              <button type="button" onclick="var u = document.getElementById('ad_direct_link_url_input').value.trim(); if(u) window.open(u, '_blank', 'noopener');" class="admin-btn admin-btn-outline admin-btn-sm" style="white-space: nowrap; color: #38bdf8;" title="Open and test this URL">
                Test ↗
              </button>
            </div>
            <span style="font-size: 0.74rem; color: var(--admin-text-secondary);">Primary sponsor / Monetag / Adsterra direct link opened on Copy Prompt click.</span>
          </div>

          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--admin-text-primary);">Default Directory Popunder URL</label>
            <input type="url" name="ad_popunder_url" value="<?= htmlspecialchars($platformSettings['ad_popunder_url'] ?? 'https://omg10.com/4/11737440') ?>" class="admin-input" style="font-family: var(--admin-font-mono); font-size: 0.82rem;" required>
            <span style="font-size: 0.74rem; color: var(--admin-text-secondary);">Fallback &amp; background popunder URL across directory listings.</span>
          </div>
        </div>

        <div class="ad-ctrl-grid-2" style="margin-bottom: 1rem;">
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--admin-text-primary);">Ad Rotation Mode</label>
            <select name="prompt_copy_ad_rotation_mode" class="admin-select">
              <option value="primary" <?= $copyAdRotMode === 'primary' ? 'selected' : '' ?>>Primary URL Only (Default)</option>
              <option value="random" <?= $copyAdRotMode === 'random' ? 'selected' : '' ?>>Random Rotation (Primary + Pool)</option>
              <option value="sequential" <?= $copyAdRotMode === 'sequential' ? 'selected' : '' ?>>Sequential Round-Robin (1 → 2 → 3)</option>
            </select>
            <span style="font-size: 0.74rem; color: var(--admin-text-secondary);">Distribute clicks evenly across multiple ad networks or sponsors.</span>
          </div>

          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--admin-text-primary);">Ad Frequency Cap / Cooldown</label>
            <select name="prompt_copy_ad_cooldown_mode" class="admin-select">
              <option value="every_click" <?= $copyAdCooldown === 'every_click' ? 'selected' : '' ?>>Every Copy Click (Maximum Revenue)</option>
              <option value="once_per_prompt" <?= $copyAdCooldown === 'once_per_prompt' ? 'selected' : '' ?>>Once Per Prompt (Re-copying same prompt skips ad)</option>
              <option value="once_per_session" <?= $copyAdCooldown === 'once_per_session' ? 'selected' : '' ?>>Once Per Browser Session</option>
              <option value="5" <?= $copyAdCooldown === '5' ? 'selected' : '' ?>>Once Every 5 Minutes</option>
              <option value="15" <?= $copyAdCooldown === '15' ? 'selected' : '' ?>>Once Every 15 Minutes</option>
              <option value="30" <?= $copyAdCooldown === '30' ? 'selected' : '' ?>>Once Every 30 Minutes</option>
              <option value="60" <?= $copyAdCooldown === '60' ? 'selected' : '' ?>>Once Every 60 Minutes</option>
            </select>
            <span style="font-size: 0.74rem; color: var(--admin-text-secondary);">Balance ad monetization with visitor experience.</span>
          </div>
        </div>

        <div>
          <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--admin-text-primary);">Smart Link Rotation Pool (Optional — One URL per line)</label>
          <textarea name="ad_direct_link_rotation_urls" rows="3" class="admin-input" placeholder="https://ad-network-2.example/link&#10;https://sponsor-offer.example/promo" style="font-family: var(--admin-font-mono); font-size: 0.8rem;"><?= htmlspecialchars($copyAdRotation) ?></textarea>
          <span style="font-size: 0.74rem; color: var(--admin-text-secondary);">Used automatically when Rotation Mode is set to Random or Sequential Round-Robin.</span>
        </div>
      </div>

      <!-- SECTION 2: PROMPT VAULT PROTECTION, BLUR TEASER & BUTTON CONTROLS -->
      <div class="ad-ctrl-section" style="border-color: rgba(6,182,212,0.35);">
        <div class="ad-ctrl-head">
          <div>
            <h4 class="ad-ctrl-title">
              <i data-lucide="shield-check" style="width: 18px; color: #06b6d4;"></i>
              <span>2. Prompt Vault Blur Lock, Anti-Copy Guard &amp; Button Customization</span>
            </h4>
            <p class="ad-ctrl-sub">Fine-tune how much of each prompt is visible before unlock, copy protection, and button labels.</p>
          </div>
          <span class="admin-pill-badge badge-cyan">Visible Preview: <span id="vaultPctPreviewBadge"><?= $vaultVisPct ?>%</span></span>
        </div>

        <div class="ad-ctrl-grid-3" style="margin-bottom: 1.15rem;">
          <label class="ad-toggle-card">
            <input type="checkbox" name="prompt_vault_blur_enabled" value="1" <?= $vaultBlur ? 'checked' : '' ?>>
            <div>
              <strong style="display: block; font-size: 0.84rem; color: var(--admin-text-primary);">Hide &amp; Blur Remaining Text</strong>
              <span style="font-size: 0.73rem; color: var(--admin-text-secondary);">Shows only the top teaser percentage until clicked.</span>
            </div>
          </label>

          <label class="ad-toggle-card">
            <input type="checkbox" name="prompt_vault_anticopy_enabled" value="1" <?= $vaultAntiCopy ? 'checked' : '' ?>>
            <div>
              <strong style="display: block; font-size: 0.84rem; color: var(--admin-text-primary);">Strict Anti-Copy Protection</strong>
              <span style="font-size: 0.73rem; color: var(--admin-text-secondary);">Blocks text highlight, right-click &amp; Ctrl+C inside vault.</span>
            </div>
          </label>

          <label class="ad-toggle-card">
            <input type="checkbox" name="prompt_vault_unlock_on_click" value="1" <?= $vaultUnlockClick ? 'checked' : '' ?>>
            <div>
              <strong style="display: block; font-size: 0.84rem; color: var(--admin-text-primary);">Reveal Full Text on Click</strong>
              <span style="font-size: 0.73rem; color: var(--admin-text-secondary);">Unblurs the full prompt after clicking Copy (uncheck for copy-only).</span>
            </div>
          </label>
        </div>

        <div style="margin-bottom: 1.15rem; padding: 0.9rem 1rem; border-radius: 10px; background: var(--admin-card-bg); border: 1px solid var(--admin-border-subtle);">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.45rem;">
            <label for="vaultVisiblePctRange" style="font-size: 0.82rem; font-weight: 700; color: var(--admin-text-primary);">Visible Prompt Teaser Percentage (Before Unlock)</label>
            <strong id="vaultPctValueLabel" style="font-family: var(--admin-font-mono); color: #38bdf8; font-size: 0.9rem;"><?= $vaultVisPct ?>% visible / <?= 100 - $vaultVisPct ?>% blurred</strong>
          </div>
          <input type="range" id="vaultVisiblePctRange" name="prompt_vault_visible_pct" min="15" max="80" step="1" value="<?= $vaultVisPct ?>" style="width: 100%; accent-color: #6366f1; cursor: pointer;" oninput="document.getElementById('vaultPctValueLabel').innerText = this.value + '% visible / ' + (100 - parseInt(this.value,10)) + '% blurred'; document.getElementById('vaultPctPreviewBadge').innerText = this.value + '%';">
          <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: var(--admin-text-secondary); margin-top: 0.2rem;">
            <span>15% (Strict Teaser)</span>
            <span>38% (Balanced Default)</span>
            <span>80% (Generous Preview)</span>
          </div>
        </div>

        <div class="ad-ctrl-grid-2" style="margin-bottom: 1rem;">
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--admin-text-primary);">Primary Copy Button Label</label>
            <input type="text" name="prompt_vault_btn_label" value="<?= htmlspecialchars($vaultBtnLabel) ?>" class="admin-input" placeholder="Unlock & Copy Full Prompt">
          </div>
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--admin-text-primary);">Copied Confirmation Label</label>
            <input type="text" name="prompt_vault_copied_label" value="<?= htmlspecialchars($vaultCopiedLabel) ?>" class="admin-input" placeholder="Prompt Copied to Clipboard!">
          </div>
        </div>

        <div>
          <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--admin-text-primary);">Helper Subtext Under Copy Button</label>
          <input type="text" name="prompt_vault_hint_text" value="<?= htmlspecialchars($vaultHintText) ?>" class="admin-input">
        </div>
      </div>

      <!-- SECTION 3: DURATION PRICING TIERS -->
      <div class="ad-ctrl-section">
        <div class="ad-ctrl-head">
          <div>
            <h4 class="ad-ctrl-title">
              <i data-lucide="tag" style="width: 18px; color: #10b981;"></i>
              <span>3. Sponsored Placement Duration Pricing (USD)</span>
            </h4>
            <p class="ad-ctrl-sub">Pricing shown on the public /sponsor submission portal.</p>
          </div>
        </div>
        <div class="ad-ctrl-grid-3">
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">7 Days Standard Tier ($)</label>
            <input type="number" step="0.01" name="ad_tier_7_price" value="<?= htmlspecialchars($platformSettings['ad_tier_7_price'] ?? '29.00') ?>" class="admin-input" required>
          </div>
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">30 Days Tier ($ - 15% Discount)</label>
            <input type="number" step="0.01" name="ad_tier_30_price" value="<?= htmlspecialchars($platformSettings['ad_tier_30_price'] ?? '89.00') ?>" class="admin-input" required>
          </div>
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">90 Days Enterprise ($ - 30% Discount)</label>
            <input type="number" step="0.01" name="ad_tier_90_price" value="<?= htmlspecialchars($platformSettings['ad_tier_90_price'] ?? '199.00') ?>" class="admin-input" required>
          </div>
        </div>
      </div>

      <!-- SECTION 4: CRYPTO TREASURY WALLETS & CREATOR TIP SPLIT -->
      <div class="ad-ctrl-section">
        <div class="ad-ctrl-head">
          <div>
            <h4 class="ad-ctrl-title">
              <i data-lucide="wallet" style="width: 18px; color: #f59e0b;"></i>
              <span>4. Platform Crypto Treasury Wallets &amp; Creator Tip Split</span>
            </h4>
            <p class="ad-ctrl-sub">Central deposit addresses and creator revenue share rules.</p>
          </div>
        </div>
        <div class="ad-ctrl-grid-2" style="margin-bottom: 1.1rem;">
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">USDT (Tether - ERC-20 / TRC-20)</label>
            <input type="text" name="platform_wallet_usdt" value="<?= htmlspecialchars($platformSettings['platform_wallet_usdt'] ?? '0x71C83709b1fbf4A8b7fa3b3E2F46E8295b92FEA1') ?>" class="admin-input" style="font-family: var(--admin-font-mono);">
          </div>
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">Bitcoin (BTC Native)</label>
            <input type="text" name="platform_wallet_btc" value="<?= htmlspecialchars($platformSettings['platform_wallet_btc'] ?? 'bc1qxy2kgdygjrsqtzq2n0yrf2493p83kkfjhx0wlh') ?>" class="admin-input" style="font-family: var(--admin-font-mono);">
          </div>
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">Ethereum (ETH / ERC-20)</label>
            <input type="text" name="platform_wallet_eth" value="<?= htmlspecialchars($platformSettings['platform_wallet_eth'] ?? '0x71C83709b1fbf4A8b7fa3b3E2F46E8295b92FEA1') ?>" class="admin-input" style="font-family: var(--admin-font-mono);">
          </div>
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">Solana (SOL Native)</label>
            <input type="text" name="platform_wallet_sol" value="<?= htmlspecialchars($platformSettings['platform_wallet_sol'] ?? '7xKXtg2CW87d97TXJSDpbD5jBkheTqA83TZRuJosgAsU') ?>" class="admin-input" style="font-family: var(--admin-font-mono);">
          </div>
        </div>

        <div class="ad-ctrl-grid-2">
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">Creator Tip Platform Fee (%)</label>
            <input type="number" step="0.5" min="0" max="50" name="author_tip_platform_fee_pct" value="<?= htmlspecialchars($platformSettings['author_tip_platform_fee_pct'] ?? '5') ?>" class="admin-input" required>
            <span style="font-size: 0.74rem; color: var(--admin-text-secondary);">Default 5% platform fee (95% goes directly to creator).</span>
          </div>
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">Minimum Author Payout Threshold ($ USD)</label>
            <input type="number" step="1" min="10" name="author_min_payout_threshold" value="<?= htmlspecialchars($platformSettings['author_min_payout_threshold'] ?? '50.00') ?>" class="admin-input" required>
            <span style="font-size: 0.74rem; color: var(--admin-text-secondary);">Minimum withdrawable balance before creators can request payouts.</span>
          </div>
        </div>
      </div>

      <!-- SECTION 5: ADVERTISEMENT GUARD & USER AD-FREE EXEMPTIONS -->
      <div class="ad-ctrl-section">
        <div class="ad-ctrl-head">
          <div>
            <h4 class="ad-ctrl-title">
              <i data-lucide="shield" style="width: 18px; color: #10b981;"></i>
              <span>5. Global Advertisement Guard &amp; Ad-Free Exemptions</span>
            </h4>
            <p class="ad-ctrl-sub">Configure roles, supporters, and specific accounts that receive an ad-free experience.</p>
          </div>
        </div>

        <div style="margin-bottom: 1rem;">
          <label class="ad-toggle-card">
            <input type="checkbox" name="ad_exempt_donors" value="1" <?= ($platformSettings['ad_exempt_donors'] ?? '1') === '1' ? 'checked' : '' ?>>
            <div>
              <strong style="display: block; font-size: 0.86rem; color: var(--admin-text-primary);">Exempt All Donors &amp; Tip Supporters from Ads (100% Ad-Free)</strong>
              <span style="font-size: 0.74rem; color: var(--admin-text-secondary);">Users who sent creator tips or platform crypto contributions automatically see zero display ads.</span>
            </div>
          </label>
        </div>

        <div class="ad-ctrl-grid-2">
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">Exempt User Roles (Comma-separated)</label>
            <input type="text" name="ad_exempt_roles" value="<?= htmlspecialchars($platformSettings['ad_exempt_roles'] ?? 'admin,superadmin,moderator,vip,donor') ?>" class="admin-input" placeholder="admin,moderator,vip,donor">
          </div>
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">Specific Exempt User IDs (Comma-separated)</label>
            <input type="text" name="ad_exempt_user_ids" value="<?= htmlspecialchars($platformSettings['ad_exempt_user_ids'] ?? '') ?>" class="admin-input" placeholder="e.g. 1, 4, 12">
          </div>
        </div>
      </div>

      <button type="submit" class="admin-btn admin-btn-primary" style="padding: 0.75rem 1.75rem; font-weight: 700; margin-bottom: 2rem;">
        Save All Monetization &amp; Wallet Settings 🚀
      </button>
    </form>

    <!-- 5. Real-Time Cryptocurrency Pricing APIs & Live Feeds -->
    <div style="border-top: 1px solid var(--admin-border-main); padding-top: 2rem;">
      <form action="<?= url('/admin/advertisements/pricing-settings') ?>" method="POST">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
          <h4 style="font-size: 1.05rem; color: var(--admin-text-primary); margin: 0; display: flex; align-items: center; gap: 0.5rem;">
            <i data-lucide="activity" style="width: 18px; color: #10b981;"></i> Real-Time Pricing APIs &amp; Live Currency Feeds [TS-API-PRICING]
          </h4>
          <button type="button" onclick="testLivePricingApi()" class="admin-btn admin-btn-outline admin-btn-sm" style="color: #38bdf8; border-color: rgba(56,189,248,0.4); font-size: 0.78rem;">
            <i data-lucide="refresh-cw" style="width: 13px; height: 13px;"></i> Test &amp; Ping Pricing API Live ⚡
          </button>
        </div>
        <p style="font-size: 0.82rem; color: var(--admin-text-secondary); margin-bottom: 1.25rem; line-height: 1.5;">
          Power public treasury pricing calculators with live spot rates from CoinGecko or Binance. Includes failover redundancy and resilient caching.
        </p>

        <!-- Live Diagnostic Readout Card -->
        <div id="pricingApiTestResult" style="display: none; margin-bottom: 1.25rem; padding: 1.15rem; border-radius: 8px; border: 1px solid rgba(56,189,248,0.3); background: rgba(56,189,248,0.06); font-size: 0.84rem;">
          <div id="pricingApiTestMsg" style="color: var(--admin-text-primary); font-weight: 600;"></div>
          <div id="pricingApiRatesGrid" style="display: flex; gap: 0.75rem; margin-top: 0.75rem; flex-wrap: wrap;"></div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">Primary Pricing Provider</label>
            <select name="pricing_api_provider" class="admin-input">
              <option value="coingecko" <?= ($platformSettings['pricing_api_provider'] ?? 'coingecko') === 'coingecko' ? 'selected' : '' ?>>CoinGecko Free API (Recommended)</option>
              <option value="binance" <?= ($platformSettings['pricing_api_provider'] ?? '') === 'binance' ? 'selected' : '' ?>>Binance Public API</option>
              <option value="static" <?= ($platformSettings['pricing_api_provider'] ?? '') === 'static' ? 'selected' : '' ?>>Static Baseline Rates Only</option>
            </select>
          </div>
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">Optional Provider API Key</label>
            <input type="text" name="pricing_api_key" value="<?= htmlspecialchars($platformSettings['pricing_api_key'] ?? '') ?>" placeholder="Optional CoinGecko Demo/Pro Key" class="admin-input">
          </div>
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">Cache TTL (Seconds)</label>
            <input type="number" name="pricing_cache_ttl" value="<?= htmlspecialchars($platformSettings['pricing_cache_ttl'] ?? '120') ?>" min="10" max="86400" class="admin-input" required>
          </div>
        </div>

        <!-- Baseline Fallback Prices -->
        <label style="display: block; font-size: 0.8rem; font-weight: 700; margin-bottom: 0.45rem; color: var(--admin-text-secondary);">
          Baseline Fallback Spot Rates (USD) - Engaged automatically if network is offline or rate-limited
        </label>
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.75rem; margin-bottom: 1.5rem;">
          <div>
            <span style="font-size: 0.72rem; color: #f59e0b; font-weight: 700;">BTC USD</span>
            <input type="number" step="0.01" name="pricing_fallback_btc" value="<?= htmlspecialchars($platformSettings['pricing_fallback_btc'] ?? '64250.00') ?>" class="admin-input">
          </div>
          <div>
            <span style="font-size: 0.72rem; color: #818cf8; font-weight: 700;">ETH USD</span>
            <input type="number" step="0.01" name="pricing_fallback_eth" value="<?= htmlspecialchars($platformSettings['pricing_fallback_eth'] ?? '3450.00') ?>" class="admin-input">
          </div>
          <div>
            <span style="font-size: 0.72rem; color: #38bdf8; font-weight: 700;">SOL USD</span>
            <input type="number" step="0.01" name="pricing_fallback_sol" value="<?= htmlspecialchars($platformSettings['pricing_fallback_sol'] ?? '145.00') ?>" class="admin-input">
          </div>
          <div>
            <span style="font-size: 0.72rem; color: #10b981; font-weight: 700;">USDT USD</span>
            <input type="number" step="0.001" name="pricing_fallback_usdt" value="<?= htmlspecialchars($platformSettings['pricing_fallback_usdt'] ?? '1.00') ?>" class="admin-input">
          </div>
        </div>

        <button type="submit" class="admin-btn admin-btn-primary" style="padding: 0.65rem 1.5rem; font-weight: 700; background: linear-gradient(135deg, #10b981, #059669); border: none;">
          Save Live Pricing Configuration ⚡
        </button>
      </form>
    </div>
  </div>

<!-- TAB 4: CREATOR TIPS & PAYOUTS LEDGER -->
<?php else: ?>
  <?php
    $tipFilterQ = (string)($tipFilters['q'] ?? '');
    $tipFilterStatus = (string)($tipFilters['status'] ?? 'all');
    $tipFilterCurrency = (string)($tipFilters['currency'] ?? 'ALL');
    $totalTipsAll = (int)($authorTipsTotalCount ?? count($authorTips ?? []));
  ?>
  <style>
    .tips-filter-bar {
      display: flex;
      gap: 0.65rem;
      flex-wrap: wrap;
      align-items: center;
      padding: 0.9rem 1rem;
      margin-bottom: 1.15rem;
      border-radius: 10px;
      background: var(--admin-bg-base);
      border: 1px solid var(--admin-border-subtle);
    }
    .tips-ref-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      font-family: var(--admin-font-mono);
      font-size: 0.7rem;
      font-weight: 700;
      padding: 0.16rem 0.45rem;
      border-radius: 5px;
      background: rgba(99, 102, 241, 0.12);
      color: #818cf8;
      border: 1px solid rgba(99, 102, 241, 0.25);
      cursor: pointer;
    }
    [data-theme="light"] .tips-ref-pill,
    .theme-light .tips-ref-pill {
      background: rgba(99, 102, 241, 0.08);
      color: #4f46e5;
      border-color: rgba(99, 102, 241, 0.25);
    }
    .tips-txid-pill {
      display: inline-block;
      font-family: var(--admin-font-mono);
      font-size: 0.72rem;
      color: #38bdf8;
      background: rgba(56, 189, 248, 0.08);
      border: 1px solid rgba(56, 189, 248, 0.2);
      padding: 0.15rem 0.45rem;
      border-radius: 5px;
      max-width: 155px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      vertical-align: middle;
    }
    [data-theme="light"] .tips-txid-pill,
    .theme-light .tips-txid-pill {
      color: #0284c7;
      background: rgba(2, 132, 199, 0.08);
      border-color: rgba(2, 132, 199, 0.22);
    }
  </style>

  <div class="admin-table-wrap" style="padding: 1.5rem; margin-bottom: 2rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
      <div>
        <h3 style="font-size: 1.15rem; color: var(--admin-text-primary); margin: 0 0 0.2rem 0;">🪙 Incoming Creator Tips Verification Queue</h3>
        <p style="color: var(--admin-text-secondary); font-size: 0.82rem; margin: 0;">Search/filter by internal Platform Ref ID (<code>TIP-CRYPTO-...</code>) and verify the donor's actual on-chain TXID live against blockchain nodes.</p>
      </div>
      <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
        <span class="admin-pill-badge badge-cyan" id="tipsVisibleCountBadge">
          <?= count($authorTips ?? []) ?> / <?= $totalTipsAll ?> Tips
        </span>
      </div>
    </div>

    <!-- Search & Filter Bar (Platform Ref ID, Donor TXID, Status, Currency) -->
    <form method="GET" action="<?= url('/admin/advertisements') ?>" class="tips-filter-bar" id="tipsFilterForm">
      <input type="hidden" name="tab" value="tips">
      <div style="flex: 1 1 280px; position: relative;">
        <input type="text"
               id="tipSearchInput"
               name="tip_q"
               value="<?= htmlspecialchars($tipFilterQ) ?>"
               placeholder="Search Platform Ref (TIP-CRYPTO-...), Donor TXID (0x...), creator, or donor..."
               class="admin-input"
               style="width: 100%; font-size: 0.82rem;"
               oninput="filterTipsTableLive()">
      </div>
      <select name="tip_status" id="tipStatusFilter" class="admin-input" style="width: auto; min-width: 150px; font-size: 0.82rem;" onchange="filterTipsTableLive()">
        <option value="all" <?= $tipFilterStatus === 'all' ? 'selected' : '' ?>>All Statuses</option>
        <option value="pending" <?= $tipFilterStatus === 'pending' ? 'selected' : '' ?>>Pending Verification</option>
        <option value="completed" <?= $tipFilterStatus === 'completed' ? 'selected' : '' ?>>Completed / Verified</option>
        <option value="refunded" <?= $tipFilterStatus === 'refunded' ? 'selected' : '' ?>>Rejected / Refunded</option>
      </select>
      <select name="tip_currency" id="tipCurrencyFilter" class="admin-input" style="width: auto; min-width: 120px; font-size: 0.82rem;" onchange="filterTipsTableLive()">
        <option value="ALL" <?= $tipFilterCurrency === 'ALL' ? 'selected' : '' ?>>All Coins</option>
        <option value="USDT" <?= $tipFilterCurrency === 'USDT' ? 'selected' : '' ?>>USDT</option>
        <option value="ETH" <?= $tipFilterCurrency === 'ETH' ? 'selected' : '' ?>>ETH</option>
        <option value="SOL" <?= $tipFilterCurrency === 'SOL' ? 'selected' : '' ?>>SOL</option>
        <option value="BTC" <?= $tipFilterCurrency === 'BTC' ? 'selected' : '' ?>>BTC</option>
      </select>
      <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm">Filter</button>
      <?php if ($tipFilterQ !== '' || $tipFilterStatus !== 'all' || $tipFilterCurrency !== 'ALL'): ?>
        <a href="<?= url('/admin/advertisements?tab=tips') ?>" class="admin-btn admin-btn-outline admin-btn-sm">Reset</a>
      <?php endif; ?>
    </form>

    <table class="admin-table" id="incomingTipsTable">
      <thead>
        <tr>
          <th>Platform Ref &amp; Recipient</th>
          <th>Amount &amp; Split (5% Fee)</th>
          <th>Donor On-Chain TXID &amp; Verification</th>
          <th>Logged At</th>
          <th>Status</th>
          <th style="width: 220px; text-align: right;">Review Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($authorTips)): ?>
          <?php foreach ($authorTips as $tip): ?>
            <?php
              $grossVal = !empty($tip['gross_amount']) ? (float)$tip['gross_amount'] : (float)($tip['amount_usd'] ?? 0);
              $feeVal = !empty($tip['platform_fee']) ? (float)$tip['platform_fee'] : (float)($tip['platform_fee_usd'] ?? round($grossVal * 0.05, 2));
              $netVal = !empty($tip['net_author_amount']) ? (float)$tip['net_author_amount'] : (float)($tip['net_amount_usd'] ?? round($grossVal * 0.95, 2));
              $currVal = strtoupper(trim((string)($tip['resolved_currency'] ?? $tip['currency'] ?? str_replace('crypto_', '', (string)($tip['payment_method'] ?? 'USDT')))));
              $platformRef = trim((string)($tip['platform_ref'] ?? $tip['reference_no'] ?? ''));
              $donorTxid = trim((string)($tip['donor_txid'] ?? ''));
              if ($donorTxid === '' && !empty($tip['txid']) && !str_starts_with(strtoupper((string)$tip['txid']), 'TIP-CRYPTO-')) {
                  $donorTxid = trim((string)$tip['txid']);
              }
              if ($donorTxid === '' && preg_match('/TXID:\s*([^|\r\n]+)/i', (string)($tip['message'] ?? ''), $txm)) {
                  $cand = trim($txm[1]);
                  if (!str_starts_with(strtoupper($cand), 'TIP-CRYPTO-')) {
                      $donorTxid = $cand;
                  }
              }
              $targetUrl = trim((string)($tip['resolved_target_url'] ?? $tip['target_url'] ?? $tip['article_url'] ?? ''));
              $tipExplorerUrl = '#';
              if ($donorTxid !== '') {
                  if ($currVal === 'BTC') $tipExplorerUrl = 'https://mempool.space/tx/' . urlencode($donorTxid);
                  elseif ($currVal === 'SOL') $tipExplorerUrl = 'https://solscan.io/tx/' . urlencode($donorTxid);
                  elseif ($currVal === 'TRX' || str_starts_with($donorTxid, 'T')) $tipExplorerUrl = 'https://tronscan.org/#/transaction/' . urlencode($donorTxid);
                  else $tipExplorerUrl = 'https://etherscan.io/tx/' . urlencode($donorTxid);
              }

              $normStatus = strtolower(trim((string)($tip['normalized_status'] ?? $tip['status'] ?? 'pending'))) ?: 'pending';
              $isCompleted = ($normStatus === 'completed' || $normStatus === 'verified');
              $isRejected = ($normStatus === 'refunded' || $normStatus === 'rejected');
              $rowStatusKey = $isCompleted ? 'completed' : ($isRejected ? 'refunded' : 'pending');
              $searchBlob = strtolower(implode(' ', [
                  '#' . (int)$tip['id'],
                  $platformRef,
                  $donorTxid,
                  (string)($tip['author_name'] ?? ''),
                  (string)($tip['author_username'] ?? ''),
                  (string)($tip['tipper_name'] ?? ''),
                  $currVal
              ]));
            ?>
            <tr class="tip-queue-row"
                data-search="<?= htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8') ?>"
                data-status="<?= htmlspecialchars($rowStatusKey) ?>"
                data-currency="<?= htmlspecialchars($currVal) ?>">
              <td>
                <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap; margin-bottom: 0.25rem;">
                  <strong style="color: var(--admin-text-primary);"><?= htmlspecialchars($tip['author_name'] ?? $tip['author_username'] ?? 'Author') ?></strong>
                  <span style="font-size: 0.7rem; color: var(--admin-text-secondary);">#<?= (int)$tip['id'] ?></span>
                </div>
                <?php if ($platformRef !== ''): ?>
                  <div style="margin-bottom: 0.2rem;">
                    <span class="tips-ref-pill" onclick="filterByPlatformRef(<?= htmlspecialchars(json_encode($platformRef), ENT_QUOTES, 'UTF-8') ?>)" title="Internal Platform Ref ID — click to filter by this ref">
                      🔖 <?= htmlspecialchars($platformRef) ?>
                    </span>
                  </div>
                <?php endif; ?>
                <?php if (!empty($tip['tipper_name'])): ?>
                  <div style="font-size: 0.74rem; color: var(--admin-text-secondary);">Donor: <?= htmlspecialchars($tip['tipper_name']) ?></div>
                <?php endif; ?>
                <?php if ($targetUrl !== ''): ?>
                  <div style="font-size: 0.74rem; margin-top: 0.15rem;">
                    <a href="<?= htmlspecialchars($targetUrl) ?>" target="_blank" style="color: #38bdf8; text-decoration: none;">View Source Page ↗</a>
                  </div>
                <?php endif; ?>
              </td>
              <td style="font-family: var(--admin-font-mono);">
                <div style="font-weight: 800; color: #10b981; font-size: 0.9rem;">
                  $<?= number_format($grossVal, 2) ?> <span style="font-size: 0.74rem; color: #818cf8;"><?= htmlspecialchars($currVal) ?></span>
                </div>
                <div style="font-size: 0.72rem; color: var(--admin-text-secondary);">
                  Net: <strong style="color: #10b981;">+$<?= number_format($netVal, 2) ?></strong> &bull; Fee: <span style="color: #f59e0b;">-$<?= number_format($feeVal, 2) ?></span>
                </div>
              </td>
              <td>
                <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                  <?php if ($donorTxid !== ''): ?>
                    <code class="tips-txid-pill" title="Donor On-Chain TXID: <?= htmlspecialchars($donorTxid) ?>">
                      <?= htmlspecialchars($donorTxid) ?>
                    </code>
                    <button type="button" onclick="copyTextQuick(<?= htmlspecialchars(json_encode($donorTxid), ENT_QUOTES, 'UTF-8') ?>, this)" class="admin-btn admin-btn-outline admin-btn-sm" style="font-size: 0.65rem; padding: 0.12rem 0.35rem;" title="Copy Donor TXID">
                      📋
                    </button>
                  <?php else: ?>
                    <span class="admin-pill-badge badge-warning" style="font-size: 0.68rem;">No On-Chain TXID</span>
                  <?php endif; ?>
                  <button type="button" onclick="openOnChainInspector(<?= (int)$tip['id'] ?>, <?= htmlspecialchars(json_encode($currVal), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($donorTxid), ENT_QUOTES, 'UTF-8') ?>, <?= $grossVal ?>, 'tip', <?= htmlspecialchars(json_encode($platformRef), ENT_QUOTES, 'UTF-8') ?>)" class="admin-btn admin-btn-outline admin-btn-sm" style="font-size: 0.66rem; padding: 0.12rem 0.45rem; color: #38bdf8; border-color: rgba(56,189,248,0.35);" title="Verify Donor's On-Chain TXID Live">
                    ⚡ Verify On-Chain
                  </button>
                  <?php if ($donorTxid !== '' && $tipExplorerUrl !== '#'): ?>
                    <a href="<?= htmlspecialchars($tipExplorerUrl) ?>" target="_blank" class="admin-btn admin-btn-outline admin-btn-sm" style="font-size: 0.66rem; padding: 0.12rem 0.35rem; color: #818cf8;" title="Open Donor TXID in Blockchain Explorer">
                      ↗
                    </a>
                  <?php endif; ?>
                </div>
              </td>
              <td style="font-size: 0.78rem; white-space: nowrap;">
                <?= !empty($tip['created_at']) ? \App\Core\DateHelper::render($tip['created_at'], 'M j, Y • g:i A', 'datetime') : '-' ?>
              </td>
              <td>
                <span class="admin-pill-badge <?= $isCompleted ? 'badge-success' : ($isRejected ? 'badge-danger' : 'badge-warning') ?>">
                  <?= $isCompleted ? 'Completed ✓' : ($isRejected ? 'Rejected / Refunded' : 'Pending Verification') ?>
                </span>
              </td>
              <td style="text-align: right; white-space: nowrap;">
                <div style="display: inline-flex; gap: 0.35rem; justify-content: flex-end; flex-wrap: wrap;">
                  <?php if (!$isCompleted): ?>
                    <form action="<?= url('/admin/advertisements/tips/verify/' . (int)$tip['id']) ?>" method="POST" style="margin: 0;" onsubmit="return confirm('Verify Tip #<?= (int)$tip['id'] ?> and credit $<?= number_format($netVal, 2) ?> to creator balance?');">
                      <button type="submit" class="admin-btn admin-btn-outline admin-btn-sm" style="color: #10b981; border-color: rgba(16,185,129,0.35); font-size: 0.72rem; padding: 0.2rem 0.5rem;" title="Approve &amp; Credit Author">
                        Approve ✓
                      </button>
                    </form>
                  <?php endif; ?>
                  <?php if (!$isRejected): ?>
                    <form action="<?= url('/admin/advertisements/tips/reject/' . (int)$tip['id']) ?>" method="POST" style="margin: 0;" onsubmit="return confirm('Reject / mark Tip #<?= (int)$tip['id'] ?> as unverified?');">
                      <button type="submit" class="admin-btn admin-btn-outline admin-btn-sm" style="color: #ef4444; border-color: rgba(239,68,68,0.35); font-size: 0.72rem; padding: 0.2rem 0.5rem;" title="Reject Tip">
                        Reject ✗
                      </button>
                    </form>
                  <?php endif; ?>
                  <button type="button" class="admin-btn admin-btn-outline admin-btn-sm" style="font-size: 0.72rem; padding: 0.2rem 0.45rem;" onclick="document.getElementById('tipModal_<?= (int)$tip['id'] ?>').style.display='flex'" title="View Full Tip Details">
                    👁️
                  </button>
                </div>

                <!-- Tip Details Modal -->
                <div id="tipModal_<?= (int)$tip['id'] ?>" class="admin-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 10000; align-items: center; justify-content: center; text-align: left;" onclick="if(event.target === this) this.style.display='none'">
                  <div class="admin-modal-content" style="background: var(--admin-card-bg); border: 1px solid var(--admin-border-subtle); border-radius: 12px; width: 100%; max-width: 600px; padding: 1.75rem; position: relative;">
                    <button type="button" onclick="this.closest('.admin-modal').style.display='none'" style="position: absolute; top: 1rem; right: 1rem; background: transparent; border: none; color: var(--admin-text-secondary); cursor: pointer; font-size: 1.25rem;">&times;</button>
                    <h3 style="margin-top: 0; margin-bottom: 1.25rem; color: var(--admin-text-primary); font-size: 1.2rem;">Creator Tip Transaction #<?= (int)$tip['id'] ?></h3>
                    <div style="background: var(--admin-bg-surface); padding: 1.15rem; border-radius: 8px; margin-bottom: 1.25rem; font-size: 0.88rem; color: var(--admin-text-secondary); border: 1px solid var(--admin-border-subtle);">
                      <div style="margin-bottom: 0.55rem;"><strong>Platform Ref ID (Internal):</strong> <code style="color: #818cf8;"><?= htmlspecialchars($platformRef ?: 'N/A') ?></code></div>
                      <div style="margin-bottom: 0.55rem; word-break: break-all;"><strong>Donor On-Chain TXID:</strong> <code style="color: #38bdf8;"><?= htmlspecialchars($donorTxid ?: 'Not provided') ?></code></div>
                      <div style="margin-bottom: 0.55rem;"><strong>Recipient Author:</strong> <span style="color: var(--admin-text-primary);"><?= htmlspecialchars($tip['author_name'] ?? $tip['author_username'] ?? 'Author') ?></span></div>
                      <div style="margin-bottom: 0.55rem;"><strong>Donor:</strong> <span style="color: var(--admin-text-primary);"><?= htmlspecialchars($tip['tipper_name'] ?? 'Anonymous') ?></span></div>
                      <div style="margin-bottom: 0.55rem;"><strong>Gross Amount:</strong> <span style="color: #38bdf8; font-weight: 700;">$<?= number_format($grossVal, 2) ?> <?= htmlspecialchars($currVal) ?></span></div>
                      <div style="margin-bottom: 0.55rem;"><strong>Platform Fee:</strong> <span style="color: #f59e0b;">-$<?= number_format($feeVal, 2) ?></span></div>
                      <div style="margin-bottom: 0.55rem;"><strong>Net to Author:</strong> <span style="color: #10b981; font-weight: 700;">+$<?= number_format($netVal, 2) ?></span></div>
                      <div><strong>Status:</strong> <strong style="color: <?= $isCompleted ? '#10b981' : ($isRejected ? '#ef4444' : '#f59e0b') ?>;"><?= strtoupper($normStatus) ?></strong></div>
                    </div>
                    <div style="display: flex; gap: 0.65rem; justify-content: flex-end; flex-wrap: wrap;">
                      <button type="button" onclick="this.closest('.admin-modal').style.display='none'; openOnChainInspector(<?= (int)$tip['id'] ?>, <?= htmlspecialchars(json_encode($currVal), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($donorTxid), ENT_QUOTES, 'UTF-8') ?>, <?= $grossVal ?>, 'tip', <?= htmlspecialchars(json_encode($platformRef), ENT_QUOTES, 'UTF-8') ?>);" class="admin-btn admin-btn-outline admin-btn-sm" style="color: #38bdf8;">
                        ⚡ Verify On-Chain
                      </button>
                      <?php if (!$isCompleted): ?>
                        <form action="<?= url('/admin/advertisements/tips/verify/' . (int)$tip['id']) ?>" method="POST" style="margin: 0;">
                          <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm" style="background: #10b981; border-color: #10b981;">✓ Approve &amp; Credit Author</button>
                        </form>
                      <?php endif; ?>
                      <?php if (!$isRejected): ?>
                        <form action="<?= url('/admin/advertisements/tips/reject/' . (int)$tip['id']) ?>" method="POST" style="margin: 0;" onsubmit="return confirm('Reject this tip?');">
                          <button type="submit" class="admin-btn admin-btn-outline admin-btn-sm" style="color: #ef4444; border-color: rgba(239,68,68,0.35);">✗ Reject / Refund</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" style="text-align: center; padding: 2.5rem; color: var(--admin-text-secondary);">No creator tips match your current filter.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Payout Requests Section -->
  <div class="admin-table-wrap" style="padding: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
      <h3 style="font-size: 1.15rem; color: var(--admin-text-primary); margin: 0;">💸 Author Withdrawal Requests (Threshold: $50+)</h3>
      <span class="admin-pill-badge badge-warning"><?= count($payoutRequests ?? []) ?> Payouts Processed / Pending</span>
    </div>

    <table class="admin-table">
      <thead>
        <tr>
          <th>Author Member</th>
          <th>Amount Requested</th>
          <th>Destination Wallet</th>
          <th>Requested At</th>
          <th>Status</th>
          <th style="text-align: right;">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($payoutRequests)): ?>
          <?php foreach ($payoutRequests as $pr): ?>
            <tr>
              <td>
                <strong style="color: var(--admin-text-primary);"><?= htmlspecialchars($pr['username']) ?></strong>
                <div style="font-size: 0.75rem; color: var(--admin-text-secondary);"><?= htmlspecialchars($pr['email']) ?></div>
              </td>
              <td style="font-family: var(--admin-font-mono); font-weight: 800; color: #10b981;">
                $<?= number_format((float)$pr['amount'], 2) ?> <?= htmlspecialchars($pr['payout_currency']) ?>
              </td>
              <td>
                <code style="font-size: 0.75rem; color: #818cf8; word-break: break-all;"><?= htmlspecialchars($pr['payout_wallet']) ?></code>
              </td>
              <td>
                <?= \App\Core\DateHelper::render($pr['created_at'], 'M j, Y • g:i A', 'datetime') ?>
              </td>
              <td>
                <span class="admin-pill-badge <?= $pr['status'] === 'completed' ? 'badge-success' : ($pr['status'] === 'rejected' ? 'badge-danger' : 'badge-warning') ?>">
                  <?= ucfirst(htmlspecialchars($pr['status'])) ?>
                </span>
              </td>
              <td style="text-align: right;">
                <?php if ($pr['status'] === 'requested'): ?>
                  <button onclick="openProcessPayoutModal(<?= $pr['id'] ?>, '<?= htmlspecialchars($pr['amount']) ?>', '<?= htmlspecialchars($pr['payout_wallet']) ?>')" class="admin-btn admin-btn-primary admin-btn-sm" style="font-size: 0.72rem;">
                    Complete Payout
                  </button>
                <?php else: ?>
                  <span style="font-size: 0.75rem; color: var(--admin-text-secondary);">TXID: <?= htmlspecialchars(substr($pr['txid'] ?? '', 0, 12)) ?>...</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" style="text-align: center; padding: 2.5rem; color: var(--admin-text-secondary);">No author withdrawal requests pending.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<!-- Process Payout Modal -->
<div id="processPayoutModal" style="display: none; position: fixed; inset: 0; background: rgba(5,7,11,0.85); backdrop-filter: blur(8px); z-index: 9999; align-items: center; justify-content: center; padding: 1.5rem;">
  <div class="admin-card" style="width: 100%; max-width: 500px; padding: 2rem; border-radius: 16px; border: 1px solid var(--admin-border-main);">
    <h3 style="font-size: 1.25rem; color: var(--admin-text-primary); margin: 0 0 1rem 0;">Complete Author Crypto Payout</h3>
    <form id="processPayoutForm" method="POST" action="">
      <div style="margin-bottom: 1rem;">
        <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">Payout Amount</label>
        <div id="payout_modal_amount" style="font-size: 1.2rem; font-weight: 800; color: #10b981; font-family: var(--admin-font-mono);"></div>
      </div>
      <div style="margin-bottom: 1rem;">
        <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">Destination Wallet</label>
        <div id="payout_modal_wallet" style="font-size: 0.85rem; color: #38bdf8; font-family: var(--admin-font-mono); word-break: break-all;"></div>
      </div>
      <div style="margin-bottom: 1.25rem;">
        <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem;">Blockchain Transfer TXID *</label>
        <input type="text" name="payout_txid" class="admin-input" placeholder="Paste transaction hash after sending crypto..." required style="font-family: var(--admin-font-mono);">
      </div>
      <div style="flex-wrap: wrap; align-items: center; display: flex; justify-content: flex-end; gap: 0.75rem;">
        <button type="button" onclick="document.getElementById('processPayoutModal').style.display='none'" class="admin-btn admin-btn-outline">Cancel</button>
        <button type="submit" class="admin-btn admin-btn-primary">Mark as Paid &amp; Notify Creator ✓</button>
      </div>
    </form>
  </div>
</div>

<!-- On-Chain Forensic Inspector Modal -->
<div id="onChainInspectorModal" style="display: none; position: fixed; inset: 0; background: rgba(5,7,11,0.85); backdrop-filter: blur(8px); z-index: 9999; align-items: center; justify-content: center; padding: 1.5rem;">
  <div class="admin-card" style="width: 100%; max-width: 640px; padding: 2rem; border-radius: 16px; border: 1px solid var(--admin-border-main); max-height: 90vh; overflow-y: auto;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
      <h3 style="font-size: 1.2rem; color: var(--admin-text-primary); margin: 0; display: flex; align-items: center; gap: 0.5rem;">
        ⚡ Forensic On-Chain Transaction Inspector
      </h3>
      <button type="button" onclick="closeOnChainInspector()" style="background: none; border: none; color: var(--admin-text-secondary); cursor: pointer; font-size: 1.25rem; line-height: 1;">&times;</button>
    </div>

    <!-- Meta Details Summary -->
    <div style="background: var(--admin-bg-base); padding: 1rem; border-radius: 8px; border: 1px solid var(--admin-border-main); margin-bottom: 1.25rem; font-size: 0.85rem;">
      <div style="display: flex; justify-content: space-between; margin-bottom: 0.45rem;">
        <span style="color: var(--admin-text-secondary);">Submission ID:</span>
        <strong id="inspector_sub_id" style="color: var(--admin-text-primary);">-</strong>
      </div>
      <div id="inspector_ref_row" style="display: none; justify-content: space-between; align-items: center; margin-bottom: 0.45rem; gap: 0.5rem;">
        <span style="color: var(--admin-text-secondary);">Platform Ref ID (Internal):</span>
        <span style="display: inline-flex; align-items: center; gap: 0.35rem;">
          <code id="inspector_platform_ref" style="font-size: 0.75rem; color: #818cf8; font-weight: 700;">-</code>
          <button type="button" onclick="copyTextQuick(document.getElementById('inspector_platform_ref').innerText, this)" class="admin-btn admin-btn-outline admin-btn-sm" style="font-size: 0.62rem; padding: 0.08rem 0.3rem;" title="Copy Platform Ref ID">📋</button>
        </span>
      </div>
      <div style="display: flex; justify-content: space-between; margin-bottom: 0.45rem;">
        <span style="color: var(--admin-text-secondary);">Currency / Expected Amount:</span>
        <strong style="color: #10b981; font-family: var(--admin-font-mono);"><span id="inspector_coin">-</span> &bull; <span id="inspector_amount">-</span></strong>
      </div>
      <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
        <span style="color: var(--admin-text-secondary);">Donor On-Chain TXID:</span>
        <span style="display: inline-flex; align-items: center; gap: 0.35rem; max-width: 380px;">
          <code id="inspector_txid" style="font-size: 0.75rem; color: #38bdf8; max-width: 330px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: inline-block;">-</code>
          <button type="button" onclick="copyTextQuick(document.getElementById('inspector_txid').innerText, this)" class="admin-btn admin-btn-outline admin-btn-sm" style="font-size: 0.62rem; padding: 0.08rem 0.3rem;" title="Copy Donor TXID">📋</button>
        </span>
      </div>
    </div>

    <!-- Verification Loading Spinner -->
    <div id="inspector_loading" style="text-align: center; padding: 2rem 1rem;">
      <div style="color: #38bdf8; font-weight: 700; font-size: 0.95rem; margin-bottom: 0.5rem;">Connecting to blockchain RPC &amp; mempool nodes...</div>
      <div style="color: var(--admin-text-secondary); font-size: 0.8rem;">Querying decentralized ledger for confirmations, status, and payload timestamp.</div>
    </div>

    <!-- Verification Diagnostic Details -->
    <div id="inspector_content" style="display: none;">
      <div style="margin-bottom: 1.25rem; padding: 1rem; border-radius: 8px; border: 1px solid var(--admin-border-main); background: var(--admin-bg-base);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
          <span style="font-size: 0.82rem; font-weight: 700; color: var(--admin-text-secondary);">ON-CHAIN LEDGER STATUS:</span>
          <span id="inspector_status_badge" class="admin-pill-badge badge-warning">CHECKING</span>
        </div>
        <div id="inspector_message" style="color: var(--admin-text-primary); font-size: 0.88rem; margin-bottom: 0.75rem; line-height: 1.4;"></div>
        <div>
          <a id="inspector_explorer_link" href="#" target="_blank" class="admin-btn admin-btn-outline admin-btn-sm" style="color: #38bdf8; border-color: rgba(56,189,248,0.3); font-size: 0.75rem;">
            Open in Official Blockchain Explorer ↗
          </a>
        </div>
      </div>

      <!-- Raw Ledger Node Response (collapsible) -->
      <details style="margin-bottom: 1.5rem; font-size: 0.8rem; color: var(--admin-text-secondary);">
        <summary style="cursor: pointer; padding: 0.35rem 0; user-select: none;">View Raw Decentralized Ledger Response (JSON)</summary>
        <pre id="inspector_raw_data" style="margin-top: 0.5rem; padding: 0.75rem; background: rgba(0,0,0,0.3); border-radius: 6px; font-family: var(--admin-font-mono); font-size: 0.72rem; max-height: 140px; overflow-y: auto; color: #a5b4fc; white-space: pre-wrap; word-break: break-all;"></pre>
      </details>

      <!-- Action Decision Form Buttons -->
      <div style="flex-wrap: wrap; align-items: center; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; border-top: 1px solid var(--admin-border-main); padding-top: 1.25rem;">
        <button type="button" onclick="closeOnChainInspector()" class="admin-btn admin-btn-outline">Close</button>
        <div style="flex-wrap: wrap; align-items: center; display: flex; gap: 0.5rem;">
          <form id="inspectorRejectForm" method="POST" action="" onsubmit="return confirm('Reject this transaction and mark as unverified?');" style="margin: 0;">
            <button type="submit" id="inspectorRejectBtn" class="admin-btn admin-btn-outline" style="color: #ef4444; border-color: rgba(239,68,68,0.3);">Reject Payment</button>
          </form>
          <form id="inspectorApproveForm" method="POST" action="" onsubmit="return confirm('Confirm and approve this transaction now?');" style="margin: 0;">
            <input type="hidden" name="create_placement" value="1">
            <button type="submit" id="inspectorApproveBtn" class="admin-btn admin-btn-primary" style="background: #10b981; border-color: #10b981;">Approve &amp; Activate ✓</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function openNewAdModal() {
  document.getElementById('adminAdForm').reset();
  document.getElementById('ad_id').value = '';
  document.getElementById('ad_slot_location').value = 'header_banner';
  document.getElementById('ad_status').value = 'active';
  document.getElementById('modalAdTitle').innerText = 'Create New Ad Placement';
  document.getElementById('ad_preview_wrap').style.display = 'none';
  document.getElementById('adFormModal').style.display = 'flex';
}

function editAd(ad) {
  document.getElementById('adminAdForm').reset();
  document.getElementById('ad_id').value = ad.id;
  document.getElementById('ad_title').value = ad.title || '';
  document.getElementById('ad_slot_location').value = ad.slot_location || 'header_banner';
  document.getElementById('ad_cost_usd').value = ad.cost_usd || '';
  document.getElementById('ad_target_url').value = ad.target_url || '';
  document.getElementById('ad_image_url').value = ad.image_url || '';
  document.getElementById('ad_status').value = ad.status || 'active';
  document.getElementById('modalAdTitle').innerText = 'Edit Ad Campaign #' + ad.id;
  if (ad.image_url) {
    previewAdImage(ad.image_url);
  } else {
    document.getElementById('ad_preview_wrap').style.display = 'none';
  }
  document.getElementById('adFormModal').style.display = 'flex';
}

function previewAdImage(url) {
  const wrap = document.getElementById('ad_preview_wrap');
  const img = document.getElementById('ad_preview_img');
  if (url && url.length > 5) {
    img.src = url;
    wrap.style.display = 'block';
  } else {
    wrap.style.display = 'none';
  }
}

// MISTAKE-23 Direct File Upload Handler
async function handleAdCreativeUpload(fileInput) {
  if (!fileInput.files || !fileInput.files[0]) return;
  const file = fileInput.files[0];
  const formData = new FormData();
  formData.append('ad_image_file', file);

  const statusEl = document.getElementById('ad_upload_status');
  statusEl.innerText = 'Uploading...';
  statusEl.style.color = '#38bdf8';

  try {
    const res = await fetch('<?= url('/admin/advertisements/upload-image') ?>', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();
    if (data.success && data.image_url) {
      document.getElementById('ad_image_url').value = data.image_url;
      previewAdImage(data.image_url);
      statusEl.innerText = 'Upload complete! ✓';
      statusEl.style.color = '#10b981';
    } else {
      statusEl.innerText = data.error || 'Upload failed';
      statusEl.style.color = '#ef4444';
    }
  } catch (err) {
    statusEl.innerText = 'Upload error';
    statusEl.style.color = '#ef4444';
  }
}

function openProcessPayoutModal(id, amount, wallet) {
  document.getElementById('processPayoutForm').action = '<?= url('/admin/advertisements/payouts/process/') ?>' + id;
  document.getElementById('payout_modal_amount').innerText = '$' + amount + ' USD';
  document.getElementById('payout_modal_wallet').innerText = wallet;
  document.getElementById('processPayoutModal').style.display = 'flex';
}

function copyTextQuick(text, btn) {
  if (!text || text === '-' || text === 'Not provided') return;
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(text).then(() => {
      if (btn) {
        const orig = btn.innerText;
        btn.innerText = '✓';
        setTimeout(() => { btn.innerText = orig; }, 1200);
      }
    }).catch(() => {});
  }
}

function filterByPlatformRef(refNo) {
  const input = document.getElementById('tipSearchInput');
  if (input) {
    input.value = refNo || '';
    filterTipsTableLive();
    input.focus();
  }
}

function filterTipsTableLive() {
  const qEl = document.getElementById('tipSearchInput');
  const stEl = document.getElementById('tipStatusFilter');
  const curEl = document.getElementById('tipCurrencyFilter');
  const rows = document.querySelectorAll('#incomingTipsTable tbody tr.tip-queue-row');
  if (!rows.length) return;

  const q = (qEl ? qEl.value : '').trim().toLowerCase();
  const st = (stEl ? stEl.value : 'all').toLowerCase();
  const cur = (curEl ? curEl.value : 'ALL').toUpperCase();

  let visible = 0;
  rows.forEach(row => {
    const blob = row.getAttribute('data-search') || '';
    const rStatus = row.getAttribute('data-status') || '';
    const rCur = (row.getAttribute('data-currency') || '').toUpperCase();

    const okQ = !q || blob.indexOf(q) !== -1;
    const okSt = (st === 'all') || (rStatus === st);
    const okCur = (cur === 'ALL') || (rCur === cur);

    if (okQ && okSt && okCur) {
      row.style.display = '';
      visible++;
    } else {
      row.style.display = 'none';
    }
  });

  const badge = document.getElementById('tipsVisibleCountBadge');
  if (badge) {
    badge.innerText = visible + ' / ' + rows.length + ' Tips';
  }
}

// Forensic On-Chain Transaction Inspector (Supports both Sponsored Submissions & Creator Tips)
async function openOnChainInspector(subId, coin, txid, amountUsd, entityType, platformRef) {
  const kind = (entityType === 'tip') ? 'tip' : 'sponsored';
  const modal = document.getElementById('onChainInspectorModal');
  modal.style.display = 'flex';
  document.getElementById('inspector_sub_id').innerText = (kind === 'tip' ? 'Tip #' : 'Sponsored #') + subId;
  document.getElementById('inspector_coin').innerText = coin;
  document.getElementById('inspector_amount').innerText = '$' + parseFloat(amountUsd || 0).toFixed(2) + ' USD';
  document.getElementById('inspector_txid').innerText = txid || 'Not provided';
  document.getElementById('inspector_txid').title = txid || 'Not provided';

  const refRow = document.getElementById('inspector_ref_row');
  const refEl = document.getElementById('inspector_platform_ref');
  if (refRow && refEl) {
    if (platformRef && String(platformRef).trim() !== '') {
      refRow.style.display = 'flex';
      refEl.innerText = platformRef;
    } else {
      refRow.style.display = 'none';
      refEl.innerText = '-';
    }
  }

  const approveForm = document.getElementById('inspectorApproveForm');
  const rejectForm = document.getElementById('inspectorRejectForm');
  const approveBtn = document.getElementById('inspectorApproveBtn');
  const rejectBtn = document.getElementById('inspectorRejectBtn');

  if (kind === 'tip') {
    approveForm.action = '<?= url('/admin/advertisements/tips/verify/') ?>' + subId;
    rejectForm.action = '<?= url('/admin/advertisements/tips/reject/') ?>' + subId;
    if (approveBtn) approveBtn.innerText = 'Verify & Credit Author ✓';
    if (rejectBtn) rejectBtn.innerText = 'Reject / Refund Tip';
  } else {
    approveForm.action = '<?= url('/admin/sponsored/approve/') ?>' + subId;
    rejectForm.action = '<?= url('/admin/sponsored/reject/') ?>' + subId;
    if (approveBtn) approveBtn.innerText = 'Approve Placement ✓';
    if (rejectBtn) rejectBtn.innerText = 'Reject Submission';
  }

  const loading = document.getElementById('inspector_loading');
  const content = document.getElementById('inspector_content');
  loading.style.display = 'block';
  content.style.display = 'none';

  try {
    const formData = new FormData();
    formData.append('id', subId);
    formData.append('entity_type', kind);

    const endpoint = (kind === 'tip')
      ? '<?= url('/admin/advertisements/tips/verify-txid') ?>'
      : '<?= url('/admin/advertisements/verify-txid') ?>';

    const res = await fetch(endpoint, {
      method: 'POST',
      body: formData,
      credentials: 'same-origin'
    });
    const data = await res.json();

    loading.style.display = 'none';
    content.style.display = 'block';

    // Sync exact server-resolved donor TXID and internal Platform Ref ID
    if (data && data.submission) {
      if (data.submission.txid !== undefined) {
        const resolvedTx = data.submission.txid || 'Not provided';
        document.getElementById('inspector_txid').innerText = resolvedTx;
        document.getElementById('inspector_txid').title = resolvedTx;
      }
      if (refRow && refEl && data.submission.platform_ref) {
        refRow.style.display = 'flex';
        refEl.innerText = data.submission.platform_ref;
      }
    }

    if (data.success && data.verification) {
      const v = data.verification;
      const badge = document.getElementById('inspector_status_badge');
      if (v.status === 'confirmed') {
        badge.className = 'admin-pill-badge badge-success';
        badge.innerText = 'CONFIRMED ON-CHAIN (' + (v.confirmations || 1) + '+ confs)';
      } else if (v.status === 'unconfirmed' || v.status === 'pending') {
        badge.className = 'admin-pill-badge badge-warning';
        badge.innerText = 'PENDING IN MEMPOOL (' + (v.confirmations || 0) + ' confs)';
      } else if (v.status === 'not_found') {
        badge.className = 'admin-pill-badge badge-danger';
        badge.innerText = 'NOT FOUND ON-CHAIN';
      } else {
        badge.className = 'admin-pill-badge badge-info';
        badge.innerText = (v.status || 'CHECKED').toUpperCase();
      }

      document.getElementById('inspector_message').innerText = v.message || 'Transaction details retrieved.';
      const expLink = document.getElementById('inspector_explorer_link');
      if (expLink) {
        if (v.explorer_url && v.explorer_url !== '#') {
          expLink.href = v.explorer_url;
          expLink.style.display = 'inline-flex';
        } else {
          expLink.href = '#';
          expLink.style.display = 'none';
        }
      }
      document.getElementById('inspector_raw_data').innerText = JSON.stringify(v.raw_data || v, null, 2);
    } else {
      document.getElementById('inspector_status_badge').className = 'admin-pill-badge badge-danger';
      document.getElementById('inspector_status_badge').innerText = 'VERIFICATION FAILED';
      document.getElementById('inspector_message').innerText = data.message || 'Verification service could not complete inspection.';
    }
  } catch (err) {
    loading.style.display = 'none';
    content.style.display = 'block';
    document.getElementById('inspector_status_badge').className = 'admin-pill-badge badge-danger';
    document.getElementById('inspector_status_badge').innerText = 'NETWORK ERROR';
    document.getElementById('inspector_message').innerText = err.message || 'Network communication error.';
  }
}

function closeOnChainInspector() {
  document.getElementById('onChainInspectorModal').style.display = 'none';
}

// Live Pricing Engine API Ping
async function testLivePricingApi() {
  const testBox = document.getElementById('pricingApiTestResult');
  const msgEl = document.getElementById('pricingApiTestMsg');
  const gridEl = document.getElementById('pricingApiRatesGrid');

  testBox.style.display = 'block';
  msgEl.innerText = 'Pinging configured cryptocurrency pricing API...';
  gridEl.innerHTML = '';

  try {
    const res = await fetch('<?= url('/api/v1/pricing/test') ?>', { method: 'POST' });
    const data = await res.json();
    if (data.status === 'healthy' || data.success) {
      msgEl.innerHTML = '✅ <strong style="color: #10b981;">API Connected Successfully!</strong> Provider: ' + (data.provider || 'CoinGecko') + ' &bull; Latency: ' + (data.latency_ms || 0) + 'ms';
      if (data.rates) {
        let pills = '';
        for (const [coin, val] of Object.entries(data.rates)) {
          const numPrice = (typeof val === 'object' && val !== null) ? (val.price ?? 0) : Number(val);
          const change = (typeof val === 'object' && val !== null && val.change_24h !== undefined) ? Number(val.change_24h) : null;
          const changeBadge = (change !== null) 
            ? `<span style="font-size: 0.72rem; margin-left: 0.35rem; font-weight: 700; color: ${change >= 0 ? '#10b981' : '#ef4444'};">(${change >= 0 ? '+' : ''}${change.toFixed(2)}%)</span>` 
            : '';
          const formatted = isNaN(numPrice) ? '0.00' : Number(numPrice).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 4});
          pills += `<div style="flex-wrap: wrap; align-items: center; background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.25); padding: 0.45rem 0.85rem; border-radius: 8px; font-family: var(--admin-font-mono); font-size: 0.82rem; color: var(--admin-text-primary); display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;"><strong style="color: #10b981;">${coin}:</strong> <span>$${formatted}${changeBadge}</span></div>`;
        }
        gridEl.innerHTML = pills;
      }
    } else {
      msgEl.innerHTML = '⚠️ <strong style="color: #f59e0b;">' + (data.message || 'Provider warning') + '</strong>';
      if (data.rates) {
        let pills = '';
        for (const [coin, val] of Object.entries(data.rates)) {
          const numPrice = (typeof val === 'object' && val !== null) ? (val.price ?? 0) : Number(val);
          const formatted = isNaN(numPrice) ? '0.00' : Number(numPrice).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 4});
          pills += `<div style="background: rgba(245,158,11,0.1); border: 1px solid rgba(245,158,11,0.25); padding: 0.45rem 0.85rem; border-radius: 8px; font-family: var(--admin-font-mono); font-size: 0.82rem; color: var(--admin-text-primary);"><strong style="color: #f59e0b;">${coin} (Cached):</strong> $${formatted}</div>`;
        }
        gridEl.innerHTML = pills;
      }
    }
  } catch (err) {
    msgEl.innerHTML = '❌ <strong style="color: #ef4444;">Ping failed: ' + err.message + '</strong>';
  }
}
</script>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
