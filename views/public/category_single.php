<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="container" style="padding-top: 2rem; margin-bottom: 5rem; max-width: 1200px;">

  <!-- Breadcrumbs -->
  <nav style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: var(--ts-text-muted); margin-bottom: 1.5rem; flex-wrap: wrap;">
    <a href="<?= url('/') ?>" style="color: var(--ts-text-secondary); text-decoration: none;">Home</a>
    <span>›</span>
    <a href="<?= url('/categories') ?>" style="color: var(--ts-text-secondary); text-decoration: none;">Categories</a>
    <?php if (!empty($category['parent_name'])): ?>
      <span>›</span>
      <a href="<?= url('/category/' . $category['parent_slug']) ?>" style="color: var(--ts-text-secondary); text-decoration: none;">
        <?= htmlspecialchars($category['parent_name']) ?>
      </a>
    <?php endif; ?>
    <span>›</span>
    <span style="color: var(--ts-text-primary); font-weight: 600;"><?= htmlspecialchars($category['name']) ?></span>
  </nav>

  <!-- Category Hero Card -->
  <div class="ts-card" style="background: var(--ts-bg-surface); border-color: rgba(99,102,241,0.25); padding: 2rem; margin-bottom: 2rem; border-radius: 16px; position: relative;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1.5rem;">
      <div style="display: flex; align-items: flex-start; gap: 1.25rem; max-width: 780px;">
        <div style="width: 56px; height: 56px; border-radius: 14px; background: <?= htmlspecialchars($category['color_hex'] ?: '#6366f1') ?>22; border: 1px solid <?= htmlspecialchars($category['color_hex'] ?: '#6366f1') ?>44; display: flex; align-items: center; justify-content: center; color: <?= htmlspecialchars($category['color_hex'] ?: '#6366f1') ?>; flex-shrink: 0;">
          <i data-lucide="<?= htmlspecialchars($category['icon_name'] ?: 'folder') ?>" style="width: 28px; height: 28px;"></i>
        </div>
        <div>
          <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.35rem; flex-wrap: wrap;">
            <h1 style="font-size: 1.85rem; color: var(--ts-text-primary); margin: 0; font-family: 'Outfit', sans-serif; font-weight: 800; line-height: 1.2;">
              <?= htmlspecialchars($category['name']) ?>
            </h1>
            <?php if (!empty($category['parent_name'])): ?>
              <span class="admin-pill-badge badge-blue" style="font-size: 0.72rem;">
                Subcategory of <?= htmlspecialchars($category['parent_name']) ?>
              </span>
            <?php else: ?>
              <span class="admin-pill-badge badge-cyan" style="font-size: 0.72rem;">Root Category Pillar</span>
            <?php endif; ?>
          </div>

          <p style="font-size: 0.95rem; color: var(--ts-text-secondary); line-height: 1.6; margin: 0.4rem 0 0.75rem 0;">
            <?= htmlspecialchars($category['description'] ?: 'Curated AI prompts and technical resources categorized under ' . $category['name'] . '.') ?>
          </p>

          <div style="display: flex; align-items: center; gap: 1rem; font-size: 0.82rem; color: var(--ts-text-muted);">
            <span><strong style="color: var(--ts-text-primary);" class="follower-count-val"><?= number_format($followerCount) ?></strong> Subscribers</span>
            <span>&bull;</span>
            <span><strong style="color: var(--ts-text-primary);"><?= number_format((int)($entityCounts['all'] ?? count($items))) ?></strong> Published Items</span>
          </div>
        </div>
      </div>

      <!-- Subscribe Button -->
      <div>
        <button type="button" id="singleCategorySubBtn" class="ts-btn ts-btn-md <?= $isSubscribed ? 'ts-btn-primary' : 'ts-btn-outline' ?>" onclick="toggleSingleSubscription(<?= $category['id'] ?>)" style="padding: 0.6rem 1.4rem; font-weight: 700; border-radius: 10px;">
          <i data-lucide="<?= $isSubscribed ? 'check' : 'bell' ?>" style="width: 16px; height: 16px;"></i>
          <span id="singleSubBtnText"><?= $isSubscribed ? 'Following Category' : 'Follow Category' ?></span>
        </button>
      </div>
    </div>

    <!-- Sibling / Child Subcategories Bar -->
    <?php if (!empty($subcategories)): ?>
      <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--ts-border); display: flex; align-items: center; gap: 0.5rem; overflow-x: auto;">
        <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--ts-text-muted); font-weight: 700; white-space: nowrap;">
          <?= empty($category['parent_id']) ? 'Subcategories:' : 'Related Subcategories:' ?>
        </span>
        <?php foreach ($subcategories as $sub): ?>
          <?php $subHref = url('/category/' . urlencode($sub['slug']) . (!empty($currentEntity) && $currentEntity !== 'all' ? '?entity=' . urlencode($currentEntity) : '')); ?>
          <a href="<?= $subHref ?>" class="ts-btn ts-btn-sm ts-btn-outline" style="white-space: nowrap; font-size: 0.78rem; padding: 0.25rem 0.65rem;">
            <i data-lucide="<?= htmlspecialchars($sub['icon_name'] ?: 'tag') ?>" style="width: 11px; height: 11px; color: <?= htmlspecialchars($sub['color_hex'] ?: '#38bdf8') ?>;"></i>
            <?= htmlspecialchars($sub['name']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Active-Service Entity Filter Bar -->
  <?php
    $enabledTypesList = $enabledTypes ?? \App\Core\SectionGate::getEnabledContentTypes();
    $scopeTabs = [
      'all' => ['label' => 'All Active', 'icon' => 'layers', 'count' => (int)($entityCounts['all'] ?? 0)]
    ];
    if (in_array('prompt', $enabledTypesList, true)) {
      $scopeTabs['image_prompt'] = ['label' => 'Image Prompts', 'icon' => 'image', 'count' => (int)($entityCounts['image_prompt'] ?? 0)];
      $scopeTabs['prompt'] = ['label' => 'Text Prompts', 'icon' => 'terminal', 'count' => (int)($entityCounts['prompt'] ?? 0)];
    }
    if (in_array('article', $enabledTypesList, true)) {
      $scopeTabs['article'] = ['label' => 'Articles', 'icon' => 'file-text', 'count' => (int)($entityCounts['article'] ?? 0)];
    }
    if (in_array('ai_tool', $enabledTypesList, true)) {
      $scopeTabs['ai_tool'] = ['label' => 'AI Tools', 'icon' => 'cpu', 'count' => (int)($entityCounts['ai_tool'] ?? 0)];
    }
    if (in_array('gpt_listing', $enabledTypesList, true)) {
      $scopeTabs['gpt_listing'] = ['label' => 'Custom GPTs', 'icon' => 'bot', 'count' => (int)($entityCounts['gpt_listing'] ?? 0)];
    }
    if (in_array('campaign', $enabledTypesList, true)) {
      $scopeTabs['campaign'] = ['label' => 'Challenges', 'icon' => 'flag', 'count' => (int)($entityCounts['campaign'] ?? 0)];
    }
  ?>
  <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 1.5rem;">
    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
      <?php foreach ($scopeTabs as $tabKey => $tabMeta): ?>
        <?php $isActiveTab = (($currentEntity ?? 'all') === $tabKey); ?>
        <a href="<?= url('/category/' . urlencode($category['slug']) . ($tabKey !== 'all' ? '?entity=' . urlencode($tabKey) : '')) ?>"
           class="ts-btn ts-btn-sm <?= $isActiveTab ? 'ts-btn-primary' : 'ts-btn-outline' ?>"
           style="border-radius: 999px; font-size: 0.8rem;">
          <i data-lucide="<?= $tabMeta['icon'] ?>" style="width: 13px; height: 13px;"></i>
          <span><?= htmlspecialchars($tabMeta['label']) ?></span>
          <span style="opacity: 0.8; font-weight: 700;">(<?= number_format($tabMeta['count']) ?>)</span>
        </a>
      <?php endforeach; ?>
    </div>
    <?php if (in_array('prompt', $enabledTypesList, true)): ?>
      <a href="<?= url('/prompts/images?category=' . urlencode($category['slug'])) ?>" class="ts-btn ts-btn-sm ts-btn-outline" style="border-radius: 999px; font-size: 0.78rem;">
        🎨 Open in Image Prompts Gallery &rarr;
      </a>
    <?php endif; ?>
  </div>

  <!-- Entities Grid -->
  <?php if (empty($items)): ?>
    <div class="ts-card" style="padding: 3rem; text-align: center; border-radius: 14px;">
      <i data-lucide="inbox" style="width: 44px; height: 44px; color: var(--ts-text-muted); margin-bottom: 0.75rem;"></i>
      <h3 style="color: var(--ts-text-primary); margin: 0 0 0.35rem 0;">No published items found</h3>
      <p style="color: var(--ts-text-secondary); font-size: 0.9rem; margin: 0;">
        No published content from active modules has been categorized under this filter yet.
      </p>
      <div style="margin-top: 1rem; display: flex; gap: 0.6rem; justify-content: center; flex-wrap: wrap;">
        <?php if ($currentEntity !== 'all'): ?>
          <a href="<?= url('/category/' . urlencode($category['slug']) . '?entity=all') ?>" class="ts-btn ts-btn-outline ts-btn-sm">
            View All in <?= htmlspecialchars($category['name']) ?>
          </a>
        <?php endif; ?>
        <a href="<?= url('/prompts/images') ?>" class="ts-btn ts-btn-primary ts-btn-sm">
          Explore Image Prompts
        </a>
      </div>
    </div>
  <?php else: ?>
    <div class="ts-visual-prompt-grid">
      <?php foreach ($items as $item): ?>
        <?php
          $isImagePrompt = (($item['content_type'] ?? '') === 'prompt' && ($item['prompt_type'] ?? '') === 'image');
          $routePrefix = \App\Core\NotificationHelper::contentRoutePrefix((string)($item['content_type'] ?? 'article'));
          $itemUrl = url($routePrefix . '/' . $item['slug']);
          $badge = $isImagePrompt
            ? ['Image Prompt', 'badge-rose']
            : ([
                'article' => ['Article', 'badge-amber'],
                'prompt' => ['Text Prompt', 'badge-purple'],
                'ai_tool' => ['AI Tool', 'badge-blue'],
                'gpt_listing' => ['Custom GPT', 'badge-emerald'],
                'campaign' => ['Challenge', 'badge-cyan']
              ][$item['content_type']] ?? ['Resource', 'badge-cyan']);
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
                <span class="ts-vpc-ar-pill"><?= !empty($item['category_is_primary']) ? '★ Primary' : 'Secondary' ?></span>
              </div>
            </div>
            <div class="ts-vpc-body">
              <div class="ts-vpc-cat-row">
                <span class="ts-vpc-cat-chip"><?= htmlspecialchars($category['name']) ?></span>
              </div>
              <h3 class="ts-vpc-title"><?= htmlspecialchars($item['title']) ?></h3>
              <div class="ts-vpc-footer">
                <span class="ts-vpc-copies">
                  <i data-lucide="copy" style="width: 12px; height: 12px;"></i>
                  <span><?= number_format((int)($item['copy_count'] ?? 0)) ?> copies</span>
                </span>
                <span class="ts-vpc-cta">
                  <span>Open Prompt</span>
                  <i data-lucide="arrow-right" style="width: 12px; height: 12px;"></i>
                </span>
              </div>
            </div>
          </a>
        <?php else: ?>
          <div class="ts-text-prompt-card">
            <div class="ts-tpc-header">
              <span class="admin-pill-badge <?= $badge[1] ?>" style="font-size: 0.7rem;">
                <?= $badge[0] ?>
              </span>
              <?php if (!empty($item['category_is_primary'])): ?>
                <span style="font-size: 0.7rem; color: #10b981; font-weight: 700;">★ Primary</span>
              <?php else: ?>
                <span style="font-size: 0.7rem; color: var(--ts-text-muted);">Secondary</span>
              <?php endif; ?>
            </div>
            <div class="ts-tpc-body">
              <h3 class="ts-tpc-title">
                <a href="<?= $itemUrl ?>">
                  <?= htmlspecialchars($item['title']) ?>
                </a>
              </h3>
              <p class="ts-tpc-summary">
                <?= htmlspecialchars($item['summary'] ?: mb_substr(strip_tags($item['body_html'] ?? ''), 0, 120) . '...') ?>
              </p>
              <div class="ts-vpc-footer">
                <span class="ts-vpc-copies">
                  <?php if (($item['content_type'] ?? '') === 'prompt'): ?>
                    <i data-lucide="copy" style="width: 12px; height: 12px;"></i>
                    <span><?= number_format((int)($item['copy_count'] ?? 0)) ?> copies</span>
                  <?php else: ?>
                    <span>By <?= htmlspecialchars($item['author_name'] ?? 'TechScout') ?></span>
                  <?php endif; ?>
                </span>
                <a href="<?= $itemUrl ?>" class="ts-vpc-cta" style="text-decoration: none;">
                  <span>Open <?= $badge[0] ?></span>
                  <i data-lucide="arrow-right" style="width: 12px; height: 12px;"></i>
                </a>
              </div>
            </div>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

<script>
function toggleSingleSubscription(catId) {
    var btn = document.getElementById('singleCategorySubBtn');
    var btnText = document.getElementById('singleSubBtnText');

    fetch('<?= url('/category/subscribe/') ?>' + catId, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(function(res) {
        if (res.status === 401) {
            window.location.href = '<?= url("/auth/login") ?>';
            return null;
        }
        return res.json();
    })
    .then(function(data) {
        if (!data) return;
        if (!data.success) {
            alert(data.error || 'Could not update subscription');
            return;
        }

        var isSubbed = data.is_subscribed;
        var countEl = document.querySelector('.follower-count-val');
        if (countEl) {
            countEl.innerText = data.follower_count;
        }

        if (isSubbed) {
            btn.className = 'ts-btn ts-btn-md ts-btn-primary';
            btnText.innerText = 'Following Category';
            btn.querySelector('i').setAttribute('data-lucide', 'check');
        } else {
            btn.className = 'ts-btn ts-btn-md ts-btn-outline';
            btnText.innerText = 'Follow Category';
            btn.querySelector('i').setAttribute('data-lucide', 'bell');
        }

        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons({ root: btn });
        }
    })
    .catch(function(err) {
        console.error('Subscription error:', err);
    });
}
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
