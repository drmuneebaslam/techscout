<?php require __DIR__ . '/../layouts/header.php'; ?>

<?php
  $adUrl = $adDirectUrl ?? 'https://omg10.com/4/11737440';
  $activeCat = $currentCategory ?? '';
  $activeEngine = $currentModel ?? '';
  $txtCount = (int)($promptTypeCounts['text'] ?? 0);
  $imgCount = (int)($promptTypeCounts['image'] ?? 0);
  $totalCopies = (int)($promptTypeCounts['total_copies'] ?? 0);
?>

<style>
  .ts-img-prompts-hero {
    text-align: center;
    margin-bottom: 2rem;
    padding: 2.25rem 1.5rem 2rem 1.5rem;
    border-radius: 20px;
    background: var(--ts-bg-surface);
    border: 1px solid var(--ts-border-main);
  }
  [data-theme="light"] .ts-img-prompts-hero,
  .theme-light .ts-img-prompts-hero {
    background: linear-gradient(180deg, #ffffff 0%, #fdf2f8 100%);
    border-color: rgba(236, 72, 153, 0.16);
    box-shadow: 0 12px 35px rgba(15, 23, 42, 0.05);
  }
  .ts-prompt-mode-switcher {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.45rem;
    border-radius: 9999px;
    background: var(--ts-bg-surface-elevated);
    border: 1px solid var(--ts-border-main);
    margin-top: 1.5rem;
    flex-wrap: wrap;
    justify-content: center;
  }
  .ts-mode-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.65rem 1.45rem;
    border-radius: 9999px;
    font-size: 0.92rem;
    font-weight: 800;
    text-decoration: none;
    transition: all 0.2s ease;
    color: var(--ts-text-secondary);
    border: 1px solid transparent;
  }
  .ts-mode-btn:hover {
    color: var(--ts-text-primary);
    transform: translateY(-1px);
  }
  .ts-mode-btn.is-text-cta {
    background: rgba(14, 165, 233, 0.12);
    color: var(--ts-primary);
    border-color: rgba(14, 165, 233, 0.35);
  }
  .ts-mode-btn.is-text-cta:hover {
    background: linear-gradient(135deg, #0ea5e9, #6366f1);
    color: #ffffff;
    border-color: transparent;
  }
  .ts-mode-btn.is-active-image {
    background: linear-gradient(135deg, #ec4899, #8b5cf6);
    color: #ffffff;
    box-shadow: 0 6px 20px rgba(236, 72, 153, 0.35);
  }
  .ts-mode-count {
    font-size: 0.72rem;
    font-weight: 800;
    padding: 0.12rem 0.5rem;
    border-radius: 9999px;
    background: rgba(255, 255, 255, 0.2);
  }
  .ts-mode-btn.is-text-cta .ts-mode-count {
    background: rgba(14, 165, 233, 0.16);
  }
  .ts-prompts-subnav {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.6rem;
    margin-top: 1rem;
    flex-wrap: wrap;
  }
</style>

<div class="container" style="padding-top: 2rem; margin-bottom: 5rem;">
  
  <!-- Breadcrumbs Hierarchy -->
  <div style="font-size: 0.85rem; color: var(--ts-text-muted); margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
    <a href="<?= url('/prompts') ?>" style="color: var(--ts-text-secondary); text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;" class="ts-breadcrumb-link">
      <i data-lucide="terminal" style="width: 14px; height: 14px; color: var(--ts-primary);"></i>
      <span>Text Prompts</span>
    </a>
    <span>&rsaquo;</span>
    <a href="<?= url('/prompts/images') ?>" style="color: #ec4899; text-decoration: none; font-weight: 600;" class="ts-breadcrumb-link">
      <span>AI Image Prompts</span>
    </a>
    <?php if (!empty($categoryInfo)): ?>
      <span>&rsaquo;</span>
      <span style="color: var(--ts-text-primary); font-weight: 700;"><?= htmlspecialchars($categoryInfo['name']) ?></span>
    <?php endif; ?>
  </div>

  <!-- Header Banner -->
  <div class="ts-img-prompts-hero">
    <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(236,72,153,0.12); border: 1px solid rgba(236,72,153,0.3); padding: 0.35rem 0.95rem; border-radius: 20px; margin-bottom: 0.75rem;">
      <span style="font-size: 1rem;">🎨</span>
      <span style="font-size: 0.8rem; font-weight: 800; color: #ec4899; text-transform: uppercase; letter-spacing: 0.05em;">AI Image Prompts Gallery</span>
    </div>
    
    <h1 style="font-size: clamp(2rem, 4vw, 2.85rem); font-weight: 900; margin-bottom: 0.5rem; letter-spacing: -0.02em; color: var(--ts-text-primary);">
      Visual Generation Image Prompts
    </h1>
    <p style="color: var(--ts-text-secondary); max-width: 680px; margin: 0 auto; font-size: 1.02rem; line-height: 1.6;">
      Click any image showcase to open the complete prompt, customize variables, and copy high-fidelity prompts for Midjourney, Flux.1, DALL-E 3, and SDXL.
    </p>

    <!-- Primary 2-Type Prompt Switcher -->
    <div class="ts-prompt-mode-switcher">
      <a href="<?= url('/prompts') ?>"
         onclick="if(window.tsTrackEvent){window.tsTrackEvent('prompt_mode_switch',{mode:'text'});}"
         class="ts-mode-btn is-text-cta">
        <i data-lucide="terminal" style="width: 17px; height: 17px;"></i>
        <span>Text Prompts</span>
        <?php if ($txtCount > 0): ?><span class="ts-mode-count"><?= number_format($txtCount) ?></span><?php endif; ?>
      </a>

      <a href="<?= url('/prompts/images') ?>"
         onclick="if(window.tsTrackEvent){window.tsTrackEvent('prompt_mode_switch',{mode:'image'});}"
         class="ts-mode-btn is-active-image">
        <i data-lucide="palette" style="width: 17px; height: 17px;"></i>
        <span>AI Image Prompts</span>
        <?php if ($imgCount > 0): ?><span class="ts-mode-count"><?= number_format($imgCount) ?></span><?php endif; ?>
      </a>
    </div>

    <div class="ts-prompts-subnav">
      <a href="<?= url('/prompts/images/categories') ?>" class="ts-btn ts-btn-sm ts-btn-outline" style="border-radius: 999px; font-size: 0.8rem;">
        📁 Image Categories &amp; Counts
      </a>
      <a href="<?= url('/prompts/categories') ?>" class="ts-btn ts-btn-sm ts-btn-outline" style="border-radius: 999px; font-size: 0.8rem;">
        📚 All Prompt Categories
      </a>
    </div>
  </div>

  <!-- Specialized Engine Filter Bar -->
  <div style="display: flex; justify-content: center; gap: 0.5rem; margin-bottom: 1.5rem; flex-wrap: wrap;">
    <a href="<?= url('/prompts/images') ?>" 
       class="ts-badge <?= (empty($activeCat) && empty($activeEngine)) ? 'ts-badge-pink' : 'ts-badge-cyan' ?>" 
       style="padding: 0.45rem 1rem; font-size: 0.85rem; text-decoration: none; border-radius: 20px; font-weight: 700;">
      🌟 All Engines
    </a>
    <a href="<?= url('/prompts/images?category=flux') ?>" 
       class="ts-badge <?= ($activeCat === 'flux') ? 'ts-badge-pink' : 'ts-badge-cyan' ?>" 
       style="padding: 0.45rem 1rem; font-size: 0.85rem; text-decoration: none; border-radius: 20px; font-weight: 700;">
      ⚡ Flux.1 Dev/Schnell
    </a>
    <a href="<?= url('/prompts/images?category=midjourney') ?>" 
       class="ts-badge <?= ($activeCat === 'midjourney') ? 'ts-badge-pink' : 'ts-badge-cyan' ?>" 
       style="padding: 0.45rem 1rem; font-size: 0.85rem; text-decoration: none; border-radius: 20px; font-weight: 700;">
      🔮 Midjourney v6
    </a>
    <a href="<?= url('/prompts/images?category=dall-e') ?>" 
       class="ts-badge <?= ($activeCat === 'dall-e') ? 'ts-badge-pink' : 'ts-badge-cyan' ?>" 
       style="padding: 0.45rem 1rem; font-size: 0.85rem; text-decoration: none; border-radius: 20px; font-weight: 700;">
      🎨 DALL-E 3
    </a>
    <a href="<?= url('/prompts/images?category=stable-diffusion') ?>" 
       class="ts-badge <?= ($activeCat === 'stable-diffusion') ? 'ts-badge-pink' : 'ts-badge-cyan' ?>" 
       style="padding: 0.45rem 1rem; font-size: 0.85rem; text-decoration: none; border-radius: 20px; font-weight: 700;">
      🌊 Stable Diffusion XL
    </a>
    <a href="<?= url('/prompts/images/categories') ?>" 
       class="ts-badge ts-badge-gold" 
       style="padding: 0.45rem 1.1rem; font-size: 0.85rem; text-decoration: none; border-radius: 20px; font-weight: 800; display: inline-flex; align-items: center; gap: 0.35rem;">
      <i data-lucide="folder" style="width: 14px; height: 14px;"></i>
      <span>All Image Categories (with counts) ↗</span>
    </a>
  </div>

  <!-- Search & Filter HUD -->
  <div class="ts-card" style="margin-bottom: 2rem; padding: 1rem 1.25rem; background: var(--ts-bg-surface); border: 1px solid var(--ts-border-main); border-radius: 12px;">
    <form method="GET" action="<?= url('/prompts/images') ?>" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
      <?php if (!empty($activeCat)): ?>
        <input type="hidden" name="category" value="<?= htmlspecialchars($activeCat) ?>">
      <?php endif; ?>
      <div style="flex: 1; min-width: 240px; position: relative;">
        <i data-lucide="search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--ts-text-tertiary);"></i>
        <input type="text" name="search" value="<?= htmlspecialchars($currentSearch ?? '') ?>" placeholder="Search visual style tokens, camera gear, lighting, aspect ratios..." 
               style="width: 100%; background: var(--ts-bg-surface-elevated); border: 1px solid var(--ts-border-main); border-radius: 8px; padding: 0.55rem 2rem 0.55rem 2.2rem; color: var(--ts-text-primary); font-size: 0.88rem;">
      </div>

      <div style="display: flex; gap: 0.6rem; align-items: center;">
        <select name="sort" onchange="this.form.submit()" style="background: var(--ts-bg-surface-elevated); border: 1px solid var(--ts-border-main); border-radius: 8px; padding: 0.55rem 0.85rem; color: var(--ts-success); font-weight: 600; font-size: 0.85rem; cursor: pointer;">
          <option value="popular" <?= ($currentSort ?? 'popular') === 'popular' ? 'selected' : '' ?>>Most Copied ⚡</option>
          <option value="trending" <?= ($currentSort ?? '') === 'trending' ? 'selected' : '' ?>>Trending Now 🔥</option>
          <option value="latest" <?= ($currentSort ?? '') === 'latest' ? 'selected' : '' ?>>Recently Added</option>
        </select>
        <button type="submit" class="ts-btn ts-btn-primary ts-btn-sm" style="padding: 0.55rem 1rem;">Filter</button>
      </div>
    </form>
  </div>

  <!-- UNIFIED DUAL-THEME VISUAL IMAGE PROMPTS GRID -->
  <div class="ts-visual-prompt-grid" id="aiImagePromptsGrid">
    <?php if (!empty($prompts)): ?>
      <?php foreach ($prompts as $p): ?>
        <?php
          $imageUrl = !empty($p['featured_image_url']) ? image_url($p['featured_image_url']) : '';
          $models = !empty($p['target_models']) ? (is_array($p['target_models']) ? $p['target_models'] : json_decode((string)$p['target_models'], true)) : ['Flux.1'];
          $primaryModel = (is_array($models) && !empty($models[0])) ? (string)$models[0] : 'Flux.1';
          $singlePromptUrl = url('/prompts/' . $p['slug']);
          $notes = json_decode($p['internal_notes'] ?? '{}', true) ?: [];
          $aspectRatio = $notes['aspect_ratio'] ?? ($p['aspect_ratio'] ?? '');
        ?>
        <a href="<?= $singlePromptUrl ?>" class="ts-visual-prompt-card">
          <div class="ts-vpc-media">
            <?php if (!empty($imageUrl) && $imageUrl !== 'https://funwithcoding.free.nf/' && $imageUrl !== url('/')): ?>
              <img src="<?= htmlspecialchars($imageUrl) ?>" alt="<?= htmlspecialchars($p['title']) ?>" loading="lazy" class="ts-vpc-img">
            <?php else: ?>
              <div class="ts-vpc-placeholder">
                <span style="font-size: 2.5rem;">🎨</span>
                <span><?= htmlspecialchars($primaryModel) ?></span>
              </div>
            <?php endif; ?>

            <div class="ts-vpc-media-badges">
              <span class="ts-vpc-engine-pill"><?= htmlspecialchars($primaryModel) ?></span>
              <?php if (!empty($aspectRatio)): ?>
                <span class="ts-vpc-ar-pill">--ar <?= htmlspecialchars($aspectRatio) ?></span>
              <?php endif; ?>
            </div>
          </div>

          <div class="ts-vpc-body">
            <div class="ts-vpc-cat-row">
              <span class="ts-vpc-cat-chip" title="<?= htmlspecialchars($p['category_name'] ?? 'Image Prompt') ?>">
                <?= htmlspecialchars($p['category_name'] ?? 'Image Prompt') ?>
              </span>
            </div>

            <h3 class="ts-vpc-title"><?= htmlspecialchars($p['title']) ?></h3>

            <div class="ts-vpc-footer">
              <span class="ts-vpc-copies">
                <i data-lucide="copy" style="width: 12px; height: 12px;"></i>
                <span><?= number_format((int)($p['copy_count'] ?? 0)) ?> copies</span>
              </span>
              <span class="ts-vpc-cta">
                <span>View Prompt</span>
                <i data-lucide="arrow-right" style="width: 12px; height: 12px;"></i>
              </span>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="ts-card" style="grid-column: 1 / -1; text-align: center; padding: 4rem 1.5rem;">
        <i data-lucide="palette" style="width: 52px; height: 52px; color: #ec4899; margin-bottom: 1rem;"></i>
        <h3 style="font-size: 1.35rem; margin-bottom: 0.5rem;">No AI Image Prompts in this Filter</h3>
        <p style="color: var(--ts-text-secondary); max-width: 480px; margin: 0 auto 1.5rem auto;">
          Try adjusting your search tokens or explore all image prompts across all AI engines.
        </p>
        <a href="<?= url('/prompts/images') ?>" class="ts-btn ts-btn-outline">Clear Filters</a>
      </div>
    <?php endif; ?>
  </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) lucide.createIcons();
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
