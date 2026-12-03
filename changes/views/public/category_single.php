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
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.5rem;">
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
        ?>
        <div class="ts-card" style="display: flex; flex-direction: column; padding: 0; overflow: hidden; border-radius: 14px; background: var(--ts-bg-surface); border: 1px solid var(--ts-border-main);">
          <?php if ($hasThumb): ?>
            <a href="<?= $itemUrl ?>" style="display: block; height: 220px; overflow: hidden; background: var(--ts-bg-surface-elevated); position: relative;">
              <img src="<?= htmlspecialchars($thumbUrl) ?>" alt="<?= htmlspecialchars($item['title']) ?>" loading="lazy" style="width: 100%; height: 100%; object-fit: cover;">
            </a>
          <?php endif; ?>
          <div style="display: flex; flex-direction: column; padding: 1.35rem; flex: 1;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; gap: 0.5rem;">
              <span class="admin-pill-badge <?= $badge[1] ?>" style="font-size: 0.7rem;">
                <?= $badge[0] ?>
              </span>
              <?php if (!empty($item['category_is_primary'])): ?>
                <span style="font-size: 0.7rem; color: #10b981; font-weight: 700;">★ Primary Category</span>
              <?php else: ?>
                <span style="font-size: 0.7rem; color: var(--ts-text-muted);">Secondary Category</span>
              <?php endif; ?>
            </div>

            <h3 style="font-size: 1.12rem; color: var(--ts-text-primary); margin: 0 0 0.5rem 0; line-height: 1.35;">
              <a href="<?= $itemUrl ?>" style="color: var(--ts-text-primary); text-decoration: none;">
                <?= htmlspecialchars($item['title']) ?>
              </a>
            </h3>

            <p style="font-size: 0.85rem; color: var(--ts-text-secondary); line-height: 1.5; margin: 0 0 1rem 0; flex: 1;">
              <?= htmlspecialchars($item['summary'] ?: mb_substr(strip_tags($item['body_html'] ?? ''), 0, 120) . '...') ?>
            </p>

            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.78rem; color: var(--ts-text-muted); border-top: 1px solid var(--ts-border-main); padding-top: 0.75rem;">
              <span>
                <?php if (($item['content_type'] ?? '') === 'prompt'): ?>
                  📋 <?= number_format((int)($item['copy_count'] ?? 0)) ?> copies
                <?php else: ?>
                  By <?= htmlspecialchars($item['author_name'] ?? 'TechScout') ?>
                <?php endif; ?>
              </span>
              <a href="<?= $itemUrl ?>" style="color: var(--ts-primary); text-decoration: none; font-weight: 700;">
                Open <?= $badge[0] ?> &rarr;
              </a>
            </div>
          </div>
        </div>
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
