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
    <div class="ts-grid-3">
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
        ?>
        <article class="ts-card" style="padding: 0; overflow: hidden; display: flex; flex-direction: column;">
          <?php if ($hasThumb): ?>
            <a href="<?= $itemUrl ?>" style="display: block; height: 200px; overflow: hidden; background: var(--ts-bg-surface-elevated);">
              <img src="<?= htmlspecialchars($thumbUrl) ?>" alt="<?= htmlspecialchars($item['title']) ?>" loading="lazy" style="width: 100%; height: 100%; object-fit: cover;">
            </a>
          <?php endif; ?>
          <div style="padding: 1.25rem; display: flex; flex-direction: column; flex: 1;">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.65rem;">
              <span class="ts-badge <?= $badgeClass ?>">
                <?= htmlspecialchars($entityLabel) ?>
              </span>
              <?php if (!empty($item['category_name'])): ?>
                <span style="font-size: 0.72rem; color: var(--ts-text-muted);"><?= htmlspecialchars($item['category_name']) ?></span>
              <?php endif; ?>
            </div>
            <h3 style="font-size: 1.15rem; margin-bottom: 0.5rem; line-height: 1.35;">
              <a href="<?= $itemUrl ?>" style="color: var(--ts-text-primary); text-decoration: none;">
                <?= htmlspecialchars($item['title']) ?>
              </a>
            </h3>
            <p style="font-size: 0.875rem; color: var(--ts-text-secondary); line-height: 1.5; margin: 0; flex: 1;">
              <?= htmlspecialchars($item['summary'] ?? '') ?>
            </p>
          </div>
        </article>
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
