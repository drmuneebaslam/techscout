<?php require __DIR__ . '/../layouts/header.php'; ?>

<?php
$isImageEngine = (($prompt['prompt_type'] ?? '') === 'image');
$notes = json_decode($prompt['internal_notes'] ?? '{}', true) ?: [];

$allImages = [];
$featuredImage = !empty($prompt['featured_image_url']) ? image_url($prompt['featured_image_url']) : '';
if (!empty($featuredImage) && $featuredImage !== 'https://funwithcoding.free.nf/' && $featuredImage !== url('/')) {
    $allImages[] = ['image_url' => $featuredImage, 'caption' => 'Master Generation / Architecture Sample'];
}
if (!empty($galleryImages)) {
    foreach ($galleryImages as $gi) {
        $giUrl = image_url($gi['image_url']);
        if ($giUrl !== $featuredImage) {
            $allImages[] = ['image_url' => $giUrl, 'caption' => $gi['caption'] ?? 'Visual Reference Sample'];
        }
    }
}
$hasGallery = !empty($allImages);
$adUrl = $adDirectUrl ?? 'https://omg10.com/4/11737440';

// Multi-taxonomy relationship (Primary + Secondary Categories)
$entityKind = $isImageEngine ? 'image_prompt' : 'prompt';
$promptCategoryBaseUrl = $isImageEngine ? url('/prompts/images') : url('/prompts');
$contentCategories = [];
try {
    $contentCategories = \App\Core\Database::query(
        "SELECT cat.id, cat.name, cat.slug, cat.icon_name, cat.color_hex, cc.is_primary 
         FROM content_categories cc 
         JOIN categories cat ON cc.category_id = cat.id 
         WHERE cc.content_id = ? 
         ORDER BY cc.is_primary DESC, cat.name ASC",
        [$prompt['id']]
    );
} catch (\Throwable $e) {}

$primaryCategory = null;
$secondaryCategories = [];
$seenCatIds = [];
foreach ($contentCategories as $cc) {
    $cid = (int)$cc['id'];
    if ((int)$cc['is_primary'] === 1 && !$primaryCategory) {
        $primaryCategory = $cc;
        $seenCatIds[$cid] = true;
    } elseif (empty($seenCatIds[$cid])) {
        $secondaryCategories[] = $cc;
        $seenCatIds[$cid] = true;
    }
}
if (!$primaryCategory && !empty($prompt['category_name'])) {
    $primaryCategory = [
        'id' => (int)($prompt['category_id'] ?? 0),
        'name' => $prompt['category_name'],
        'slug' => $prompt['category_slug'] ?? '',
        'icon_name' => 'terminal',
        'color_hex' => '#10b981'
    ];
    if ($primaryCategory['id'] > 0) {
        $seenCatIds[$primaryCategory['id']] = true;
    }
}

// Also merge secondary categories from content_secondary_categories if present
if (\App\Models\Content::hasSecondaryCategoriesTable()) {
    try {
        $extraSecondary = \App\Core\Database::query(
            "SELECT cat.id, cat.name, cat.slug, cat.icon_name, cat.color_hex
             FROM content_secondary_categories csc
             JOIN categories cat ON csc.category_id = cat.id
             WHERE csc.content_id = ?
             ORDER BY cat.name ASC",
            [$prompt['id']]
        );
        foreach ($extraSecondary as $sec) {
            $cid = (int)$sec['id'];
            if (empty($seenCatIds[$cid])) {
                $secondaryCategories[] = $sec;
                $seenCatIds[$cid] = true;
            }
        }
    } catch (\Throwable $e) {}
}

// Related Prompts (matches primary & secondary categories + falls back to popular prompts of same type)
$relatedPrompts = [];
try {
    $relatedPrompts = \App\Models\Content::getRelatedPrompts(
        (int)$prompt['id'],
        $isImageEngine,
        (int)($primaryCategory['id'] ?? $prompt['category_id'] ?? 0),
        array_map(fn($sc) => (int)$sc['id'], $secondaryCategories),
        4
    );
} catch (\Throwable $e) {}
?>

<div class="container" style="padding-top: 2rem; margin-bottom: 5rem;">
  <div style="max-width: 960px; margin: 0 auto;">

    <!-- Category & Subcategory Breadcrumbs Hierarchy -->
    <div style="font-size: 0.85rem; color: var(--ts-text-muted); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
      <a href="<?= $promptCategoryBaseUrl ?>" style="color: var(--ts-text-secondary); text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;" class="ts-breadcrumb-link">
        <i data-lucide="<?= $isImageEngine ? 'image' : 'terminal' ?>" style="width: 14px; height: 14px; color: var(--ts-primary);"></i>
        <span><?= $isImageEngine ? 'Image Prompts' : 'Text Prompts' ?></span>
      </a>
      <span>&rsaquo;</span>
      <?php if (!empty($prompt['parent_category_name']) && !empty($prompt['parent_category_slug'])): ?>
        <?php 
          $parentUrl = ($prompt['parent_category_slug'] === 'ai-image-prompts')
            ? url('/prompts/images')
            : ($promptCategoryBaseUrl . '?category=' . urlencode($prompt['parent_category_slug']));
        ?>
        <a href="<?= $parentUrl ?>" style="color: var(--ts-text-secondary); text-decoration: none;" class="ts-breadcrumb-link">
          <?= htmlspecialchars($prompt['parent_category_name']) ?>
        </a>
        <span>&rsaquo;</span>
      <?php endif; ?>
      <?php if (!empty($prompt['category_slug'])): ?>
        <a href="<?= $promptCategoryBaseUrl . '?category=' . urlencode($prompt['category_slug']) ?>" style="color: var(--ts-primary); font-weight: 700; text-decoration: none;" class="ts-breadcrumb-link">
          <?= htmlspecialchars($prompt['category_name'] ?? 'Library') ?>
        </a>
        <span>&rsaquo;</span>
      <?php endif; ?>
      <span style="color: var(--ts-text-primary); font-weight: 700;"><?= htmlspecialchars($prompt['title']) ?></span>
    </div>

    <!-- Prompt Header -->
    <div style="margin-bottom: 2rem;">
      <div style="display: flex; gap: 0.5rem; align-items: center; margin-bottom: 0.75rem; flex-wrap: wrap;">
        <span class="ts-badge <?= $isImageEngine ? 'ts-badge-pink' : 'ts-badge-green' ?>" style="font-weight: 800;">
          <?= $isImageEngine ? '🎨 Image Prompt' : '⚡ Text Prompt' ?>
        </span>

        <?php if (!empty($primaryCategory['name']) && !empty($primaryCategory['slug'])): ?>
          <a href="<?= $promptCategoryBaseUrl . '?category=' . urlencode($primaryCategory['slug']) ?>" class="ts-badge ts-badge-cyan" style="text-decoration: none; font-weight: 700;" title="Filter <?= $isImageEngine ? 'Image' : 'Text' ?> Prompts by <?= htmlspecialchars($primaryCategory['name']) ?>">
            ⭐ <?= htmlspecialchars($primaryCategory['name']) ?>
          </a>
        <?php endif; ?>

        <?php foreach ($secondaryCategories as $secCat): ?>
          <a href="<?= $promptCategoryBaseUrl . '?category=' . urlencode($secCat['slug']) ?>" class="ts-badge ts-badge-indigo" style="text-decoration: none; font-size: 0.76rem;" title="Filter <?= $isImageEngine ? 'Image' : 'Text' ?> Prompts by <?= htmlspecialchars($secCat['name']) ?>">
            #<?= htmlspecialchars($secCat['name']) ?>
          </a>
        <?php endforeach; ?>

        <?php if (!empty($primaryCategory['id'])): ?>
          <button type="button" class="ts-btn ts-btn-outline ts-btn-sm" style="padding: 0.15rem 0.65rem; font-size: 0.74rem; border-radius: 9999px;" onclick="quickFollowCategory(<?= (int)$primaryCategory['id'] ?>, this)">
            <i data-lucide="bell" style="width: 11px; height: 11px;"></i>
            <span>Follow <?= htmlspecialchars($primaryCategory['name']) ?></span>
          </button>
        <?php endif; ?>

        <?php if (!empty($prompt['custom_badge'])): ?>
          <span class="ts-badge ts-badge-amber"><?= htmlspecialchars($prompt['custom_badge']) ?></span>
        <?php endif; ?>
      </div>

      <h1 style="font-size: clamp(1.85rem, 3.5vw, 2.5rem); margin-bottom: 0.6rem; line-height: 1.25; font-family: 'Outfit', sans-serif; font-weight: 800; color: var(--ts-text-primary);">
        <?= htmlspecialchars($prompt['title']) ?>
      </h1>

      <div style="font-size: 0.82rem; color: var(--ts-text-tertiary); margin-bottom: 1rem; display: flex; gap: 0.85rem; flex-wrap: wrap; align-items: center;">
        <span>Published <?= \App\Core\DateHelper::render($prompt['created_at'] ?? 'now', 'M j, Y • g:i A', 'datetime') ?></span>
        <?php if (!empty($prompt['updated_at']) && strtotime($prompt['updated_at']) > strtotime($prompt['created_at'] ?? 'now') + 60): ?>
          <span style="color: #38bdf8;">&bull; Updated <?= \App\Core\DateHelper::render($prompt['updated_at'], 'M j, Y • g:i A', 'datetime') ?></span>
        <?php endif; ?>
        <span>&bull; <i data-lucide="copy" style="width: 12px; height: 12px; display: inline;"></i> <strong id="prompt-header-copy-count"><?= number_format((int)($prompt['copy_count'] ?? 0)) ?></strong> copies</span>
        <span>&bull; ❤️ <strong id="prompt-header-reaction-count"><?= number_format((int)($totalReactions ?? $prompt['reaction_count'] ?? 0)) ?></strong> reactions</span>
        <span>&bull; 🔖 <strong id="prompt-header-save-count" class="js-prompt-save-count"><?= number_format((int)($bookmarkCount ?? $prompt['bookmark_count'] ?? 0)) ?></strong> saves</span>
        <?php if (!empty($prompt['quality_score'])): ?>
          <span style="color: #10b981; font-weight: 700;">&bull; <?= number_format((float)$prompt['quality_score'], 1) ?>% Quality Benchmark</span>
        <?php endif; ?>
      </div>

      <p style="color: var(--ts-text-secondary); font-size: 1.05rem; line-height: 1.6; margin: 0;">
        <?= htmlspecialchars($prompt['summary']) ?>
      </p>
    </div>

    <!-- 1. Visual Showcase & Image Lightbox (Universal Multi-Image Gallery) -->
    <?php if ($hasGallery): ?>
      <div class="ts-card" style="margin-bottom: 2.25rem; padding: 1.25rem; border-radius: 16px; background: var(--ts-bg-surface); border: 1px solid var(--ts-border-main);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
          <div style="font-weight: 700; font-size: 0.95rem; color: var(--ts-text-primary); display: flex; align-items: center; gap: 0.5rem;">
            <i data-lucide="image" style="width: 18px; height: 18px; color: #ec4899;"></i>
            <span><?= $isImageEngine ? 'Visual Render Samples' : 'Architecture & Workflow Visuals' ?> (<?= count($allImages) ?> <?= count($allImages) === 1 ? 'Asset' : 'Assets' ?>)</span>
          </div>
          <button type="button" class="ts-btn ts-btn-outline ts-btn-sm" onclick="handleShowcaseImageClick(0)">
            <i data-lucide="maximize-2" style="width: 13px; height: 13px;"></i> Lightbox Zoom
          </button>
        </div>

        <style>
        .main-gallery-viewport {
          position: relative;
          border-radius: 14px;
          overflow: hidden;
          max-height: 520px;
          background: #090d16;
          border: 1px solid rgba(148, 163, 184, 0.15);
          text-align: center;
          cursor: pointer;
          transition: background-color 0.25s ease, border-color 0.25s ease;
        }
        [data-theme="light"] .main-gallery-viewport,
        .theme-light .main-gallery-viewport,
        html[data-theme="light"] .main-gallery-viewport,
        body.theme-light .main-gallery-viewport {
          background: #f1f5f9 !important;
          border-color: rgba(203, 213, 225, 0.9) !important;
        }
        .main-gallery-caption-bar {
          position: absolute;
          bottom: 0;
          left: 0;
          right: 0;
          background: linear-gradient(to top, rgba(7, 10, 18, 0.96) 0%, rgba(7, 10, 18, 0.72) 65%, transparent 100%);
          backdrop-filter: blur(10px);
          -webkit-backdrop-filter: blur(10px);
          padding: 1.25rem 1.15rem 0.95rem 1.15rem;
          text-align: left;
          display: flex;
          justify-content: space-between;
          align-items: flex-end;
          gap: 0.75rem;
          transition: all 0.3s ease;
        }
        [data-theme="light"] .main-gallery-caption-bar,
        .theme-light .main-gallery-caption-bar,
        html[data-theme="light"] .main-gallery-caption-bar,
        body.theme-light .main-gallery-caption-bar {
          background: linear-gradient(to top, rgba(255, 255, 255, 0.98) 0%, rgba(248, 250, 252, 0.88) 65%, transparent 100%) !important;
          border-top: 1px solid rgba(203, 213, 225, 0.85) !important;
        }
        #main-gallery-caption {
          font-size: 0.9rem;
          font-weight: 600;
          color: #f8fafc !important;
          line-height: 1.45;
          text-shadow: 0 1px 4px rgba(0, 0, 0, 0.8);
        }
        [data-theme="light"] #main-gallery-caption,
        .theme-light #main-gallery-caption,
        html[data-theme="light"] #main-gallery-caption,
        body.theme-light #main-gallery-caption {
          color: #0f172a !important;
          font-weight: 700 !important;
          text-shadow: none !important;
        }
        </style>

        <!-- Hero Primary Image Viewport: Clicking triggers Popunder Ad AND Lightbox -->
        <div class="main-gallery-viewport" onclick="handleShowcaseImageClick(0)">
          <img id="main-gallery-img" src="<?= htmlspecialchars($allImages[0]['image_url']) ?>" alt="<?= htmlspecialchars($prompt['title']) ?>" style="max-height: 520px; width: 100%; object-fit: contain; transition: transform 0.35s ease;">
          <div class="main-gallery-caption-bar">
            <span id="main-gallery-caption">
              <?= htmlspecialchars($allImages[0]['caption'] ?? $prompt['title']) ?>
            </span>
            <span class="ts-badge ts-badge-cyan" style="font-size: 0.72rem; backdrop-filter: blur(8px); flex-shrink: 0;">
              🔍 Click to Enlarge (HD)
            </span>
          </div>
        </div>

        <!-- Thumbnail Strip if Multiple Images Exist -->
        <?php if (count($allImages) > 1): ?>
          <script>
          window.switchMainGalleryImg = function(idx, imgUrl, caption) {
              var mainImg = document.getElementById('main-gallery-img');
              var mainCaption = document.getElementById('main-gallery-caption');
              if (mainImg) {
                  mainImg.style.opacity = '0.2';
                  setTimeout(function() {
                      mainImg.src = imgUrl;
                      mainImg.style.opacity = '1';
                  }, 120);
              }
              if (mainCaption) {
                  mainCaption.textContent = caption || '';
              }
              document.querySelectorAll('.gallery-thumb-item').forEach(function(el) {
                  el.style.borderColor = 'var(--ts-border-subtle)';
              });
              var activeThumb = document.querySelector('.gallery-thumb-item[data-idx="' + idx + '"]');
              if (activeThumb) {
                  activeThumb.style.borderColor = 'var(--ts-primary)';
              }
          };
          </script>
          <div style="display: flex; gap: 0.75rem; margin-top: 1rem; overflow-x: auto; padding-bottom: 0.5rem;">
            <?php foreach ($allImages as $idx => $img): ?>
              <div onclick="window.switchMainGalleryImg(<?= (int)$idx ?>, <?= htmlspecialchars(json_encode($img['image_url']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($img['caption'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)" style="width: 80px; height: 80px; border-radius: 8px; overflow: hidden; border: 2px solid <?= $idx === 0 ? 'var(--ts-primary)' : 'var(--ts-border-subtle)' ?>; cursor: pointer; flex-shrink: 0; transition: border-color 0.2s ease;" class="gallery-thumb-item" data-idx="<?= (int)$idx ?>">
                <img src="<?= htmlspecialchars($img['image_url']) ?>" alt="Thumb" style="width: 100%; height: 100%; object-fit: cover;">
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <!-- 2. Generation & Hyperparameters HUD (Optional & Fully Customizable) -->
    <?php 
    $paramsConfig = [];
    if (!empty($prompt['parameters_json'])) {
        $paramsConfig = json_decode($prompt['parameters_json'], true) ?: [];
    }
    $mergedNotes = array_merge($notes, $paramsConfig);

    $showParamsBlock = !isset($mergedNotes['show_parameters']) || ($mergedNotes['show_parameters'] !== false && $mergedNotes['show_parameters'] !== '0' && $mergedNotes['show_parameters'] !== 0);
    $showModels = (!isset($mergedNotes['show_models']) || ($mergedNotes['show_models'] !== false && $mergedNotes['show_models'] !== '0')) && !empty($models) && count($models) > 0;
    
    $aspectRatioVal = !empty($mergedNotes['aspect_ratio']) ? $mergedNotes['aspect_ratio'] : ($prompt['aspect_ratio'] ?? '');
    $showAspectRatio = (!isset($mergedNotes['show_aspect_ratio']) || ($mergedNotes['show_aspect_ratio'] !== false && $mergedNotes['show_aspect_ratio'] !== '0')) && !empty($aspectRatioVal);

    $negativePromptVal = !empty($mergedNotes['negative_prompt']) ? $mergedNotes['negative_prompt'] : ($prompt['negative_prompt'] ?? '');
    $showNegativePrompt = (!isset($mergedNotes['show_negative_prompt']) || ($mergedNotes['show_negative_prompt'] !== false && $mergedNotes['show_negative_prompt'] !== '0')) && $isImageEngine && !empty($negativePromptVal);

    $showTemperature = (!isset($mergedNotes['show_temperature']) || ($mergedNotes['show_temperature'] !== false && $mergedNotes['show_temperature'] !== '0')) && !$isImageEngine && !empty($mergedNotes['temperature']);
    $showTopP = (!isset($mergedNotes['show_top_p']) || ($mergedNotes['show_top_p'] !== false && $mergedNotes['show_top_p'] !== '0')) && !$isImageEngine && !empty($mergedNotes['top_p']);
    
    $difficultyVal = !empty($mergedNotes['difficulty']) ? $mergedNotes['difficulty'] : ($prompt['difficulty_level'] ?? '');
    $showDifficulty = (!isset($mergedNotes['show_difficulty']) || ($mergedNotes['show_difficulty'] !== false && $mergedNotes['show_difficulty'] !== '0')) && !empty($difficultyVal);

    $hasCustomLinks = !empty($mergedNotes['custom_links']) && is_array($mergedNotes['custom_links']);
    $hasAnyParams = $showParamsBlock && ($showModels || $showAspectRatio || $showNegativePrompt || $showTemperature || $showTopP || $showDifficulty || $hasCustomLinks);
    ?>
    <?php if ($hasAnyParams): ?>
    <div class="ts-card" style="margin-bottom: 2rem; border-radius: 14px; padding: 1.25rem 1.5rem; background: var(--ts-bg-surface); border: 1px solid var(--ts-border-main);">
      <div style="font-weight: 700; font-size: 0.92rem; color: var(--ts-text-primary); margin-bottom: 0.85rem; display: flex; align-items: center; gap: 0.45rem;">
        <i data-lucide="sliders" style="width: 16px; height: 16px; color: var(--ts-primary);"></i>
        <span>Prompt Parameters &amp; Engine Metadata</span>
      </div>

      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem;">
        <?php if ($showModels): ?>
        <div>
          <span style="font-size: 0.75rem; color: var(--ts-text-tertiary); text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 0.35rem;">Target Engine(s)</span>
          <div style="display: flex; gap: 0.35rem; flex-wrap: wrap;">
            <?php foreach ($models as $m): ?>
              <span class="ts-badge <?= $isImageEngine ? 'ts-badge-pink' : 'ts-badge-cyan' ?>" style="font-size: 0.78rem;"><?= htmlspecialchars($m) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if ($isImageEngine): ?>
          <?php if ($showAspectRatio): ?>
          <div>
            <span style="font-size: 0.75rem; color: var(--ts-text-tertiary); text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 0.35rem;">Aspect Ratio</span>
            <span class="ts-badge ts-badge-indigo" style="font-family: var(--ts-font-mono); font-size: 0.8rem;">
              --ar <?= htmlspecialchars($aspectRatioVal) ?>
            </span>
          </div>
          <?php endif; ?>

          <?php if ($showNegativePrompt): ?>
            <div style="grid-column: 1 / -1; background: var(--ts-bg-surface-elevated); border: 1px solid var(--ts-border-main); padding: 0.75rem 1rem; border-radius: 8px;">
              <div style="margin-bottom: 0.35rem;">
                <span style="font-size: 0.75rem; color: #ec4899; font-weight: 700;">Negative Prompt (--no parameters):</span>
              </div>
              <code style="color: var(--ts-text-secondary); font-size: 0.82rem; word-break: break-all;"><?= htmlspecialchars($negativePromptVal) ?></code>
            </div>
          <?php endif; ?>

        <?php else: ?>
          <?php if ($showTemperature): ?>
          <div>
            <span style="font-size: 0.75rem; color: var(--ts-text-tertiary); text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 0.35rem;">Sampling Temperature</span>
            <span style="font-family: var(--ts-font-mono); font-weight: 700; color: #38bdf8; font-size: 0.88rem;">
              <?= number_format((float)$mergedNotes['temperature'], 2) ?>
            </span>
          </div>
          <?php endif; ?>

          <?php if ($showTopP): ?>
          <div>
            <span style="font-size: 0.75rem; color: var(--ts-text-tertiary); text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 0.35rem;">Top_P Sampling</span>
            <span style="font-family: var(--ts-font-mono); font-weight: 700; color: #10b981; font-size: 0.88rem;">
              <?= number_format((float)$mergedNotes['top_p'], 2) ?>
            </span>
          </div>
          <?php endif; ?>

          <?php if ($showDifficulty): ?>
          <div>
            <span style="font-size: 0.75rem; color: var(--ts-text-tertiary); text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 0.35rem;">Complexity Tier</span>
            <span class="ts-badge ts-badge-green" style="font-size: 0.78rem;">
              <?= htmlspecialchars($difficultyVal) ?>
            </span>
          </div>
          <?php endif; ?>
        <?php endif; ?>

        <?php if ($hasCustomLinks): ?>
          <div style="grid-column: 1 / -1; padding-top: 0.75rem; border-top: 1px solid var(--ts-border-subtle); display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center;">
            <span style="font-size: 0.75rem; color: var(--ts-text-tertiary); text-transform: uppercase; font-weight: 700;">Additional Links:</span>
            <?php foreach ($mergedNotes['custom_links'] as $cLink): ?>
              <?php if (!empty($cLink['name']) && !empty($cLink['url'])): ?>
                <a href="<?= htmlspecialchars($cLink['url']) ?>" target="_blank" rel="noopener noreferrer" class="ts-badge ts-badge-cyan" style="text-decoration: none; font-size: 0.78rem;">
                  <i data-lucide="link-2" style="width: 11px; height: 11px; display: inline-block; vertical-align: -1px;"></i> <?= htmlspecialchars($cLink['name']) ?> ↗
                </a>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Hidden Raw Template for JS Injector -->
    <textarea id="raw-prompt-template" style="display: none;"><?= htmlspecialchars($prompt['prompt_template'] ?? '') ?></textarea>

    <!-- 3. Dynamic Variable Customizer Box (Only if variables enabled & present & template has {{...}}) -->
    <?php 
    $showVarFlag = $mergedNotes['show_variable_injector'] ?? ($mergedNotes['show_variables'] ?? true);
    $showVariablesBlock = ($showVarFlag !== false && $showVarFlag !== '0' && $showVarFlag !== 0) && !empty($variables) && count($variables) > 0 && str_contains($prompt['prompt_template'] ?? '', '{{');
    ?>
    <?php if ($showVariablesBlock): ?>
      <div class="ts-card" style="margin-bottom: 2rem; border-color: rgba(16, 185, 129, 0.4); border-radius: 14px;">
        <h3 style="font-size: 1.15rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem; color: #34d399;">
          <i data-lucide="sliders" style="width: 18px;"></i> Dynamic Variable Injector
        </h3>
        <p style="font-size: 0.85rem; color: var(--ts-text-tertiary); margin-bottom: 1.25rem;">
          Customize the input values below. The prompt output updates instantly in real-time.
        </p>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
          <?php foreach ($variables as $v): 
            $varName = is_array($v) ? ($v['name'] ?? '') : (string)$v;
            $varLabel = is_array($v) ? ($v['label'] ?? $varName) : (string)$v;
            $varDefault = is_array($v) ? ($v['default'] ?? '') : '';
            if ($varName === '') continue;
          ?>
            <div>
              <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--ts-text-primary); margin-bottom: 0.35rem;">
                <?= htmlspecialchars($varLabel) ?>
              </label>
              <input type="text" class="prompt-var-input" data-var-name="<?= htmlspecialchars($varName) ?>" value="<?= htmlspecialchars($varDefault) ?>" style="width: 100%; background: var(--ts-bg-surface-elevated); border: 1px solid var(--ts-border-main); padding: 0.65rem 1rem; border-radius: var(--ts-radius-md); color: var(--ts-text-primary); font-size: 0.9rem; outline: none;">
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <!-- Tab Header: Prompt Script vs. Creator Crypto Tip Jar -->
    <div style="display: flex; gap: 0.5rem; margin-bottom: 1.25rem; border-bottom: 1px solid var(--ts-border-main); padding-bottom: 0.5rem; flex-wrap: wrap; align-items: center; justify-content: space-between;">
      <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <button type="button" id="tab-btn-blueprint" onclick="switchPromptPane('blueprint')" class="ts-btn ts-btn-primary ts-btn-sm" style="font-weight: 700;">
          <i data-lucide="terminal" style="width: 14px; height: 14px;"></i>
          <span>Prompt Script</span>
        </button>
        <button type="button" id="tab-btn-tipjar" onclick="switchPromptPane('tipjar')" class="ts-btn ts-btn-outline ts-btn-sm" style="font-weight: 700; color: #f59e0b; border-color: rgba(245,158,11,0.35);">
          <i data-lucide="coins" style="width: 14px; height: 14px;"></i>
          <span>⚡ Creator Crypto Tip Jar</span>
        </button>
      </div>

      <div style="display: flex; gap: 0.4rem; align-items: center;">
        <button type="button" onclick="togglePromptSave(<?= (int)$prompt['id'] ?>)" id="prompt-top-save-btn" class="ts-prompt-save-top-btn <?= !empty($isBookmarked) ? 'is-saved' : '' ?>">
          <span>🔖</span>
          <span class="js-save-btn-label"><?= !empty($isBookmarked) ? 'Saved' : 'Save' ?></span>
          <span class="ts-save-count-pill js-prompt-save-count"><?= number_format((int)($bookmarkCount ?? $prompt['bookmark_count'] ?? 0)) ?></span>
        </button>
        <button type="button" onclick="switchPromptPane('tipjar');" class="ts-btn ts-btn-outline ts-btn-sm" style="color: #f59e0b; border-color: rgba(245,158,11,0.3);" title="Send a crypto tip to the creator">
          <span>🪙 Tip Creator</span>
        </button>
        <button type="button" onclick="openReportModal('prompt', <?= (int)$prompt['id'] ?>, '<?= htmlspecialchars(addslashes($prompt['title'])) ?>', window.location.href)" class="ts-btn ts-btn-outline ts-btn-sm" style="color: #94a3b8; font-size: 0.78rem;" title="Report this prompt template">
          <i data-lucide="flag" style="width: 12px; height: 12px; color: #ef4444;"></i>
        </button>
      </div>
    </div>

    <!-- PANE 1: Premium Dual-Theme Prompt Vault (Admin-Controlled Blur, Anti-Copy & 1-Click Ad + Copy) -->
    <?php
      $vc = array_merge([
          'ad_enabled' => true,
          'primary_ad_url' => $adUrl,
          'ad_urls_pool' => [$adUrl],
          'rotation_mode' => 'primary',
          'cooldown_mode' => 'every_click',
          'blur_enabled' => true,
          'visible_pct' => 38,
          'anticopy_enabled' => true,
          'unlock_on_click' => true,
          'btn_label' => 'Unlock & Copy Full Prompt',
          'copied_label' => 'Prompt Copied to Clipboard!',
          'hint_text' => 'Clicking reveals the hidden text, copies the full prompt instantly, and opens a sponsor tab to keep prompts free.',
      ], is_array($vaultConfig ?? null) ? $vaultConfig : []);

      $rawPromptText = trim((string)($prompt['prompt_template'] ?? ''));
      $promptWordCount = str_word_count($rawPromptText);
      $promptCharCount = mb_strlen($rawPromptText);
      $visRatio = max(0.15, min(0.85, ((int)$vc['visible_pct']) / 100));

      // Split according to admin-configured visible percentage when blur lock is enabled
      $visiblePreviewText = $rawPromptText;
      $lockedHiddenText = '';
      if (!empty($vc['blur_enabled']) && $promptCharCount > 80) {
          $splitTarget = (int)max(70, min($promptCharCount - 25, round($promptCharCount * $visRatio)));
          $spacePos = mb_strpos($rawPromptText, ' ', $splitTarget);
          $splitAt = ($spacePos !== false && $spacePos < $promptCharCount - 15) ? $spacePos : $splitTarget;
          $visiblePreviewText = rtrim(mb_substr($rawPromptText, 0, $splitAt));
          $lockedHiddenText = ltrim(mb_substr($rawPromptText, $splitAt));
      }
      $hiddenPct = ($promptCharCount > 0 && $lockedHiddenText !== '')
          ? max(10, min(85, (int)round((mb_strlen($lockedHiddenText) / $promptCharCount) * 100)))
          : 0;
    ?>
    <style>
      .ts-prompt-vault-card {
        margin-bottom: 2.25rem;
        border-radius: 20px;
        border: 1px solid rgba(99, 102, 241, 0.28);
        background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.12), transparent 55%),
                    radial-gradient(circle at bottom left, rgba(6, 182, 212, 0.08), transparent 50%),
                    #0b1120;
        box-shadow: 0 20px 50px rgba(2, 6, 23, 0.45);
        overflow: hidden;
        position: relative;
      }
      .ts-vault-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        padding: 1rem 1.45rem;
        background: rgba(15, 23, 42, 0.72);
        border-bottom: 1px solid rgba(148, 163, 184, 0.14);
      }
      .ts-vault-title-group {
        display: flex;
        align-items: center;
        gap: 0.75rem;
      }
      .ts-vault-emblem {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, rgba(99, 102, 241, 0.25), rgba(6, 182, 212, 0.25));
        border: 1px solid rgba(99, 102, 241, 0.35);
        color: #38bdf8;
        flex-shrink: 0;
      }
      .ts-vault-heading {
        margin: 0;
        font-family: 'Outfit', sans-serif;
        font-size: 1.08rem;
        font-weight: 800;
        color: #f8fafc;
        line-height: 1.2;
      }
      .ts-vault-sub {
        font-size: 0.74rem;
        color: #94a3b8;
        margin-top: 0.12rem;
      }
      .ts-vault-meta-pills {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        flex-wrap: wrap;
      }
      .ts-vault-stat-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.28rem 0.68rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 700;
        font-family: var(--ts-font-mono);
        background: rgba(148, 163, 184, 0.1);
        color: #cbd5e1;
        border: 1px solid rgba(148, 163, 184, 0.18);
      }
      .ts-vault-lock-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.28rem 0.72rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 800;
        background: rgba(245, 158, 11, 0.14);
        color: #fbbf24;
        border: 1px solid rgba(245, 158, 11, 0.32);
        transition: all 0.25s ease;
      }
      .ts-vault-lock-chip.is-unlocked {
        background: rgba(16, 185, 129, 0.15);
        color: #34d399;
        border-color: rgba(16, 185, 129, 0.35);
      }

      /* Protected Anti-Copy Stage */
      .ts-vault-body {
        padding: 1.35rem 1.45rem 1.6rem 1.45rem;
      }
      .ts-vault-stage {
        position: relative;
        border-radius: 14px;
        border: 1px solid rgba(148, 163, 184, 0.16);
        background: rgba(6, 10, 20, 0.85);
        padding: 1.35rem 1.45rem;
        overflow: hidden;
        transition: border-color 0.3s ease;
      }
      .ts-vault-stage.is-anticopy,
      .ts-vault-stage.is-anticopy * {
        user-select: none !important;
        -webkit-user-select: none !important;
        -moz-user-select: none !important;
        -ms-user-select: none !important;
        -webkit-touch-callout: none !important;
        cursor: default;
      }
      .ts-vault-stage.is-unlocked {
        border-color: rgba(16, 185, 129, 0.35);
      }
      .ts-vault-text-flow {
        margin: 0;
        white-space: pre-wrap;
        word-break: break-word;
        line-height: 1.78;
        font-size: <?= $isImageEngine ? '0.97rem' : '0.89rem' ?>;
        font-family: <?= $isImageEngine ? "'Inter', system-ui, -apple-system, sans-serif" : "var(--ts-font-mono)" ?>;
        color: #e2e8f0;
      }
      .ts-vault-locked-wrap {
        position: relative;
        display: inline;
      }
      .ts-vault-locked-text {
        filter: blur(6.5px);
        opacity: 0.42;
        pointer-events: none;
        transition: filter 0.45s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.45s ease;
      }
      .ts-vault-stage.is-unlocked .ts-vault-locked-text {
        filter: blur(0px);
        opacity: 1;
      }

      /* Floating Frosted Lock Veil over Blurred Portion */
      .ts-vault-lock-veil {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        top: 38%;
        background: linear-gradient(
          to bottom,
          rgba(6, 10, 20, 0) 0%,
          rgba(6, 10, 20, 0.62) 38%,
          rgba(6, 10, 20, 0.95) 100%
        );
        display: flex;
        align-items: flex-end;
        justify-content: center;
        padding: 1.25rem;
        transition: opacity 0.35s ease, visibility 0.35s ease;
      }
      .ts-vault-stage.is-unlocked .ts-vault-lock-veil {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
      }
      .ts-vault-lock-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.55rem 1.05rem;
        border-radius: 9999px;
        background: rgba(15, 23, 42, 0.88);
        border: 1px solid rgba(99, 102, 241, 0.4);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        box-shadow: 0 10px 28px rgba(0, 0, 0, 0.45);
        color: #f8fafc;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
        transition: transform 0.2s ease, border-color 0.2s ease;
      }
      .ts-vault-lock-pill:hover {
        transform: translateY(-1px);
        border-color: #38bdf8;
      }
      .ts-vault-lock-dot {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: linear-gradient(135deg, #6366f1, #06b6d4);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
      }

      /* Premium Action Bar */
      .ts-vault-actions {
        margin-top: 1.35rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.7rem;
      }
      .ts-vault-copy-btn {
        position: relative;
        overflow: hidden;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.6rem;
        padding: 0.92rem 2.35rem;
        border-radius: 14px;
        border: none;
        font-family: 'Outfit', sans-serif;
        font-size: 1.02rem;
        font-weight: 800;
        letter-spacing: 0.01em;
        color: #ffffff !important;
        background: linear-gradient(135deg, #6366f1 0%, #3b82f6 52%, #06b6d4 100%);
        box-shadow: 0 10px 28px rgba(79, 70, 229, 0.42), inset 0 1px 0 rgba(255, 255, 255, 0.22);
        cursor: pointer;
        transition: transform 0.22s ease, box-shadow 0.22s ease, background 0.25s ease;
        min-width: 270px;
      }
      .ts-vault-copy-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 14px 34px rgba(56, 189, 248, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.3);
      }
      .ts-vault-copy-btn:active {
        transform: translateY(0);
      }
      .ts-vault-copy-btn.is-copied {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
        box-shadow: 0 10px 26px rgba(16, 185, 129, 0.38) !important;
      }
      .ts-vault-hint {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.76rem;
        color: #94a3b8;
        text-align: center;
        flex-wrap: wrap;
        justify-content: center;
      }
      .ts-vault-guard-tag {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.14rem 0.5rem;
        border-radius: 6px;
        background: rgba(148, 163, 184, 0.1);
        color: #cbd5e1;
        font-size: 0.7rem;
        font-weight: 600;
      }

      /* Light Mode Adaptation */
      html[data-theme="light"] .ts-prompt-vault-card,
      html.theme-light .ts-prompt-vault-card,
      body[data-theme="light"] .ts-prompt-vault-card,
      body.theme-light .ts-prompt-vault-card {
        background: #ffffff !important;
        border: 1px solid rgba(79, 70, 229, 0.2) !important;
        box-shadow: 0 14px 38px rgba(15, 23, 42, 0.08) !important;
      }
      html[data-theme="light"] .ts-vault-topbar,
      html.theme-light .ts-vault-topbar,
      body[data-theme="light"] .ts-vault-topbar,
      body.theme-light .ts-vault-topbar {
        background: linear-gradient(135deg, #f8fafc, #eef2ff) !important;
        border-bottom-color: rgba(15, 23, 42, 0.08) !important;
      }
      html[data-theme="light"] .ts-vault-emblem,
      html.theme-light .ts-vault-emblem,
      body[data-theme="light"] .ts-vault-emblem,
      body.theme-light .ts-vault-emblem {
        background: linear-gradient(135deg, rgba(79, 70, 229, 0.12), rgba(6, 182, 212, 0.12)) !important;
        border-color: rgba(79, 70, 229, 0.24) !important;
        color: #4f46e5 !important;
      }
      html[data-theme="light"] .ts-vault-heading,
      html.theme-light .ts-vault-heading,
      body[data-theme="light"] .ts-vault-heading,
      body.theme-light .ts-vault-heading {
        color: #0f172a !important;
      }
      html[data-theme="light"] .ts-vault-sub,
      html.theme-light .ts-vault-sub,
      body[data-theme="light"] .ts-vault-sub,
      body.theme-light .ts-vault-sub {
        color: #475569 !important;
      }
      html[data-theme="light"] .ts-vault-stat-chip,
      html.theme-light .ts-vault-stat-chip,
      body[data-theme="light"] .ts-vault-stat-chip,
      body.theme-light .ts-vault-stat-chip {
        background: #ffffff !important;
        color: #334155 !important;
        border-color: rgba(15, 23, 42, 0.12) !important;
      }
      html[data-theme="light"] .ts-vault-lock-chip,
      html.theme-light .ts-vault-lock-chip,
      body[data-theme="light"] .ts-vault-lock-chip,
      body.theme-light .ts-vault-lock-chip {
        background: #fffbeb !important;
        color: #b45309 !important;
        border-color: rgba(217, 119, 6, 0.3) !important;
      }
      html[data-theme="light"] .ts-vault-lock-chip.is-unlocked,
      html.theme-light .ts-vault-lock-chip.is-unlocked,
      body[data-theme="light"] .ts-vault-lock-chip.is-unlocked,
      body.theme-light .ts-vault-lock-chip.is-unlocked {
        background: #ecfdf5 !important;
        color: #047857 !important;
        border-color: rgba(16, 185, 129, 0.35) !important;
      }
      html[data-theme="light"] .ts-vault-stage,
      html.theme-light .ts-vault-stage,
      body[data-theme="light"] .ts-vault-stage,
      body.theme-light .ts-vault-stage {
        background: #f8fafc !important;
        border-color: rgba(15, 23, 42, 0.1) !important;
      }
      html[data-theme="light"] .ts-vault-text-flow,
      html.theme-light .ts-vault-text-flow,
      body[data-theme="light"] .ts-vault-text-flow,
      body.theme-light .ts-vault-text-flow {
        color: #1e293b !important;
      }
      html[data-theme="light"] .ts-vault-lock-veil,
      html.theme-light .ts-vault-lock-veil,
      body[data-theme="light"] .ts-vault-lock-veil,
      body.theme-light .ts-vault-lock-veil {
        background: linear-gradient(
          to bottom,
          rgba(248, 250, 252, 0) 0%,
          rgba(248, 250, 252, 0.72) 40%,
          rgba(248, 250, 252, 0.97) 100%
        ) !important;
      }
      html[data-theme="light"] .ts-vault-lock-pill,
      html.theme-light .ts-vault-lock-pill,
      body[data-theme="light"] .ts-vault-lock-pill,
      body.theme-light .ts-vault-lock-pill {
        background: rgba(255, 255, 255, 0.94) !important;
        border-color: rgba(79, 70, 229, 0.3) !important;
        color: #0f172a !important;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12) !important;
      }
      html[data-theme="light"] .ts-vault-hint,
      html.theme-light .ts-vault-hint,
      body[data-theme="light"] .ts-vault-hint,
      body.theme-light .ts-vault-hint {
        color: #64748b !important;
      }
      html[data-theme="light"] .ts-vault-guard-tag,
      html.theme-light .ts-vault-guard-tag,
      body[data-theme="light"] .ts-vault-guard-tag,
      body.theme-light .ts-vault-guard-tag {
        background: #f1f5f9 !important;
        color: #334155 !important;
      }
      @media (max-width: 600px) {
        .ts-vault-topbar, .ts-vault-body { padding: 1rem; }
        .ts-vault-stage { padding: 1rem; }
        .ts-vault-copy-btn { width: 100%; min-width: 0; padding: 0.85rem 1.25rem; }
      }
    </style>

    <div id="pane-blueprint" class="ts-prompt-vault-card">
      <!-- Studio Top Bar -->
      <div class="ts-vault-topbar">
        <div class="ts-vault-title-group">
          <div class="ts-vault-emblem">
            <i data-lucide="<?= $isImageEngine ? 'sparkles' : 'terminal' ?>" style="width: 19px; height: 19px;"></i>
          </div>
          <div>
            <h3 class="ts-vault-heading"><?= $isImageEngine ? 'Image Prompt Script' : 'Text Prompt Script' ?></h3>
            <div class="ts-vault-sub">Protected prompt vault &bull; 1-click unlock &amp; copy</div>
          </div>
        </div>

        <div class="ts-vault-meta-pills">
          <span class="ts-vault-stat-chip" id="vault-metrics-chip">
            <i data-lucide="file-text" style="width: 12px; height: 12px;"></i>
            <span><?= number_format($promptWordCount) ?> words &bull; <?= number_format($promptCharCount) ?> chars</span>
          </span>
          <span class="ts-vault-lock-chip <?= empty($vc['blur_enabled']) ? 'is-unlocked' : '' ?>" id="vault-status-chip">
            <i data-lucide="<?= empty($vc['blur_enabled']) ? 'unlock' : 'lock' ?>" style="width: 12px; height: 12px;"></i>
            <span id="vault-status-label"><?= empty($vc['blur_enabled']) ? 'Ready to Copy' : 'Preview Locked' ?></span>
          </span>
        </div>
      </div>

      <!-- Prompt Protected Stage -->
      <div class="ts-vault-body">
        <div id="prompt-preview-container" class="ts-vault-stage <?= !empty($vc['anticopy_enabled']) ? 'is-anticopy' : '' ?> <?= empty($vc['blur_enabled']) ? 'is-unlocked' : '' ?> no-copy-inject" tabindex="0" aria-label="Protected prompt preview">
          <div class="ts-vault-text-flow" id="rendered-prompt-output"><span id="prompt-visible-part"><?= htmlspecialchars($visiblePreviewText) ?></span><?php if ($lockedHiddenText !== ''): ?> <span class="ts-vault-locked-wrap"><span id="prompt-locked-part" class="ts-vault-locked-text"><?= htmlspecialchars($lockedHiddenText) ?></span></span><?php else: ?><span id="prompt-locked-part" class="ts-vault-locked-text"></span><?php endif; ?></div>

          <?php if ($lockedHiddenText !== ''): ?>
            <div id="prompt-fade-overlay" class="ts-vault-lock-veil">
              <button type="button" class="ts-vault-lock-pill" onclick="document.getElementById('btn-copy-prompt').click();">
                <span class="ts-vault-lock-dot">
                  <i data-lucide="lock" style="width: 13px; height: 13px;"></i>
                </span>
                <span><?= $hiddenPct ?>% Hidden &bull; <?= htmlspecialchars($vc['btn_label']) ?></span>
              </button>
            </div>
          <?php endif; ?>
        </div>

        <!-- Primary Unlock & Copy CTA Bar -->
        <div class="ts-vault-actions">
          <button type="button" id="btn-copy-prompt" data-prompt-id="<?= (int)$prompt['id'] ?>" data-ad-url="<?= htmlspecialchars($vc['primary_ad_url']) ?>" class="ts-vault-copy-btn">
            <span id="copy-btn-icon-wrap" style="display: inline-flex; align-items: center;">
              <i data-lucide="<?= empty($vc['blur_enabled']) ? 'copy' : 'unlock' ?>" style="width: 19px; height: 19px;"></i>
            </span>
            <span id="copy-btn-label"><?= htmlspecialchars($vc['btn_label']) ?></span>
          </button>

          <div class="ts-vault-hint">
            <?php if (!empty($vc['anticopy_enabled'])): ?>
              <span class="ts-vault-guard-tag">
                <i data-lucide="shield" style="width: 11px; height: 11px;"></i> Direct Copy Protected
              </span>
            <?php endif; ?>
            <?php if (!empty($vc['hint_text'])): ?>
              <span><?= htmlspecialchars($vc['hint_text']) ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- PANE 2: 1000x Enhanced Creator Crypto Tip Jar & Direct Patronage -->
    <div id="pane-tipjar" class="ts-card" style="display: none; margin-bottom: 2.25rem; border-radius: 16px; border: 1px solid rgba(245,158,11,0.3); background: var(--ts-bg-surface); padding: 1.75rem;">
      <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div style="display: flex; gap: 1rem; align-items: center;">
          <div style="width: 54px; height: 54px; border-radius: 50%; overflow: hidden; border: 2px solid #f59e0b; flex-shrink: 0; background: #0c1222;">
            <img src="<?= htmlspecialchars(image_url($prompt['author_avatar'] ?? '/assets/images/default-avatar.png')) ?>" alt="<?= htmlspecialchars($prompt['author_name'] ?? 'Creator') ?>" style="width: 100%; height: 100%; object-fit: cover;">
          </div>
          <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
              <h3 style="font-size: 1.25rem; margin: 0; color: var(--ts-text-primary);">
                <?= htmlspecialchars($prompt['author_name'] ?? $prompt['author_username'] ?? 'TechScout Contributor') ?>
              </h3>
              <span class="ts-badge ts-badge-amber" style="font-size: 0.72rem; font-weight: 700;">
                ⚡ 95% Creator Share &bull; 5% Platform
              </span>
            </div>
            <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem; color: var(--ts-text-secondary); line-height: 1.4;">
              <?= htmlspecialchars($prompt['author_headline'] ?? 'AI Engineering & Generative Prompts Contributor') ?>
            </p>
          </div>
        </div>

        <a href="<?= url('/author/profile/' . ($prompt['author_slug'] ?? $prompt['author_username'] ?? '')) ?>" class="ts-btn ts-btn-outline ts-btn-sm" style="color: #38bdf8; border-color: rgba(56,189,248,0.35);">
          View Full Creator Profile &rarr;
        </a>
      </div>

      <!-- Currency Network Selector -->
      <div style="margin-bottom: 1.5rem;">
        <label style="display: block; font-size: 0.82rem; font-weight: 700; color: var(--ts-text-primary); margin-bottom: 0.6rem;">
          Select Payout Network &amp; Cryptocurrency:
        </label>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 0.6rem;">
          <button type="button" onclick="switchTipCurrency('USDT')" id="tip-curr-btn-USDT" class="tip-currency-tab-btn active" style="padding: 0.65rem; border-radius: 10px; border: 1px solid #10b981; background: rgba(16,185,129,0.12); color: #10b981; font-weight: 700; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.4rem;">
            <span>₮ USDT</span>
            <span style="font-size: 0.65rem; opacity: 0.85;">TRC/ERC</span>
          </button>
          <button type="button" onclick="switchTipCurrency('SOL')" id="tip-curr-btn-SOL" class="tip-currency-tab-btn" style="padding: 0.65rem; border-radius: 10px; border: 1px solid var(--ts-border-main); background: var(--ts-bg-surface-elevated); color: var(--ts-text-secondary); font-weight: 700; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.4rem;">
            <span>◎ SOL</span>
            <span style="font-size: 0.65rem; opacity: 0.85;">SPL</span>
          </button>
          <button type="button" onclick="switchTipCurrency('ETH')" id="tip-curr-btn-ETH" class="tip-currency-tab-btn" style="padding: 0.65rem; border-radius: 10px; border: 1px solid var(--ts-border-main); background: var(--ts-bg-surface-elevated); color: var(--ts-text-secondary); font-weight: 700; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.4rem;">
            <span>Ξ ETH</span>
            <span style="font-size: 0.65rem; opacity: 0.85;">Arbitrum/EVM</span>
          </button>
          <button type="button" onclick="switchTipCurrency('BTC')" id="tip-curr-btn-BTC" class="tip-currency-tab-btn" style="padding: 0.65rem; border-radius: 10px; border: 1px solid var(--ts-border-main); background: var(--ts-bg-surface-elevated); color: var(--ts-text-secondary); font-weight: 700; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.4rem;">
            <span>₿ BTC</span>
            <span style="font-size: 0.65rem; opacity: 0.85;">Native SegWit</span>
          </button>
        </div>
      </div>

      <!-- Live Wallet Address & QR Code Box -->
      <div style="background: var(--ts-bg-surface-elevated); border: 1px solid var(--ts-border-main); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.5rem; display: flex; gap: 1.25rem; align-items: center; flex-wrap: wrap;">
        <!-- Dynamic QR Code -->
        <div style="background: #ffffff; padding: 0.5rem; border-radius: 8px; flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
          <img id="tip-qr-image" src="https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=<?= urlencode($tipWallets['USDT'] ?? '0x71C8A60e46b38cE1241F8308D649372F7505a76E') ?>" alt="Crypto Tip QR" style="width: 110px; height: 110px; display: block;">
        </div>

        <div style="flex: 1; min-width: 240px;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
            <span id="tip-wallet-network-label" style="font-size: 0.78rem; font-weight: 700; color: #10b981; text-transform: uppercase;">
              USDT Deposit Address
            </span>
            <span style="font-size: 0.75rem; color: var(--ts-text-muted);">Verified Author Wallet</span>
          </div>
          
          <div style="display: flex; gap: 0.5rem; align-items: center; margin-bottom: 0.6rem;">
            <input type="text" id="tip-wallet-address-input" readonly value="<?= htmlspecialchars($tipWallets['USDT'] ?? '0x71C8A60e46b38cE1241F8308D649372F7505a76E') ?>" style="flex: 1; background: #060913; border: 1px solid var(--ts-border-main); border-radius: 8px; padding: 0.6rem 0.8rem; font-family: var(--ts-font-mono); font-size: 0.82rem; color: #38bdf8; font-weight: 700;">
            <button type="button" onclick="copyTipAddress()" class="ts-btn ts-btn-primary ts-btn-sm" style="padding: 0.6rem 1rem; font-weight: 700; white-space: nowrap;">
              <i data-lucide="copy" style="width: 14px; height: 14px;"></i> Copy
            </button>
          </div>

          <div style="font-size: 0.75rem; color: var(--ts-text-secondary); line-height: 1.4;">
            Send tips on-chain to this address. Funds are confirmed by network consensus and 95% is routed to the creator's withdrawable balance.
          </div>
        </div>
      </div>

      <!-- Preset Tip Chips & Split Simulator -->
      <div style="background: rgba(15,23,42,0.4); border: 1px solid var(--ts-border-main); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.5rem;">
        <div style="font-size: 0.82rem; font-weight: 700; color: var(--ts-text-primary); margin-bottom: 0.6rem;">
          Select or Enter Tip Amount ($ USD):
        </div>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1rem;">
          <button type="button" onclick="selectTipChip(5)" class="tip-chip-btn" style="padding: 0.4rem 0.85rem; border-radius: 8px; border: 1px solid var(--ts-border-main); background: var(--ts-bg-surface-elevated); color: var(--ts-text-primary); font-weight: 700; cursor: pointer;">$5</button>
          <button type="button" onclick="selectTipChip(10)" class="tip-chip-btn active" style="padding: 0.4rem 0.85rem; border-radius: 8px; border: 1px solid #f59e0b; background: rgba(245,158,11,0.15); color: #f59e0b; font-weight: 700; cursor: pointer;">$10</button>
          <button type="button" onclick="selectTipChip(25)" class="tip-chip-btn" style="padding: 0.4rem 0.85rem; border-radius: 8px; border: 1px solid var(--ts-border-main); background: var(--ts-bg-surface-elevated); color: var(--ts-text-primary); font-weight: 700; cursor: pointer;">$25</button>
          <button type="button" onclick="selectTipChip(50)" class="tip-chip-btn" style="padding: 0.4rem 0.85rem; border-radius: 8px; border: 1px solid var(--ts-border-main); background: var(--ts-bg-surface-elevated); color: var(--ts-text-primary); font-weight: 700; cursor: pointer;">$50</button>
          <button type="button" onclick="selectTipChip(100)" class="tip-chip-btn" style="padding: 0.4rem 0.85rem; border-radius: 8px; border: 1px solid var(--ts-border-main); background: var(--ts-bg-surface-elevated); color: var(--ts-text-primary); font-weight: 700; cursor: pointer;">$100</button>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.85rem; background: #060913; border-radius: 8px; padding: 0.85rem 1rem; border: 1px solid var(--ts-border-main); font-size: 0.82rem;">
          <div>
            <span style="color: var(--ts-text-muted);">Gross Reader Tip:</span>
            <div id="tip-breakdown-gross" style="font-weight: 800; font-size: 1.05rem; color: var(--ts-text-primary); font-family: var(--ts-font-mono);">$10.00</div>
          </div>
          <div>
            <span style="color: var(--ts-text-muted);">5% Relay &amp; Network Fee:</span>
            <div id="tip-breakdown-fee" style="font-weight: 700; font-size: 1.05rem; color: #f59e0b; font-family: var(--ts-font-mono);">-$0.50</div>
          </div>
          <div>
            <span style="color: var(--ts-text-muted);">95% Direct to Creator:</span>
            <div id="tip-breakdown-net" style="font-weight: 800; font-size: 1.05rem; color: #10b981; font-family: var(--ts-font-mono);">+$9.50</div>
          </div>
        </div>
      </div>

      <!-- On-Chain TXID Submission Form -->
      <form id="inlineCreatorTipForm" onsubmit="submitCreatorTipAjax(event, 'inlineCreatorTipForm')">
        <input type="hidden" name="author_id" value="<?= (int)($prompt['author_id'] ?? 0) ?>">
        <input type="hidden" name="author_username" value="<?= htmlspecialchars($prompt['author_username'] ?? '') ?>">
        <input type="hidden" name="article_url" value="<?= htmlspecialchars(url('/prompts/' . $prompt['slug'])) ?>">
        <input type="hidden" name="article_id" value="<?= (int)$prompt['id'] ?>">
        <input type="hidden" name="currency" id="tip-submit-currency" value="USDT">
        <input type="hidden" name="amount" id="tip-submit-amount" value="10">

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--ts-text-primary);">
              Your Name / Handle (Optional)
            </label>
            <input type="text" name="sender_name" placeholder="e.g. SatoshiFan or Anonymous" class="ts-form-input" style="width: 100%; background: var(--ts-bg-surface-elevated); border: 1px solid var(--ts-border-main); padding: 0.65rem 0.8rem; border-radius: 8px; color: var(--ts-text-primary);">
          </div>
          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--ts-text-primary);">
              Your Sending Wallet Address (Optional)
            </label>
            <input type="text" name="sender_wallet" placeholder="0x... or bc1q..." class="ts-form-input" style="width: 100%; background: var(--ts-bg-surface-elevated); border: 1px solid var(--ts-border-main); padding: 0.65rem 0.8rem; border-radius: 8px; color: var(--ts-text-primary); font-family: var(--ts-font-mono); font-size: 0.82rem;">
          </div>
        </div>

        <div style="margin-bottom: 1.25rem;">
          <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--ts-text-primary);">
            Blockchain Transaction Hash (TXID) <span style="color: #ef4444;">*</span>
          </label>
          <input type="text" name="txid" required placeholder="Paste the on-chain TXID or transaction receipt hash here..." class="ts-form-input" style="width: 100%; background: var(--ts-bg-surface-elevated); border: 1px solid var(--ts-border-main); padding: 0.65rem 0.8rem; border-radius: 8px; color: #38bdf8; font-family: var(--ts-font-mono); font-size: 0.85rem;">
          <div style="font-size: 0.75rem; color: var(--ts-text-muted); margin-top: 0.3rem;">
            Once you execute the transaction in your crypto wallet, copy the TXID hash and submit it here. Our treasury automated engine validates network confirmations and credits the creator.
          </div>
        </div>

        <div id="tip-submit-feedback" style="display: none; margin-bottom: 1.25rem; padding: 1rem; border-radius: 8px; font-size: 0.88rem; font-weight: 600;"></div>

        <button type="submit" id="tip-submit-btn" class="ts-btn ts-btn-primary" style="width: 100%; padding: 0.85rem 1.5rem; font-weight: 800; font-size: 1rem; background: linear-gradient(135deg, #f59e0b, #d97706); border: none; box-shadow: 0 4px 15px rgba(245,158,11,0.35); cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
          <i data-lucide="send" style="width: 16px; height: 16px;"></i>
          <span>Verify &amp; Confirm Patronage Tip 🚀</span>
        </button>
      </form>
    </div>

    <!-- ========================================================================= -->
    <!-- COMMUNITY REACTION BAR, PER-REACTION BREAKDOWN & SAVES HUB (DUAL THEME) -->
    <!-- ========================================================================= -->
    <?php
      $rCounts = is_array($reactionCounts ?? null) ? $reactionCounts : ['like' => 0, 'clap' => 0, 'rocket' => 0, 'insightful' => 0, 'mind_blown' => 0];
      $rTotal = (int)($totalReactions ?? array_sum($rCounts));
      $bTotal = (int)($bookmarkCount ?? $prompt['bookmark_count'] ?? 0);
      $cTotal = (int)($prompt['copy_count'] ?? 0);
      $activeUserReact = (string)($userReaction ?? '');
      $reactionMeta = [
          'like'       => ['emoji' => '❤️', 'label' => 'Like'],
          'clap'       => ['emoji' => '👏', 'label' => 'Clap'],
          'rocket'     => ['emoji' => '🚀', 'label' => 'Rocket'],
          'insightful' => ['emoji' => '💡', 'label' => 'Insightful'],
          'mind_blown' => ['emoji' => '🤯', 'label' => 'Mind Blown'],
      ];
    ?>
    <style>
      .ts-prompt-save-top-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.34rem 0.72rem;
        border-radius: 8px;
        border: 1px solid rgba(236, 72, 153, 0.38);
        background: rgba(236, 72, 153, 0.08);
        color: #f472b6;
        font-size: 0.78rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s ease;
      }
      .ts-prompt-save-top-btn:hover {
        border-color: #ec4899;
        background: rgba(236, 72, 153, 0.16);
      }
      .ts-prompt-save-top-btn.is-saved {
        background: linear-gradient(135deg, #db2777, #ec4899);
        border-color: #ec4899;
        color: #ffffff;
      }
      .ts-save-count-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        padding: 0.06rem 0.42rem;
        border-radius: 9999px;
        font-family: var(--ts-font-mono);
        font-size: 0.7rem;
        font-weight: 800;
        background: rgba(255, 255, 255, 0.14);
        color: inherit;
      }

      .ts-prompt-engage-bar {
        margin-bottom: 2.25rem;
        border-radius: 18px;
        border: 1px solid rgba(148, 163, 184, 0.2);
        background: linear-gradient(145deg, rgba(15, 23, 42, 0.9), rgba(9, 14, 26, 0.95));
        box-shadow: 0 14px 36px rgba(2, 6, 23, 0.35);
        padding: 1.35rem 1.45rem;
      }
      .ts-engage-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.85rem;
        margin-bottom: 1.05rem;
        padding-bottom: 0.9rem;
        border-bottom: 1px solid rgba(148, 163, 184, 0.14);
      }
      .ts-engage-title-wrap {
        display: flex;
        align-items: center;
        gap: 0.65rem;
      }
      .ts-engage-icon-badge {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, rgba(236, 72, 153, 0.2), rgba(99, 102, 241, 0.22));
        border: 1px solid rgba(236, 72, 153, 0.32);
        font-size: 1rem;
        flex-shrink: 0;
      }
      .ts-engage-heading {
        margin: 0;
        font-family: 'Outfit', sans-serif;
        font-size: 1.02rem;
        font-weight: 800;
        color: #f8fafc;
        line-height: 1.2;
      }
      .ts-engage-sub {
        font-size: 0.76rem;
        color: #94a3b8;
        margin-top: 0.14rem;
      }
      .ts-engage-summary-strip {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        flex-wrap: wrap;
      }
      .ts-engage-stat-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.32rem;
        padding: 0.32rem 0.7rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 700;
        background: rgba(148, 163, 184, 0.1);
        border: 1px solid rgba(148, 163, 184, 0.18);
        color: #e2e8f0;
      }
      .ts-engage-stat-pill strong {
        font-family: var(--ts-font-mono);
        font-weight: 800;
      }
      .ts-engage-stat-pill--reactions strong { color: #f472b6; }
      .ts-engage-stat-pill--saves strong { color: #c084fc; }
      .ts-engage-stat-pill--copies strong { color: #34d399; }

      .ts-react-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 0.6rem;
        margin-bottom: 1rem;
      }
      .ts-react-btn {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.45rem;
        padding: 0.62rem 0.78rem;
        border-radius: 12px;
        border: 1px solid rgba(148, 163, 184, 0.2);
        background: rgba(15, 23, 42, 0.65);
        color: #e2e8f0;
        cursor: pointer;
        transition: transform 0.18s ease, border-color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
        text-align: left;
      }
      .ts-react-btn:hover {
        transform: translateY(-2px);
        border-color: rgba(99, 102, 241, 0.55);
        background: rgba(30, 41, 59, 0.85);
      }
      .ts-react-btn.is-active {
        border-color: #ec4899;
        background: linear-gradient(135deg, rgba(236, 72, 153, 0.22), rgba(99, 102, 241, 0.18));
        box-shadow: 0 6px 20px rgba(236, 72, 153, 0.22);
        color: #ffffff;
      }
      .ts-react-btn.is-popping {
        transform: scale(1.06);
      }
      .ts-react-left {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        min-width: 0;
      }
      .ts-react-emoji {
        font-size: 1.15rem;
        line-height: 1;
        flex-shrink: 0;
      }
      .ts-react-label {
        font-size: 0.8rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
      }
      .ts-react-count-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 26px;
        padding: 0.14rem 0.45rem;
        border-radius: 9999px;
        font-family: var(--ts-font-mono);
        font-size: 0.74rem;
        font-weight: 800;
        background: rgba(148, 163, 184, 0.15);
        color: #f8fafc;
        flex-shrink: 0;
      }
      .ts-react-btn.is-active .ts-react-count-pill {
        background: #ec4899;
        color: #ffffff;
      }

      .ts-engage-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        padding-top: 0.85rem;
        border-top: 1px solid rgba(148, 163, 184, 0.12);
      }
      .ts-engage-breakdown-note {
        font-size: 0.76rem;
        color: #94a3b8;
        display: flex;
        align-items: center;
        gap: 0.45rem;
        flex-wrap: wrap;
      }
      .ts-engage-footer-actions {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        flex-wrap: wrap;
      }
      .ts-save-pill-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.48rem 0.95rem;
        border-radius: 10px;
        border: 1px solid rgba(168, 85, 247, 0.42);
        background: rgba(168, 85, 247, 0.12);
        color: #d8b4fe;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s ease;
      }
      .ts-save-pill-btn:hover {
        border-color: #a855f7;
        background: rgba(168, 85, 247, 0.22);
      }
      .ts-save-pill-btn.is-saved {
        background: linear-gradient(135deg, #7c3aed, #ec4899);
        border-color: transparent;
        color: #ffffff;
        box-shadow: 0 6px 18px rgba(168, 85, 247, 0.3);
      }
      .ts-share-pill-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.48rem 0.9rem;
        border-radius: 10px;
        border: 1px solid rgba(56, 189, 248, 0.35);
        background: rgba(56, 189, 248, 0.08);
        color: #38bdf8;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s ease;
      }
      .ts-share-pill-btn:hover {
        border-color: #38bdf8;
        background: rgba(56, 189, 248, 0.18);
      }

      /* Light Mode Adaptation */
      html[data-theme="light"] .ts-prompt-save-top-btn,
      html.theme-light .ts-prompt-save-top-btn,
      body[data-theme="light"] .ts-prompt-save-top-btn,
      body.theme-light .ts-prompt-save-top-btn {
        background: #fdf2f8 !important;
        border-color: rgba(219, 39, 119, 0.32) !important;
        color: #be185d !important;
      }
      html[data-theme="light"] .ts-prompt-save-top-btn.is-saved,
      html.theme-light .ts-prompt-save-top-btn.is-saved,
      body[data-theme="light"] .ts-prompt-save-top-btn.is-saved,
      body.theme-light .ts-prompt-save-top-btn.is-saved {
        background: linear-gradient(135deg, #db2777, #ec4899) !important;
        color: #ffffff !important;
      }
      html[data-theme="light"] .ts-prompt-engage-bar,
      html.theme-light .ts-prompt-engage-bar,
      body[data-theme="light"] .ts-prompt-engage-bar,
      body.theme-light .ts-prompt-engage-bar {
        background: #ffffff !important;
        border-color: rgba(15, 23, 42, 0.12) !important;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06) !important;
      }
      html[data-theme="light"] .ts-engage-header,
      html.theme-light .ts-engage-header,
      body[data-theme="light"] .ts-engage-header,
      body.theme-light .ts-engage-header,
      html[data-theme="light"] .ts-engage-footer,
      html.theme-light .ts-engage-footer,
      body[data-theme="light"] .ts-engage-footer,
      body.theme-light .ts-engage-footer {
        border-color: rgba(15, 23, 42, 0.09) !important;
      }
      html[data-theme="light"] .ts-engage-heading,
      html.theme-light .ts-engage-heading,
      body[data-theme="light"] .ts-engage-heading,
      body.theme-light .ts-engage-heading {
        color: #0f172a !important;
      }
      html[data-theme="light"] .ts-engage-sub,
      html.theme-light .ts-engage-sub,
      body[data-theme="light"] .ts-engage-sub,
      body.theme-light .ts-engage-sub,
      html[data-theme="light"] .ts-engage-breakdown-note,
      html.theme-light .ts-engage-breakdown-note,
      body[data-theme="light"] .ts-engage-breakdown-note,
      body.theme-light .ts-engage-breakdown-note {
        color: #475569 !important;
      }
      html[data-theme="light"] .ts-engage-stat-pill,
      html.theme-light .ts-engage-stat-pill,
      body[data-theme="light"] .ts-engage-stat-pill,
      body.theme-light .ts-engage-stat-pill {
        background: #f8fafc !important;
        border-color: rgba(15, 23, 42, 0.12) !important;
        color: #334155 !important;
      }
      html[data-theme="light"] .ts-engage-stat-pill--reactions strong,
      html.theme-light .ts-engage-stat-pill--reactions strong,
      body[data-theme="light"] .ts-engage-stat-pill--reactions strong,
      body.theme-light .ts-engage-stat-pill--reactions strong {
        color: #be185d !important;
      }
      html[data-theme="light"] .ts-engage-stat-pill--saves strong,
      html.theme-light .ts-engage-stat-pill--saves strong,
      body[data-theme="light"] .ts-engage-stat-pill--saves strong,
      body.theme-light .ts-engage-stat-pill--saves strong {
        color: #7c3aed !important;
      }
      html[data-theme="light"] .ts-engage-stat-pill--copies strong,
      html.theme-light .ts-engage-stat-pill--copies strong,
      body[data-theme="light"] .ts-engage-stat-pill--copies strong,
      body.theme-light .ts-engage-stat-pill--copies strong {
        color: #047857 !important;
      }
      html[data-theme="light"] .ts-react-btn,
      html.theme-light .ts-react-btn,
      body[data-theme="light"] .ts-react-btn,
      body.theme-light .ts-react-btn {
        background: #f8fafc !important;
        border-color: rgba(15, 23, 42, 0.12) !important;
        color: #0f172a !important;
      }
      html[data-theme="light"] .ts-react-btn:hover,
      html.theme-light .ts-react-btn:hover,
      body[data-theme="light"] .ts-react-btn:hover,
      body.theme-light .ts-react-btn:hover {
        background: #eef2ff !important;
        border-color: rgba(79, 70, 229, 0.42) !important;
      }
      html[data-theme="light"] .ts-react-btn.is-active,
      html.theme-light .ts-react-btn.is-active,
      body[data-theme="light"] .ts-react-btn.is-active,
      body.theme-light .ts-react-btn.is-active {
        background: linear-gradient(135deg, #fdf2f8, #eef2ff) !important;
        border-color: #db2777 !important;
        color: #9d174d !important;
      }
      html[data-theme="light"] .ts-react-count-pill,
      html.theme-light .ts-react-count-pill,
      body[data-theme="light"] .ts-react-count-pill,
      body.theme-light .ts-react-count-pill {
        background: #e2e8f0 !important;
        color: #0f172a !important;
      }
      html[data-theme="light"] .ts-react-btn.is-active .ts-react-count-pill,
      html.theme-light .ts-react-btn.is-active .ts-react-count-pill,
      body[data-theme="light"] .ts-react-btn.is-active .ts-react-count-pill,
      body.theme-light .ts-react-btn.is-active .ts-react-count-pill {
        background: #db2777 !important;
        color: #ffffff !important;
      }
      html[data-theme="light"] .ts-save-pill-btn,
      html.theme-light .ts-save-pill-btn,
      body[data-theme="light"] .ts-save-pill-btn,
      body.theme-light .ts-save-pill-btn {
        background: #f5f3ff !important;
        border-color: rgba(124, 58, 237, 0.3) !important;
        color: #6d28d9 !important;
      }
      html[data-theme="light"] .ts-save-pill-btn.is-saved,
      html.theme-light .ts-save-pill-btn.is-saved,
      body[data-theme="light"] .ts-save-pill-btn.is-saved,
      body.theme-light .ts-save-pill-btn.is-saved {
        background: linear-gradient(135deg, #7c3aed, #db2777) !important;
        color: #ffffff !important;
      }
      html[data-theme="light"] .ts-share-pill-btn,
      html.theme-light .ts-share-pill-btn,
      body[data-theme="light"] .ts-share-pill-btn,
      body.theme-light .ts-share-pill-btn {
        background: #f0f9ff !important;
        border-color: rgba(2, 132, 199, 0.3) !important;
        color: #0369a1 !important;
      }
      @media (max-width: 820px) {
        .ts-react-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
      }
      @media (max-width: 520px) {
        .ts-react-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      }
    </style>

    <section class="ts-prompt-engage-bar" id="prompt-engagement-bar" aria-label="Prompt reactions and saves">
      <div class="ts-engage-header">
        <div class="ts-engage-title-wrap">
          <span class="ts-engage-icon-badge" aria-hidden="true">✨</span>
          <div>
            <h3 class="ts-engage-heading">Community Reactions &amp; Saves</h3>
            <div class="ts-engage-sub">Tap a reaction to vote or bookmark this prompt to your private library</div>
          </div>
        </div>

        <div class="ts-engage-summary-strip">
          <span class="ts-engage-stat-pill ts-engage-stat-pill--reactions">
            <span>❤️</span>
            <strong id="bar-total-reactions"><?= number_format($rTotal) ?></strong>
            <span>Reactions</span>
          </span>
          <span class="ts-engage-stat-pill ts-engage-stat-pill--saves">
            <span>🔖</span>
            <strong class="js-prompt-save-count"><?= number_format($bTotal) ?></strong>
            <span>Saves</span>
          </span>
          <span class="ts-engage-stat-pill ts-engage-stat-pill--copies">
            <span>📋</span>
            <strong id="bar-total-copies"><?= number_format($cTotal) ?></strong>
            <span>Copies</span>
          </span>
        </div>
      </div>

      <!-- 5 Interactive Reactions with Exact Per-Reaction Counts -->
      <div class="ts-react-grid" role="group" aria-label="React to this prompt">
        <?php foreach ($reactionMeta as $rKey => $rInfo): ?>
          <?php $cntVal = (int)($rCounts[$rKey] ?? 0); ?>
          <button type="button"
                  class="ts-react-btn <?= ($activeUserReact === $rKey) ? 'is-active' : '' ?>"
                  data-reaction="<?= htmlspecialchars($rKey) ?>"
                  onclick="togglePromptReaction(<?= (int)$prompt['id'] ?>, '<?= htmlspecialchars($rKey) ?>', this)"
                  aria-pressed="<?= ($activeUserReact === $rKey) ? 'true' : 'false' ?>">
            <span class="ts-react-left">
              <span class="ts-react-emoji"><?= $rInfo['emoji'] ?></span>
              <span class="ts-react-label"><?= htmlspecialchars($rInfo['label']) ?></span>
            </span>
            <span class="ts-react-count-pill" id="react-count-<?= htmlspecialchars($rKey) ?>"><?= number_format($cntVal) ?></span>
          </button>
        <?php endforeach; ?>
      </div>

      <div class="ts-engage-footer">
        <div class="ts-engage-breakdown-note" id="prompt-reaction-status-note">
          <?php if ($activeUserReact !== '' && isset($reactionMeta[$activeUserReact])): ?>
            <span>You reacted with <strong><?= $reactionMeta[$activeUserReact]['emoji'] . ' ' . htmlspecialchars($reactionMeta[$activeUserReact]['label']) ?></strong> &bull; click again to undo or switch.</span>
          <?php else: ?>
            <span>Each reaction shows its exact live count &bull; <?= \App\Core\Auth::check() ? 'click any badge to react' : 'sign in to add your reaction' ?>.</span>
          <?php endif; ?>
        </div>

        <div class="ts-engage-footer-actions">
          <button type="button"
                  id="prompt-bar-save-btn"
                  class="ts-save-pill-btn <?= !empty($isBookmarked) ? 'is-saved' : '' ?>"
                  onclick="togglePromptSave(<?= (int)$prompt['id'] ?>)">
            <span>🔖</span>
            <span class="js-save-bar-label"><?= !empty($isBookmarked) ? 'Saved in Library' : 'Save Prompt' ?></span>
            <span class="ts-save-count-pill js-prompt-save-count"><?= number_format($bTotal) ?></span>
          </button>

          <button type="button" class="ts-share-pill-btn" onclick="shareCurrentPromptLink()">
            <i data-lucide="share-2" style="width: 14px; height: 14px;"></i>
            <span>Share</span>
          </button>
        </div>
      </div>
    </section>

    <!-- Verified Model Response Sample (If available) -->
    <?php if (!empty($prompt['sample_output'])): ?>
      <div class="ts-card" style="margin-bottom: 2rem; border-radius: 14px; background: var(--ts-bg-surface); border: 1px solid var(--ts-border-main); padding: 1.25rem 1.5rem;">
        <h4 style="font-size: 0.95rem; margin-bottom: 0.6rem; color: var(--ts-text-primary); display: flex; align-items: center; gap: 0.4rem;">
          <i data-lucide="check-circle" style="width: 16px; height: 16px; color: #10b981;"></i>
          <span>Verified Engine Output Sample</span>
        </h4>
        <pre style="background: var(--ts-bg-surface-elevated); border: 1px solid var(--ts-border-main); border-radius: 8px; padding: 1rem; color: #38bdf8; font-family: var(--ts-font-mono); font-size: 0.84rem; white-space: pre-wrap; margin: 0; max-height: 250px; overflow-y: auto;"><?= htmlspecialchars($prompt['sample_output']) ?></pre>
      </div>
    <?php endif; ?>

    <!-- Prompt Categories & Tags -->
    <?php $pTags = \App\Core\TagHelper::getTagsForContent((int)$prompt['id']); ?>
    <?php if (!empty($pTags)): ?>
      <div class="ts-card" style="margin-bottom: 2.5rem; border-radius: 14px; padding: 1rem 1.25rem;">
        <h4 style="font-size: 0.85rem; margin-bottom: 0.6rem; color: var(--ts-text-secondary); text-transform: uppercase; font-weight: 700;">Prompt Topics &amp; Tags</h4>
        <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
          <?php foreach ($pTags as $pt): ?>
            <a href="<?= $promptCategoryBaseUrl . '?category=' . urlencode($pt['slug']) ?>" class="ts-badge ts-badge-green" style="text-decoration: none;">
              #<?= htmlspecialchars($pt['name']) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <!-- Related Prompts Grid Section -->
    <?php if (!empty($relatedPrompts)): ?>
      <div class="ts-related-prompts-section" style="margin-bottom: 3rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; gap: 1rem; flex-wrap: wrap;">
          <div>
            <h3 style="font-size: 1.25rem; font-weight: 800; margin: 0; color: var(--ts-text-primary);">
              <?= $isImageEngine ? '🎨 Related Image Prompts' : '⚡ Related Text Prompts' ?>
            </h3>
            <p style="margin: 0.2rem 0 0 0; font-size: 0.82rem; color: var(--ts-text-muted);">
              Matched across primary &amp; secondary categories for this prompt.
            </p>
          </div>
          <a href="<?= $isImageEngine ? url('/prompts/images') : url('/prompts') ?>" style="font-size: 0.85rem; color: var(--ts-primary); text-decoration: none; font-weight: 600;">
            Explore All <?= $isImageEngine ? 'Image Prompts' : 'Text Prompts' ?> &rarr;
          </a>
        </div>

        <div class="ts-visual-prompt-grid ts-visual-prompt-grid--related">
          <?php foreach ($relatedPrompts as $rp): ?>
            <?php
              $rpIsImage = (($rp['prompt_type'] ?? '') === 'image') || $isImageEngine;
              $rpImg = !empty($rp['featured_image_url']) ? image_url($rp['featured_image_url']) : '';
              $rpUrl = url('/prompts/' . $rp['slug']);
              $rpModels = !empty($rp['target_models']) ? (is_array($rp['target_models']) ? $rp['target_models'] : json_decode((string)$rp['target_models'], true)) : [];
              $rpPrimaryModel = (is_array($rpModels) && !empty($rpModels[0])) ? (string)$rpModels[0] : ($rpIsImage ? 'AI Image' : 'LLM');
            ?>
            <?php if ($rpIsImage && !empty($rpImg) && $rpImg !== 'https://funwithcoding.free.nf/' && $rpImg !== url('/')): ?>
              <!-- Sleek Full-Bleed Dual-Theme Image Prompt Card (260px) -->
              <a href="<?= $rpUrl ?>" class="ts-visual-prompt-card">
                <img src="<?= htmlspecialchars($rpImg) ?>" alt="<?= htmlspecialchars($rp['title']) ?>" loading="lazy" class="ts-vpc-img">
                <div class="ts-vpc-overlay">
                  <div class="ts-vpc-cat-row">
                    <span class="ts-vpc-cat-chip" title="<?= htmlspecialchars($rp['category_name'] ?? 'Image Prompt') ?>">
                      <?= htmlspecialchars($rp['category_name'] ?? 'Image Prompt') ?>
                    </span>
                  </div>
                  <h4 class="ts-vpc-title"><?= htmlspecialchars($rp['title']) ?></h4>
                  <div class="ts-vpc-footer">
                    <span class="ts-vpc-copies">
                      <i data-lucide="copy" style="width: 11px; height: 11px;"></i>
                      <span><?= number_format((int)($rp['copy_count'] ?? 0)) ?> copies</span>
                    </span>
                    <span class="ts-vpc-cta">
                      <span>Open</span>
                      <i data-lucide="arrow-right" style="width: 11px; height: 11px;"></i>
                    </span>
                  </div>
                </div>
              </a>
            <?php else: ?>
              <!-- Unified Dual-Theme Text Prompt Card -->
              <a href="<?= $rpUrl ?>" class="ts-text-prompt-card">
                <div class="ts-tpc-header">
                  <span class="ts-tpc-header-label">
                    <i data-lucide="terminal" style="width: 13px; height: 13px;"></i>
                    <span>TEXT PROMPT</span>
                  </span>
                  <span class="ts-badge ts-badge-green" style="font-size: 0.65rem; padding: 0.12rem 0.45rem;"><?= htmlspecialchars($rp['category_name'] ?? 'Prompt') ?></span>
                </div>
                <div class="ts-tpc-body">
                  <h4 class="ts-tpc-title"><?= htmlspecialchars($rp['title']) ?></h4>
                  <?php if (!empty($rp['summary'])): ?>
                    <p class="ts-tpc-summary"><?= htmlspecialchars($rp['summary']) ?></p>
                  <?php endif; ?>
                  <div class="ts-vpc-footer">
                    <span class="ts-vpc-copies">
                      <i data-lucide="copy" style="width: 12px; height: 12px;"></i>
                      <span><?= number_format((int)($rp['copy_count'] ?? 0)) ?> copies</span>
                    </span>
                    <span class="ts-vpc-cta">
                      <span>Open</span>
                      <i data-lucide="arrow-right" style="width: 12px; height: 12px;"></i>
                    </span>
                  </div>
                </div>
              </a>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <!-- 5. Social Discussion Section -->
    <?php require __DIR__ . '/../components/comments_section.php'; ?>

  </div>
</div>

<!-- Lightbox Modal for Single Prompt -->
<div id="singlePromptLightbox" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.92); z-index: 10000; align-items: center; justify-content: center; padding: 1.5rem; backdrop-filter: blur(10px);">
  <div style="position: relative; max-width: 1000px; width: 100%; text-align: center;">
    <button onclick="closeSinglePromptLightbox()" style="position: absolute; top: -45px; right: 0; background: none; border: none; color: #ffffff; font-size: 2rem; cursor: pointer;">&times;</button>
    <img id="lightbox-zoomed-img" src="" alt="Zoom" style="max-width: 100%; max-height: 80vh; border-radius: 10px; box-shadow: 0 20px 60px rgba(0,0,0,0.8); object-fit: contain;">
    <div id="lightbox-zoomed-caption" style="color: #ffffff; margin-top: 1rem; font-size: 0.95rem; font-weight: 600;"></div>
  </div>
</div>

<!-- Author Crypto Tip Modal (Fallback) -->
<div id="authorTipModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.85); backdrop-filter: blur(8px); z-index: 9999; align-items: center; justify-content: center; padding: 1.5rem;">
  <div class="admin-card" style="max-width: 520px; width: 100%; border-radius: 16px; padding: 2rem; background: var(--ts-bg-surface); border: 1px solid var(--ts-border-main);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
      <div style="display: flex; align-items: center; gap: 0.5rem;">
        <span style="font-size: 1.5rem;">🪙</span>
        <h3 style="font-size: 1.25rem; margin: 0; color: var(--ts-text-primary);">Support the Creator</h3>
      </div>
      <button onclick="document.getElementById('authorTipModal').style.display='none'" style="background: none; border: none; color: var(--ts-text-muted); font-size: 1.5rem; cursor: pointer;">&times;</button>
    </div>
    <p style="font-size: 0.85rem; color: var(--ts-text-secondary); margin-bottom: 1.25rem; line-height: 1.5;">
      Tips are received securely by the TechScout Central Treasury and credited directly to the author balance (95% to creator, 5% platform fee).
    </p>

    <form id="creatorTipFormModal" onsubmit="submitCreatorTipAjax(event, 'creatorTipFormModal')">
      <input type="hidden" name="author_id" value="<?= (int)($prompt['author_id'] ?? 0) ?>">
      <input type="hidden" name="article_url" id="tip_article_url" value="">
      <input type="hidden" name="author_username" id="tip_author_username" value="">
      <input type="hidden" name="article_id" value="<?= (int)$prompt['id'] ?>">

      <div style="margin-bottom: 1rem;">
        <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--ts-text-primary);">Central Deposit Address (USDT / ETH / SOL)</label>
        <div style="background: var(--ts-bg-surface-elevated); border: 1px solid var(--ts-border-main); padding: 0.65rem 0.85rem; border-radius: 8px; font-family: var(--ts-font-mono); font-size: 0.82rem; word-break: break-all; color: #38bdf8;">
          <?= htmlspecialchars($tipWallets['USDT'] ?? '0x71C8A60e46b38cE1241F8308D649372F7505a76E') ?>
        </div>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 1rem;">
        <div>
          <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--ts-text-primary);">Tip Amount ($ USD)</label>
          <input type="number" step="1" name="amount" min="1" value="10" class="ts-form-input" required style="width: 100%; background: var(--ts-bg-surface-elevated); border: 1px solid var(--ts-border-main); padding: 0.6rem; border-radius: 8px; color: var(--ts-text-primary);">
        </div>
        <div>
          <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--ts-text-primary);">Currency</label>
          <select name="currency" class="ts-form-input" style="width: 100%; background: var(--ts-bg-surface-elevated); border: 1px solid var(--ts-border-main); padding: 0.6rem; border-radius: 8px; color: var(--ts-text-primary);">
            <option value="USDT">USDT (Tether)</option>
            <option value="ETH">Ethereum (ETH)</option>
            <option value="SOL">Solana (SOL)</option>
            <option value="BTC">Bitcoin (BTC)</option>
          </select>
        </div>
      </div>

      <div style="margin-bottom: 1.25rem;">
        <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--ts-text-primary);">Transaction Hash (TXID) *</label>
        <input type="text" name="txid" class="ts-form-input" placeholder="Paste transaction hash or payment reference..." required style="width: 100%; background: var(--ts-bg-surface-elevated); border: 1px solid var(--ts-border-main); padding: 0.6rem; border-radius: 8px; color: var(--ts-text-primary); font-family: var(--ts-font-mono);">
      </div>

      <div id="tip-submit-feedback" style="display: none; margin-bottom: 1rem; padding: 0.75rem; border-radius: 8px; font-size: 0.84rem;"></div>

      <button type="submit" class="ts-btn ts-btn-primary" style="width: 100%; padding: 0.75rem; font-weight: 700;">
        Send Tip Verification Request 🚀
      </button>
    </form>
  </div>
</div>

<script>
const galleryImagesData = <?= json_encode($allImages) ?>;
const siteAdUrl = <?= json_encode($adUrl) ?>;
const tipWalletsData = <?= json_encode($tipWallets ?? []) ?>;

function switchPromptPane(pane) {
    const paneBlueprint = document.getElementById('pane-blueprint');
    const paneTipjar = document.getElementById('pane-tipjar');
    const btnBlueprint = document.getElementById('tab-btn-blueprint');
    const btnTipjar = document.getElementById('tab-btn-tipjar');

    if (pane === 'tipjar') {
        if (paneBlueprint) paneBlueprint.style.display = 'none';
        if (paneTipjar) paneTipjar.style.display = 'block';
        if (btnBlueprint) {
            btnBlueprint.className = 'ts-btn ts-btn-outline ts-btn-sm';
            btnBlueprint.style.color = '';
            btnBlueprint.style.borderColor = '';
        }
        if (btnTipjar) {
            btnTipjar.className = 'ts-btn ts-btn-primary ts-btn-sm';
            btnTipjar.style.background = '#f59e0b';
            btnTipjar.style.borderColor = '#f59e0b';
            btnTipjar.style.color = '#000';
        }
        if (paneTipjar) paneTipjar.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    } else {
        if (paneBlueprint) paneBlueprint.style.display = 'block';
        if (paneTipjar) paneTipjar.style.display = 'none';
        if (btnBlueprint) {
            btnBlueprint.className = 'ts-btn ts-btn-primary ts-btn-sm';
            btnBlueprint.style.background = '';
            btnBlueprint.style.borderColor = '';
            btnBlueprint.style.color = '';
        }
        if (btnTipjar) {
            btnTipjar.className = 'ts-btn ts-btn-outline ts-btn-sm';
            btnTipjar.style.background = '';
            btnTipjar.style.borderColor = 'rgba(245,158,11,0.35)';
            btnTipjar.style.color = '#f59e0b';
        }
    }
}

function switchTipCurrency(curr) {
    const addr = tipWalletsData[curr] || '0x71C8A60e46b38cE1241F8308D649372F7505a76E';
    const inputEl = document.getElementById('tip-wallet-address-input');
    const qrImg = document.getElementById('tip-qr-image');
    const labelEl = document.getElementById('tip-wallet-network-label');
    const hiddenCurr = document.getElementById('tip-submit-currency');

    if (inputEl) inputEl.value = addr;
    if (qrImg) qrImg.src = 'https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=' + encodeURIComponent(addr);
    if (labelEl) labelEl.innerText = curr + ' Deposit Address';
    if (hiddenCurr) hiddenCurr.value = curr;

    document.querySelectorAll('.tip-currency-tab-btn').forEach(btn => {
        btn.style.borderColor = 'var(--ts-border-main)';
        btn.style.background = 'var(--ts-bg-surface-elevated)';
        btn.style.color = 'var(--ts-text-secondary)';
    });
    const activeBtn = document.getElementById('tip-curr-btn-' + curr);
    if (activeBtn) {
        activeBtn.style.borderColor = '#10b981';
        activeBtn.style.background = 'rgba(16,185,129,0.15)';
        activeBtn.style.color = '#10b981';
    }
}

function selectTipChip(amt) {
    const gross = parseFloat(amt) || 10;
    const fee = (gross * 0.05).toFixed(2);
    const net = (gross * 0.95).toFixed(2);

    const grossEl = document.getElementById('tip-breakdown-gross');
    const feeEl = document.getElementById('tip-breakdown-fee');
    const netEl = document.getElementById('tip-breakdown-net');
    const hiddenAmt = document.getElementById('tip-submit-amount');

    if (grossEl) grossEl.innerText = '$' + gross.toFixed(2);
    if (feeEl) feeEl.innerText = '-$' + fee;
    if (netEl) netEl.innerText = '+$' + net;
    if (hiddenAmt) hiddenAmt.value = gross;

    document.querySelectorAll('.tip-chip-btn').forEach(b => {
        b.style.borderColor = 'var(--ts-border-main)';
        b.style.background = 'var(--ts-bg-surface-elevated)';
        b.style.color = 'var(--ts-text-primary)';
    });
    if (window.event && window.event.currentTarget) {
        window.event.currentTarget.style.borderColor = '#f59e0b';
        window.event.currentTarget.style.background = 'rgba(245,158,11,0.15)';
        window.event.currentTarget.style.color = '#f59e0b';
    }
}

function copyTipAddress() {
    const inp = document.getElementById('tip-wallet-address-input');
    if (!inp) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(inp.value).then(() => {
            if (typeof showToast === 'function') {
                showToast('Creator crypto address copied to clipboard! 📋', 'success');
            } else {
                alert('Creator crypto address copied to clipboard!');
            }
        });
    }
}

function submitCreatorTipAjax(e, formId) {
    e.preventDefault();
    const form = document.getElementById(formId);
    if (!form) return;

    const feedbackEl = form.querySelector('#tip-submit-feedback') || document.getElementById('tip-submit-feedback');
    const submitBtn = form.querySelector('button[type="submit"]');
    const origBtnText = submitBtn ? submitBtn.innerHTML : '';

    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = 'Verifying Transaction Hash... ⏳';
    }

    const formData = new FormData(form);

    fetch('<?= url('/api/v1/tips/submit') ?>', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            if (feedbackEl) {
                feedbackEl.style.display = 'block';
                feedbackEl.style.background = 'rgba(16,185,129,0.15)';
                feedbackEl.style.border = '1px solid rgba(16,185,129,0.35)';
                feedbackEl.style.color = '#10b981';
                feedbackEl.innerHTML = '🎉 ' + (data.message || 'Tip submitted successfully!') + 
                    '<div style="font-size: 0.8rem; margin-top: 0.35rem; font-family: monospace; color: #f8fafc;">Reference: ' + (data.ref_no || '') + '</div>';
            }
            if (typeof showToast === 'function') {
                showToast('Tip verified & queued for author credit! Thank you! 🪙', 'success');
            }
            form.reset();
        } else {
            if (feedbackEl) {
                feedbackEl.style.display = 'block';
                feedbackEl.style.background = 'rgba(239,68,68,0.15)';
                feedbackEl.style.border = '1px solid rgba(239,68,68,0.35)';
                feedbackEl.style.color = '#ef4444';
                feedbackEl.innerText = data.error || 'Failed to submit tip verification.';
            }
        }
    })
    .catch(err => {
        if (feedbackEl) {
            feedbackEl.style.display = 'block';
            feedbackEl.style.background = 'rgba(239,68,68,0.15)';
            feedbackEl.style.border = '1px solid rgba(239,68,68,0.35)';
            feedbackEl.style.color = '#ef4444';
            feedbackEl.innerText = 'Network error. Please try again.';
        }
    })
    .finally(() => {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origBtnText;
        }
    });
}

function openAuthorTipModal(authorName, articleUrl) {
    // Switch to tip jar tab directly for maximum richness
    const paneTipjar = document.getElementById('pane-tipjar');
    if (paneTipjar) {
        switchPromptPane('tipjar');
    } else {
        const modal = document.getElementById('authorTipModal');
        const userInp = document.getElementById('tip_author_username');
        const artInp = document.getElementById('tip_article_url');
        if (userInp) userInp.value = authorName;
        if (artInp) artInp.value = articleUrl;
        if (modal) modal.style.display = 'flex';
    }
}

function copyTextDirect(text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(() => {
            if (typeof showToast === 'function') showToast('Copied to clipboard!', 'success');
            else alert('Copied to clipboard!');
        });
    }
}

function handleShowcaseImageClick(index) {
    const mainImg = document.getElementById('main-gallery-img');
    if (!mainImg) return;
    const src = mainImg.src;
    const captionEl = document.getElementById('main-gallery-caption');
    const caption = captionEl ? captionEl.innerText : '';
    
    let overlay = document.getElementById('ts-image-zoom-modal');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'ts-image-zoom-modal';
        overlay.style.cssText = 'position: fixed; inset: 0; background: rgba(5,8,16,0.92); backdrop-filter: blur(10px); z-index: 999999; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 1.5rem; cursor: zoom-out;';
        overlay.innerHTML = '<div style="max-width: 90vw; max-height: 85vh; text-align: center;"><img id="ts-zoom-modal-img" src="" style="max-width: 100%; max-height: 80vh; object-fit: contain; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.8);"><div id="ts-zoom-modal-caption" style="color: #cbd5e1; font-size: 0.9rem; margin-top: 0.75rem; font-weight: 600;"></div></div>';
        overlay.onclick = function() { overlay.style.display = 'none'; };
        document.body.appendChild(overlay);
    }
    const modalImg = document.getElementById('ts-zoom-modal-img');
    const modalCap = document.getElementById('ts-zoom-modal-caption');
    if (modalImg) modalImg.src = src;
    if (modalCap) modalCap.innerText = caption;
    overlay.style.display = 'flex';
}

// Admin-Configured Prompt Vault & Copy Ad Engine
const TS_VAULT_CFG = <?= json_encode($vc, JSON_UNESCAPED_SLASHES) ?>;
window.__tsFullPromptText = '';
let tsPromptUnlocked = !TS_VAULT_CFG.blur_enabled;
let tsCopyTelemetrySent = false;

function splitPromptForVault(text) {
    const clean = String(text || '').trim();
    if (!TS_VAULT_CFG.blur_enabled || clean.length <= 80) {
        return { visible: clean, locked: '' };
    }
    const ratio = Math.max(0.15, Math.min(0.85, (parseInt(TS_VAULT_CFG.visible_pct, 10) || 38) / 100));
    const target = Math.max(70, Math.min(clean.length - 25, Math.round(clean.length * ratio)));
    const spaceIdx = clean.indexOf(' ', target);
    const splitAt = (spaceIdx !== -1 && spaceIdx < clean.length - 15) ? spaceIdx : target;
    return {
        visible: clean.slice(0, splitAt).trimEnd(),
        locked: clean.slice(splitAt).trimStart()
    };
}

function pickNextCopyAdUrl() {
    const pool = Array.isArray(TS_VAULT_CFG.ad_urls_pool) && TS_VAULT_CFG.ad_urls_pool.length > 0
        ? TS_VAULT_CFG.ad_urls_pool
        : [TS_VAULT_CFG.primary_ad_url || siteAdUrl].filter(Boolean);
    if (!pool.length) return '';

    const mode = TS_VAULT_CFG.rotation_mode || 'primary';
    if (mode === 'random' && pool.length > 1) {
        return pool[Math.floor(Math.random() * pool.length)];
    }
    if (mode === 'sequential' && pool.length > 1) {
        try {
            const idx = parseInt(localStorage.getItem('ts_copy_ad_seq_idx') || '0', 10) || 0;
            const chosen = pool[idx % pool.length];
            localStorage.setItem('ts_copy_ad_seq_idx', String((idx + 1) % pool.length));
            return chosen;
        } catch (e) {
            return pool[0];
        }
    }
    return pool[0];
}

function shouldLaunchCopyAd(promptId) {
    if (!TS_VAULT_CFG.ad_enabled) return false;
    const mode = TS_VAULT_CFG.cooldown_mode || 'every_click';
    if (mode === 'every_click') return true;
    try {
        if (mode === 'once_per_prompt') {
            const key = 'ts_copy_ad_prompt_' + promptId;
            if (sessionStorage.getItem(key) === '1') return false;
            sessionStorage.setItem(key, '1');
            return true;
        }
        if (mode === 'once_per_session') {
            if (sessionStorage.getItem('ts_copy_ad_session_done') === '1') return false;
            sessionStorage.setItem('ts_copy_ad_session_done', '1');
            return true;
        }
        const mins = parseInt(mode, 10);
        if (!isNaN(mins) && mins > 0) {
            const last = parseInt(localStorage.getItem('ts_copy_ad_last_ts') || '0', 10) || 0;
            if (Date.now() - last < mins * 60 * 1000) return false;
            localStorage.setItem('ts_copy_ad_last_ts', String(Date.now()));
            return true;
        }
    } catch (e) {}
    return true;
}

function updateRenderedPrompt() {
    const rawTemplateEl = document.getElementById('raw-prompt-template');
    const visEl = document.getElementById('prompt-visible-part');
    const lockEl = document.getElementById('prompt-locked-part');
    if (!rawTemplateEl) return;

    let text = rawTemplateEl.value || '';
    const varInputs = document.querySelectorAll('.prompt-var-input');
    varInputs.forEach(inp => {
        const varName = inp.getAttribute('data-var-name');
        const val = inp.value || `[${varName}]`;
        const regex = new RegExp(`\\{\\{\\s*${varName}\\s*\\}\\}`, 'g');
        text = text.replace(regex, val);
    });

    window.__tsFullPromptText = text.trim();

    if (visEl && lockEl) {
        const parts = splitPromptForVault(window.__tsFullPromptText);
        visEl.textContent = parts.visible;
        lockEl.textContent = parts.locked;
    }

    const metricsChip = document.getElementById('vault-metrics-chip');
    if (metricsChip) {
        const words = window.__tsFullPromptText ? window.__tsFullPromptText.split(/\s+/).filter(Boolean).length : 0;
        const chars = window.__tsFullPromptText.length;
        const span = metricsChip.querySelector('span');
        if (span) span.textContent = `${words.toLocaleString()} words • ${chars.toLocaleString()} chars`;
    }
}

document.querySelectorAll('.prompt-var-input').forEach(inp => {
    inp.addEventListener('input', updateRenderedPrompt);
});
updateRenderedPrompt();

// Anti-Copy Guard + 1-Click Unlock, Ad Launch & Copy Prompt
document.addEventListener('DOMContentLoaded', () => {
    const copyBtn = document.getElementById('btn-copy-prompt');
    const previewContainer = document.getElementById('prompt-preview-container');
    const statusChip = document.getElementById('vault-status-chip');
    const statusLabel = document.getElementById('vault-status-label');
    let lastGuardToastAt = 0;

    function notifyCopyProtected(e) {
        e.preventDefault();
        e.stopPropagation();
        const now = Date.now();
        if (now - lastGuardToastAt > 2500) {
            lastGuardToastAt = now;
            if (typeof showToast === 'function') {
                showToast('Direct copying is disabled — click "' + (TS_VAULT_CFG.btn_label || 'Unlock & Copy Full Prompt') + '" below!', 'info');
            }
        }
        return false;
    }

    if (previewContainer && TS_VAULT_CFG.anticopy_enabled) {
        ['copy', 'cut', 'contextmenu', 'selectstart', 'dragstart'].forEach(evtName => {
            previewContainer.addEventListener(evtName, notifyCopyProtected);
        });
        previewContainer.addEventListener('keydown', (e) => {
            const k = (e.key || '').toLowerCase();
            if ((e.ctrlKey || e.metaKey) && (k === 'c' || k === 'x' || k === 'a')) {
                notifyCopyProtected(e);
            }
        });
    }

    let btnResetTimer = null;

    if (copyBtn) {
        copyBtn.addEventListener('click', function() {
            const rawTemplateEl = document.getElementById('raw-prompt-template');
            const textToCopy = window.__tsFullPromptText || (rawTemplateEl ? rawTemplateEl.value.trim() : '');
            const promptId = copyBtn.getAttribute('data-prompt-id');

            // 1. Open configured ad link (respecting admin enabled toggle, rotation mode & cooldown)
            if (shouldLaunchCopyAd(promptId)) {
                const chosenAdUrl = pickNextCopyAdUrl() || copyBtn.getAttribute('data-ad-url') || siteAdUrl;
                if (chosenAdUrl && chosenAdUrl !== '#' && chosenAdUrl !== '') {
                    try {
                        window.open(chosenAdUrl, '_blank', 'noopener');
                    } catch (e) {}
                }
            }

            // 2. Smoothly reveal the blurred remainder of the prompt if enabled in admin
            if (TS_VAULT_CFG.unlock_on_click) {
                tsPromptUnlocked = true;
                if (previewContainer) {
                    previewContainer.classList.add('is-unlocked');
                }
                if (statusChip) {
                    statusChip.classList.add('is-unlocked');
                    const lockIcon = statusChip.querySelector('i, svg');
                    if (lockIcon) {
                        const fresh = document.createElement('i');
                        fresh.setAttribute('data-lucide', 'unlock');
                        fresh.style.width = '12px';
                        fresh.style.height = '12px';
                        lockIcon.replaceWith(fresh);
                    }
                }
                if (statusLabel) {
                    statusLabel.textContent = 'Unlocked & Copied';
                }
            }

            // 3. Copy complete prompt text to clipboard
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(textToCopy).then(() => {
                    if (typeof showToast === 'function') {
                        showToast(TS_VAULT_CFG.copied_label || 'Prompt Copied to Clipboard!', 'success');
                    }
                }).catch(() => {
                    copyFallback(textToCopy);
                });
            } else {
                copyFallback(textToCopy);
            }

            // 4. Update CTA button cleanly (single icon, no duplicate checkmarks)
            const iconWrap = document.getElementById('copy-btn-icon-wrap');
            const labelEl = document.getElementById('copy-btn-label');
            copyBtn.classList.add('is-copied');
            if (iconWrap) {
                iconWrap.innerHTML = '<i data-lucide="check-circle-2" style="width: 19px; height: 19px;"></i>';
            }
            if (labelEl) {
                labelEl.textContent = TS_VAULT_CFG.copied_label || 'Prompt Copied to Clipboard!';
            }
            if (window.lucide) lucide.createIcons();

            if (btnResetTimer) clearTimeout(btnResetTimer);
            btnResetTimer = setTimeout(() => {
                copyBtn.classList.remove('is-copied');
                if (iconWrap) {
                    iconWrap.innerHTML = '<i data-lucide="copy" style="width: 19px; height: 19px;"></i>';
                }
                if (labelEl) {
                    labelEl.textContent = 'Copy Full Prompt Again';
                }
                if (window.lucide) lucide.createIcons();
            }, 4000);

            // 5. Send background telemetry, update visible copy counters live, & log GA4 event
            if (promptId && !tsCopyTelemetrySent) {
                tsCopyTelemetrySent = true;
                // Optimistically bump displayed copy counters immediately
                ['prompt-header-copy-count', 'bar-total-copies'].forEach(elId => {
                    const el = document.getElementById(elId);
                    if (el) {
                        const cur = parseInt((el.textContent || '0').replace(/[^0-9]/g, ''), 10) || 0;
                        el.textContent = (cur + 1).toLocaleString();
                    }
                });
                fetch('<?= url('/api/v1/prompts/') ?>' + promptId + '/copy', { method: 'POST', credentials: 'same-origin' })
                    .then(r => r.json())
                    .then(data => {
                        if (data && data.success && typeof data.copy_count === 'number') {
                            ['prompt-header-copy-count', 'bar-total-copies'].forEach(elId => {
                                const el = document.getElementById(elId);
                                if (el) el.textContent = data.copy_count.toLocaleString();
                            });
                        }
                    })
                    .catch(() => {});
                if (typeof window.tsTrackEvent === 'function') {
                    window.tsTrackEvent('prompt_copy', {
                        prompt_id: promptId,
                        prompt_title: <?= json_encode($prompt['title'] ?? '') ?>,
                        prompt_type: <?= json_encode($prompt['prompt_type'] ?? 'text') ?>
                    });
                }
            }
        });
    }

    function copyFallback(text) {
        const temp = document.createElement('textarea');
        temp.value = text;
        temp.setAttribute('readonly', '');
        temp.style.position = 'fixed';
        temp.style.left = '-9999px';
        document.body.appendChild(temp);
        temp.select();
        try {
            document.execCommand('copy');
            if (typeof showToast === 'function') {
                showToast('Full prompt unlocked & copied to clipboard!', 'success');
            }
        } catch (e) {}
        document.body.removeChild(temp);
    }
});

async function quickFollowCategory(catId, btn) {
    try {
        const res = await fetch('<?= url('/category/subscribe/') ?>' + catId, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' }
        });
        const data = await res.json();
        if (data.success) {
            if (data.is_subscribed) {
                btn.classList.remove('ts-btn-outline');
                btn.classList.add('ts-btn-primary');
                btn.innerHTML = `<i data-lucide="check" style="width: 11px; height: 11px;"></i> Following`;
                if (typeof showToast === 'function') showToast('Category subscribed! 🚀', 'success');
            } else {
                btn.classList.remove('ts-btn-primary');
                btn.classList.add('ts-btn-outline');
                btn.innerHTML = `<i data-lucide="bell" style="width: 11px; height: 11px;"></i> Follow`;
                if (typeof showToast === 'function') showToast('Category unsubscribed.', 'info');
            }
            if (window.lucide) lucide.createIcons();
        }
    } catch(e) {
        if (typeof showToast === 'function') showToast('Failed to update subscription.', 'error');
    }
}

if (typeof window.switchMainGalleryImg !== 'function') {
    window.switchMainGalleryImg = function(idx, imgUrl, caption) {
        const mainImg = document.getElementById('main-gallery-img');
        const mainCaption = document.getElementById('main-gallery-caption');
        if (mainImg) {
            mainImg.style.opacity = '0.2';
            setTimeout(() => {
                mainImg.src = imgUrl;
                mainImg.style.opacity = '1';
            }, 120);
        }
        if (mainCaption) mainCaption.textContent = caption || '';

        document.querySelectorAll('.gallery-thumb-item').forEach(el => {
            el.style.borderColor = 'var(--ts-border-subtle)';
        });
        const activeThumb = document.querySelector(`.gallery-thumb-item[data-idx="${idx}"]`);
        if (activeThumb) activeThumb.style.borderColor = 'var(--ts-primary)';
    };
}

// Live Per-Reaction Toggle Engine (Single Prompt Page)
const TS_REACTION_LABELS = {
    like: '❤️ Like',
    clap: '👏 Clap',
    rocket: '🚀 Rocket',
    insightful: '💡 Insightful',
    mind_blown: '🤯 Mind Blown'
};

window.togglePromptReaction = async function(contentId, reactionType, btnEl) {
    if (btnEl) {
        btnEl.classList.add('is-popping');
        setTimeout(() => btnEl.classList.remove('is-popping'), 220);
    }
    try {
        const res = await fetch('<?= url('/api/v1/content/') ?>' + contentId + '/react', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: JSON.stringify({ reaction_type: reactionType })
        });

        const data = await res.json().catch(() => ({}));
        if (res.status === 401) {
            if (typeof showToast === 'function') {
                showToast('Please sign in to react to this prompt.', 'warning');
            } else {
                alert('Please sign in to react to this prompt.');
            }
            return;
        }
        if (!res.ok || !data.success) {
            if (typeof showToast === 'function') {
                showToast(data.error || 'Could not update reaction.', 'error');
            }
            return;
        }

        const active = data.active_reaction || null;
        document.querySelectorAll('#prompt-engagement-bar .ts-react-btn').forEach(b => {
            const rType = b.getAttribute('data-reaction');
            const isAct = (active && rType === active);
            b.classList.toggle('is-active', Boolean(isAct));
            b.setAttribute('aria-pressed', isAct ? 'true' : 'false');
        });

        if (data.counts && typeof data.counts === 'object') {
            Object.keys(data.counts).forEach(k => {
                const countEl = document.getElementById('react-count-' + k);
                if (countEl) {
                    countEl.textContent = (parseInt(data.counts[k], 10) || 0).toLocaleString();
                }
            });
        }

        if (typeof data.total_reactions === 'number') {
            ['prompt-header-reaction-count', 'bar-total-reactions'].forEach(elId => {
                const el = document.getElementById(elId);
                if (el) el.textContent = data.total_reactions.toLocaleString();
            });
        }

        const noteEl = document.getElementById('prompt-reaction-status-note');
        if (noteEl) {
            if (active && TS_REACTION_LABELS[active]) {
                noteEl.innerHTML = '<span>You reacted with <strong>' + TS_REACTION_LABELS[active] + '</strong> &bull; click again to undo or switch.</span>';
            } else {
                noteEl.innerHTML = '<span>Reaction removed &bull; click any reaction badge to vote again.</span>';
            }
        }

        if (typeof showToast === 'function') {
            if (data.action === 'removed') {
                showToast('Reaction removed.', 'info');
            } else if (active && TS_REACTION_LABELS[active]) {
                showToast('Reacted with ' + TS_REACTION_LABELS[active] + '!', 'success');
            }
        }
    } catch (err) {
        if (typeof showToast === 'function') {
            showToast('Network error while recording reaction.', 'error');
        }
    }
};

// Live Synchronized Save / Bookmark Counter Engine (Header + Top Bar + Engagement Bar)
window.togglePromptSave = async function(contentId) {
    try {
        const fd = new FormData();
        fd.append('content_id', contentId);
        const res = await fetch('<?= url('/api/v1/bookmark') ?>', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: fd
        });

        const data = await res.json().catch(() => ({}));
        if (res.status === 401 || !data.success) {
            if (typeof showToast === 'function') {
                showToast(data.error || 'Please sign in to save prompts.', 'warning');
            } else {
                alert(data.error || 'Please sign in to save prompts.');
            }
            return;
        }

        const isSaved = Boolean(data.is_bookmarked);
        const totalSaves = typeof data.total_bookmarks === 'number' ? data.total_bookmarks : null;

        const topBtn = document.getElementById('prompt-top-save-btn');
        if (topBtn) {
            topBtn.classList.toggle('is-saved', isSaved);
            const lbl = topBtn.querySelector('.js-save-btn-label');
            if (lbl) lbl.textContent = isSaved ? 'Saved' : 'Save';
        }

        const barBtn = document.getElementById('prompt-bar-save-btn');
        if (barBtn) {
            barBtn.classList.toggle('is-saved', isSaved);
            const lbl = barBtn.querySelector('.js-save-bar-label');
            if (lbl) lbl.textContent = isSaved ? 'Saved in Library' : 'Save Prompt';
        }

        if (totalSaves !== null) {
            document.querySelectorAll('.js-prompt-save-count').forEach(el => {
                el.textContent = totalSaves.toLocaleString();
            });
        }

        if (typeof showToast === 'function') {
            showToast(data.message || (isSaved ? 'Saved to your library! 🔖' : 'Removed from saved prompts.'), isSaved ? 'success' : 'info');
        }
    } catch (err) {
        if (typeof showToast === 'function') {
            showToast('Unable to update bookmark right now.', 'error');
        }
    }
};

window.shareCurrentPromptLink = function() {
    const shareUrl = window.location.href;
    if (navigator.share) {
        navigator.share({ title: document.title, url: shareUrl }).catch(() => {});
        return;
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(shareUrl).then(() => {
            if (typeof showToast === 'function') {
                showToast('Prompt link copied to clipboard! 🔗', 'success');
            }
        }).catch(() => {});
    }
};
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
