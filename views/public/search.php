<?php require __DIR__ . '/../layouts/header.php'; ?>

<?php
  $enabledTypesList = $enabledTypes ?? \App\Core\SectionGate::getEnabledContentTypes();
  $onlyPromptsActive = (count($enabledTypesList) === 1 && $enabledTypesList[0] === 'prompt');
  $searchPlaceholder = $onlyPromptsActive
      ? 'Search AI Image Prompts & Text Prompts (e.g. Flux, Midjourney, portrait, system prompt)...'
      : 'Search active sections (prompts, articles, AI tools, Custom GPTs)...';

  $filterOptions = ['all' => 'All Active'];
  if (in_array('prompt', $enabledTypesList, true)) {
      $filterOptions['image_prompt'] = '🎨 Image Prompts';
      $filterOptions['text_prompt'] = '⚡ Text Prompts';
  }
  if (in_array('article', $enabledTypesList, true)) {
      $filterOptions['article'] = 'Articles';
  }
  if (in_array('ai_tool', $enabledTypesList, true)) {
      $filterOptions['ai_tool'] = 'AI Tools';
  }
  if (in_array('gpt_listing', $enabledTypesList, true)) {
      $filterOptions['gpt_listing'] = 'Custom GPTs';
  }
  if (in_array('campaign', $enabledTypesList, true)) {
      $filterOptions['campaign'] = 'Challenges';
  }
?>

<div class="container" style="padding-top: 2.5rem; margin-bottom: 5rem;">
  <div style="max-width: 820px; margin: 0 auto 2.5rem auto; text-align: center;">
    <span class="ts-badge ts-badge-cyan" style="margin-bottom: 0.75rem;">
      <?= $onlyPromptsActive ? 'Scoped to Live Prompt Library' : 'Scoped to Active Services' ?>
    </span>
    <h1 style="font-size: 2.4rem; margin-bottom: 1rem;">
      <?= $onlyPromptsActive ? 'Search AI Prompts' : 'Platform Search' ?>
    </h1>
    
    <form action="<?= url('/search') ?>" method="GET" style="display: flex; gap: 0.5rem; margin-bottom: 1.25rem;">
      <?php if (!empty($currentType) && $currentType !== 'all'): ?>
        <input type="hidden" name="type" value="<?= htmlspecialchars($currentType) ?>">
      <?php endif; ?>
      <input type="text" name="q" value="<?= htmlspecialchars($query ?? '') ?>" placeholder="<?= htmlspecialchars($searchPlaceholder) ?>" style="flex: 1; background: var(--ts-bg-surface); border: 1px solid var(--ts-border-main); border-radius: var(--ts-radius-md); padding: 0.85rem 1.25rem; color: var(--ts-text-primary); font-size: 1rem; outline: none;" required>
      <button type="submit" class="ts-btn ts-btn-primary">
        <i data-lucide="search"></i> Search
      </button>
    </form>

    <!-- Dynamic Filter Tabs (Only for Currently Enabled Services) -->
    <div style="display: flex; justify-content: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1rem;">
      <?php foreach ($filterOptions as $fKey => $fLabel): ?>
        <?php $isActiveFilter = (($currentType ?? 'all') === $fKey); ?>
        <a href="<?= url('/search?q=' . urlencode($query ?? '') . ($fKey !== 'all' ? '&type=' . urlencode($fKey) : '')) ?>"
           class="ts-btn ts-btn-sm <?= $isActiveFilter ? 'ts-btn-primary' : 'ts-btn-outline' ?>"
           style="border-radius: 999px; font-size: 0.8rem;">
          <?= htmlspecialchars($fLabel) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($query): ?>
      <p style="color: var(--ts-text-tertiary); font-size: 0.95rem;">
        Found <strong style="color: var(--ts-text-primary);"><?= count($results) ?></strong> result(s) for "<strong style="color: var(--ts-text-primary);"><?= htmlspecialchars($query) ?></strong>"
      </p>
    <?php endif; ?>
  </div>

  <?php if (!empty($results)): ?>
    <div class="ts-visual-prompt-grid">
      <?php foreach ($results as $item): ?>
        <?php
          $isImagePrompt = (($item['content_type'] ?? '') === 'prompt' && ($item['prompt_type'] ?? '') === 'image');
          $routePrefix = \App\Core\NotificationHelper::contentRoutePrefix((string)($item['content_type'] ?? 'article'));
          $itemUrl = url($routePrefix . '/' . $item['slug']);
          $entityLabel = $isImagePrompt
            ? 'Image Prompt'
            : ([
                'prompt' => 'Text Prompt',
                'article' => 'Article',
                'ai_tool' => 'AI Tool',
                'gpt_listing' => 'Custom GPT',
                'campaign' => 'Challenge',
                'job' => 'Job'
              ][$item['content_type']] ?? 'Resource');
          $badgeClass = $isImagePrompt ? 'ts-badge-pink' : 'ts-badge-cyan';
          $thumbUrl = !empty($item['featured_image_url']) ? image_url($item['featured_image_url']) : '';
          $hasThumb = $isImagePrompt && !empty($thumbUrl) && $thumbUrl !== 'https://funwithcoding.free.nf/' && $thumbUrl !== url('/');
          $models = !empty($item['target_models']) ? (is_array($item['target_models']) ? $item['target_models'] : json_decode((string)$item['target_models'], true)) : [];
          $primaryModel = (is_array($models) && !empty($models[0])) ? (string)$models[0] : 'AI Image';
        ?>
        <?php if ($isImagePrompt): ?>
          <a href="<?= $itemUrl ?>" class="ts-visual-prompt-card">
            <div class="ts-vpc-media">
              <?php if ($hasThumb): ?>
                <img src="<?= htmlspecialchars($thumbUrl) ?>" alt="<?= htmlspecialchars($item['title']) ?>" loading="lazy" class="ts-vpc-img">
              <?php else: ?>
                <div class="ts-vpc-placeholder">
                  <span style="font-size: 2.4rem;">🎨</span>
                  <span><?= htmlspecialchars($primaryModel) ?></span>
                </div>
              <?php endif; ?>
              <div class="ts-vpc-media-badges">
                <span class="ts-vpc-engine-pill"><?= htmlspecialchars($primaryModel) ?></span>
              </div>
            </div>
            <div class="ts-vpc-body">
              <div class="ts-vpc-cat-row">
                <span class="ts-vpc-cat-chip"><?= htmlspecialchars($item['category_name'] ?? 'Image Prompt') ?></span>
              </div>
              <h3 class="ts-vpc-title"><?= htmlspecialchars($item['title']) ?></h3>
              <div class="ts-vpc-footer">
                <span class="ts-vpc-copies">
                  <i data-lucide="copy" style="width: 12px; height: 12px;"></i>
                  <span><?= number_format((int)($item['copy_count'] ?? 0)) ?> copies</span>
                </span>
                <span class="ts-vpc-cta">
                  <span>View Prompt</span>
                  <i data-lucide="arrow-right" style="width: 12px; height: 12px;"></i>
                </span>
              </div>
            </div>
          </a>
        <?php else: ?>
          <article class="ts-text-prompt-card">
            <div class="ts-tpc-header">
              <span class="ts-badge <?= $badgeClass ?>" style="font-size: 0.68rem;">
                <?= htmlspecialchars($entityLabel) ?>
              </span>
              <?php if (!empty($item['category_name'])): ?>
                <span style="font-size: 0.72rem; color: var(--ts-text-muted);"><?= htmlspecialchars($item['category_name']) ?></span>
              <?php endif; ?>
            </div>
            <div class="ts-tpc-body">
              <h3 class="ts-tpc-title">
                <a href="<?= $itemUrl ?>">
                  <?= htmlspecialchars($item['title']) ?>
                </a>
              </h3>
              <p class="ts-tpc-summary">
                <?= htmlspecialchars($item['summary'] ?? '') ?>
              </p>
              <div class="ts-vpc-footer">
                <span class="ts-vpc-copies">
                  <?php if (($item['content_type'] ?? '') === 'prompt'): ?>
                    <i data-lucide="copy" style="width: 12px; height: 12px;"></i>
                    <span><?= number_format((int)($item['copy_count'] ?? 0)) ?> copies</span>
                  <?php else: ?>
                    <span><?= htmlspecialchars($entityLabel) ?></span>
                  <?php endif; ?>
                </span>
                <a href="<?= $itemUrl ?>" class="ts-vpc-cta" style="text-decoration: none;">
                  <span>Open</span>
                  <i data-lucide="arrow-right" style="width: 12px; height: 12px;"></i>
                </a>
              </div>
            </div>
          </article>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  <?php elseif ($query): ?>
    <div class="ts-card" style="text-align: center; padding: 3rem; max-width: 600px; margin: 0 auto;">
      <i data-lucide="search-x" style="width: 48px; height: 48px; color: var(--ts-text-tertiary); margin-bottom: 1rem;"></i>
      <h3>No results found for "<?= htmlspecialchars($query) ?>"</h3>
      <p style="color: var(--ts-text-secondary); margin-top: 0.5rem;">
        Try searching for keywords like "Portrait", "Midjourney", "Flux", "ChatGPT", or "System Prompt".
      </p>
      <div style="margin-top: 1.25rem; display: flex; gap: 0.6rem; justify-content: center; flex-wrap: wrap;">
        <a href="<?= url('/prompts/images') ?>" class="ts-btn ts-btn-primary ts-btn-sm">Browse Image Prompts</a>
        <a href="<?= url('/prompts') ?>" class="ts-btn ts-btn-outline ts-btn-sm">Browse Text Prompts</a>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
