<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\Auth;
use App\Core\SectionGate;
use App\Models\Content;

class CategoryController {

    /**
     * Build the list of `categories.applicable_to` values matching enabled public sections.
     */
    private function getEnabledApplicableScopes(array $enabledTypes): array {
        $scopes = [];
        foreach ($enabledTypes as $t) {
            $scopes[] = $t;
            if ($t === 'prompt') {
                $scopes[] = 'image_prompt';
                $scopes[] = 'text_prompt';
            }
        }
        return array_values(array_unique($scopes));
    }

    /**
     * Public Categories & Subcategories Explorer (strictly scoped to enabled services)
     */
    public function index(Request $request): void {
        $q = trim((string)$request->query('q', ''));
        $enabledTypes = SectionGate::getEnabledContentTypes();
        $enabledApplicable = $this->getEnabledApplicableScopes($enabledTypes);
        $requestedScope = trim((string)$request->query('entity', 'all'));
        $entityScope = ($requestedScope === 'all' || in_array($requestedScope, $enabledApplicable, true)) ? $requestedScope : 'all';

        $user = Auth::user();
        $userId = $user ? (int)$user['id'] : 0;

        $hasCc = false;
        try {
            $check = Database::fetch("SHOW TABLES LIKE 'content_categories'");
            $hasCc = !empty($check);
        } catch (\Throwable $e) {}
        $hasCsc = Content::hasSecondaryCategoriesTable();

        $rootCategories = [];
        $subsByParent = [];

        if (!empty($enabledTypes)) {
            $typePh = implode(',', array_fill(0, count($enabledTypes), '?'));
            $countSubqueryCond = "cnt.category_id = c.id";
            if ($hasCc) {
                $countSubqueryCond .= " OR EXISTS (SELECT 1 FROM content_categories cc_i WHERE cc_i.content_id = cnt.id AND cc_i.category_id = c.id)";
            }
            if ($hasCsc) {
                $countSubqueryCond .= " OR EXISTS (SELECT 1 FROM content_secondary_categories csc_i WHERE csc_i.content_id = cnt.id AND csc_i.category_id = c.id)";
            }

            $extraKindSql = '';
            $extraKindParams = [];
            if ($entityScope === 'image_prompt') {
                $extraKindSql = " AND cnt.content_type = 'prompt' AND EXISTS (SELECT 1 FROM prompts p_i WHERE p_i.content_id = cnt.id AND p_i.prompt_type = 'image')";
            } elseif ($entityScope === 'text_prompt' || $entityScope === 'prompt') {
                $extraKindSql = " AND cnt.content_type = 'prompt' AND NOT EXISTS (SELECT 1 FROM prompts p_i WHERE p_i.content_id = cnt.id AND p_i.prompt_type = 'image')";
            } elseif ($entityScope !== 'all') {
                $extraKindSql = " AND cnt.content_type = ?";
                $extraKindParams[] = $entityScope;
            }

            $itemCountSubquery = "(SELECT COUNT(DISTINCT cnt.id) FROM contents cnt WHERE cnt.status = 'published' AND cnt.visibility = 'public' AND cnt.content_type IN ({$typePh}){$extraKindSql} AND ({$countSubqueryCond}))";
            $subqueryBaseParams = array_merge($enabledTypes, $extraKindParams);

            // Fetch all subcategories with live scoped item counts
            $subSql = "
                SELECT c.*,
                       p.name as parent_name,
                       p.slug as parent_slug,
                       {$itemCountSubquery} as total_items
                FROM categories c
                JOIN categories p ON c.parent_id = p.id
                WHERE c.parent_id IS NOT NULL
                ORDER BY p.name ASC, c.sort_order ASC, c.name ASC
            ";
            $allSubcategories = Database::query($subSql, $subqueryBaseParams);

            foreach ($allSubcategories as $sub) {
                $subItems = (int)($sub['total_items'] ?? 0);
                $subApplicable = (string)($sub['applicable_to'] ?? 'all');
                $matchesEnabledScope = ($subItems > 0) || in_array($subApplicable, $enabledApplicable, true);
                if ($entityScope !== 'all' && $subItems === 0 && $subApplicable !== $entityScope) {
                    $matchesEnabledScope = false;
                }
                if ($matchesEnabledScope) {
                    $subsByParent[(int)$sub['parent_id']][] = $sub;
                }
            }

            // Fetch Root Categories with live scoped item counts
            $rootSql = "
                SELECT c.*,
                       {$itemCountSubquery} as direct_items
                FROM categories c
                WHERE c.parent_id IS NULL
            ";
            $rootParams = $subqueryBaseParams;
            if ($q !== '') {
                $rootSql .= " AND (c.name LIKE ? OR c.description LIKE ? OR EXISTS (SELECT 1 FROM categories sc WHERE sc.parent_id = c.id AND sc.name LIKE ?))";
                $rootParams[] = "%{$q}%";
                $rootParams[] = "%{$q}%";
                $rootParams[] = "%{$q}%";
            }
            $rootSql .= " ORDER BY c.sort_order ASC, c.name ASC";
            $rawRoots = Database::query($rootSql, $rootParams);

            foreach ($rawRoots as $root) {
                $rid = (int)$root['id'];
                $childSubs = $subsByParent[$rid] ?? [];
                $childItemSum = 0;
                foreach ($childSubs as $cs) {
                    $childItemSum += (int)($cs['total_items'] ?? 0);
                }
                $directItems = (int)($root['direct_items'] ?? 0);
                $root['total_items'] = $directItems + $childItemSum;
                $root['subcategories_count'] = count($childSubs);

                $rootApplicable = (string)($root['applicable_to'] ?? 'all');
                $matchesEnabled = ($root['total_items'] > 0)
                    || !empty($childSubs)
                    || in_array($rootApplicable, $enabledApplicable, true);

                if ($entityScope !== 'all' && $root['total_items'] === 0 && empty($childSubs) && $rootApplicable !== $entityScope) {
                    $matchesEnabled = false;
                }
                if ($matchesEnabled) {
                    $rootCategories[] = $root;
                }
            }
        }

        // Subscriptions
        $subscribedCatIds = [];
        if ($userId > 0) {
            try {
                $catSubs = Database::query("SELECT subscribable_id FROM user_subscriptions WHERE user_id = ? AND subscribable_type = 'category'", [$userId]);
                $subscribedCatIds = array_map('intval', array_column($catSubs, 'subscribable_id'));
            } catch (\Throwable $e) {}
        }

        // Subscriber counts per category
        $subscriberCounts = [];
        try {
            $subCountsRaw = Database::query("SELECT subscribable_id, COUNT(*) as cnt FROM user_subscriptions WHERE subscribable_type = 'category' GROUP BY subscribable_id");
            foreach ($subCountsRaw as $sc) {
                $subscriberCounts[(int)$sc['subscribable_id']] = (int)$sc['cnt'];
            }
        } catch (\Throwable $e) {}

        Response::view('public/categories', [
            'title' => 'Explore Categories & Subcategories | TechScout',
            'rootCategories' => $rootCategories,
            'subsByParent' => $subsByParent,
            'subscribedCatIds' => $subscribedCatIds,
            'subscriberCounts' => $subscriberCounts,
            'currentScope' => $entityScope,
            'enabledTypes' => $enabledTypes,
            'searchQuery' => $q
        ]);
    }

    /**
     * Single Category or Subcategory Showcase (strictly scoped to enabled services + primary & secondary categories)
     */
    public function show(Request $request, array $params = []): void {
        $slug = $params['slug'] ?? '';
        $enabledTypes = SectionGate::getEnabledContentTypes();
        $enabledApplicable = $this->getEnabledApplicableScopes($enabledTypes);

        $requestedEntity = trim((string)$request->query('entity', 'all'));
        if ($requestedEntity === 'text_prompt') {
            $requestedEntity = 'prompt';
        }
        $entityType = ($requestedEntity === 'all' || in_array($requestedEntity, $enabledApplicable, true))
            ? $requestedEntity
            : 'all';

        $category = Database::fetch("SELECT c.*, p.name as parent_name, p.slug as parent_slug FROM categories c LEFT JOIN categories p ON c.parent_id = p.id WHERE c.slug = ?", [$slug]);

        if (!$category) {
            Response::redirect('/categories');
            return;
        }

        $user = Auth::user();
        $userId = $user ? (int)$user['id'] : 0;
        $isSubscribed = false;
        if ($userId > 0) {
            try {
                $sub = Database::fetch("SELECT id FROM user_subscriptions WHERE user_id = ? AND subscribable_type = 'category' AND subscribable_id = ?", [$userId, $category['id']]);
                $isSubscribed = !empty($sub);
            } catch (\Throwable $e) {}
        }

        $followerCount = 0;
        try {
            $followerCount = (int)(Database::fetch("SELECT COUNT(*) as c FROM user_subscriptions WHERE subscribable_type = 'category' AND subscribable_id = ?", [$category['id']])['c'] ?? 0);
        } catch (\Throwable $e) {}

        // Fetch subcategories if this is a root category, or siblings if it is a subcategory
        $subcategories = [];
        $childCategoryIds = [];
        if (empty($category['parent_id'])) {
            $subcategories = Database::query("SELECT * FROM categories WHERE parent_id = ? ORDER BY sort_order ASC, name ASC", [$category['id']]);
            $childCategoryIds = array_map('intval', array_column($subcategories, 'id'));
        } else {
            $subcategories = Database::query("SELECT * FROM categories WHERE parent_id = ? AND id != ? ORDER BY sort_order ASC, name ASC", [$category['parent_id'], $category['id']]);
        }

        $hasCc = false;
        try {
            $check = Database::fetch("SHOW TABLES LIKE 'content_categories'");
            $hasCc = !empty($check);
        } catch (\Throwable $e) {}
        $hasCsc = Content::hasSecondaryCategoriesTable();

        // Target category IDs: exact category (+ direct children if viewing a root pillar)
        $targetCatIds = array_values(array_unique(array_merge([(int)$category['id']], $childCategoryIds)));
        $catPh = implode(',', array_fill(0, count($targetCatIds), '?'));

        $items = [];
        $entityCounts = [
            'all' => 0,
            'image_prompt' => 0,
            'prompt' => 0,
            'article' => 0,
            'ai_tool' => 0,
            'gpt_listing' => 0,
            'campaign' => 0
        ];

        if (!empty($enabledTypes)) {
            $typePh = implode(',', array_fill(0, count($enabledTypes), '?'));

            // Build category membership clause across primary `contents.category_id`, `content_categories`, and `content_secondary_categories`
            $catMatchParts = ["c.category_id IN ({$catPh})"];
            $catMatchParams = $targetCatIds;

            if ($hasCc) {
                $catMatchParts[] = "EXISTS (SELECT 1 FROM content_categories cc_m WHERE cc_m.content_id = c.id AND cc_m.category_id IN ({$catPh}))";
                $catMatchParams = array_merge($catMatchParams, $targetCatIds);
            }
            if ($hasCsc) {
                $catMatchParts[] = "EXISTS (SELECT 1 FROM content_secondary_categories csc_m WHERE csc_m.content_id = c.id AND csc_m.category_id IN ({$catPh}))";
                $catMatchParams = array_merge($catMatchParams, $targetCatIds);
            }
            $catMatchSql = '(' . implode(' OR ', $catMatchParts) . ')';

            // Primary-vs-Secondary indicator for this category
            $primaryCheckSql = "CASE WHEN c.category_id = ? THEN 1 ELSE 0 END";
            $primaryParams = [(int)$category['id']];

            $contentSql = "
                SELECT c.*,
                       {$primaryCheckSql} AS category_is_primary,
                       a.display_name AS author_name,
                       a.slug AS author_slug,
                       a.avatar_url AS author_avatar,
                       p.prompt_type,
                       p.copy_count,
                       p.target_models
                FROM contents c
                LEFT JOIN authors a ON c.author_id = a.id
                LEFT JOIN prompts p ON p.content_id = c.id
                WHERE c.status = 'published'
                  AND c.visibility = 'public'
                  AND c.content_type IN ({$typePh})
                  AND {$catMatchSql}
            ";
            $contentParams = array_merge($primaryParams, $enabledTypes, $catMatchParams);

            if ($entityType === 'image_prompt') {
                $contentSql .= " AND c.content_type = 'prompt' AND p.prompt_type = 'image'";
            } elseif ($entityType === 'prompt') {
                $contentSql .= " AND c.content_type = 'prompt' AND (p.prompt_type IS NULL OR p.prompt_type != 'image')";
            } elseif ($entityType !== 'all') {
                $contentSql .= " AND c.content_type = ?";
                $contentParams[] = $entityType;
            }

            $contentSql .= " ORDER BY category_is_primary DESC, c.is_featured DESC, c.published_at DESC LIMIT 60";
            $items = Database::query($contentSql, $contentParams);

            // Accurate entity breakdown counts across all enabled types
            $countSql = "
                SELECT
                    CASE
                        WHEN c.content_type = 'prompt' AND p.prompt_type = 'image' THEN 'image_prompt'
                        ELSE c.content_type
                    END AS entity_bucket,
                    COUNT(DISTINCT c.id) AS cnt
                FROM contents c
                LEFT JOIN prompts p ON p.content_id = c.id
                WHERE c.status = 'published'
                  AND c.visibility = 'public'
                  AND c.content_type IN ({$typePh})
                  AND {$catMatchSql}
                GROUP BY entity_bucket
            ";
            $countRows = Database::query($countSql, array_merge($enabledTypes, $catMatchParams));
            foreach ($countRows as $row) {
                $bucket = (string)$row['entity_bucket'];
                if (isset($entityCounts[$bucket])) {
                    $entityCounts[$bucket] = (int)$row['cnt'];
                    $entityCounts['all'] += (int)$row['cnt'];
                }
            }
        }

        Response::view('public/category_single', [
            'title' => htmlspecialchars($category['name']) . ' | Categories | TechScout',
            'category' => $category,
            'subcategories' => $subcategories,
            'items' => $items,
            'isSubscribed' => $isSubscribed,
            'followerCount' => $followerCount,
            'currentEntity' => $entityType,
            'entityCounts' => $entityCounts,
            'enabledTypes' => $enabledTypes
        ]);
    }

    /**
     * AJAX Category Subscription Toggle
     */
    public function toggleSubscribe(Request $request, array $params = []): void {
        header('Content-Type: application/json; charset=utf-8');

        if (!Auth::check()) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'Please sign in to subscribe to categories and topics.',
                'redirect' => url('/auth/login')
            ]);
            exit;
        }

        $catId = (int)($params['id'] ?? 0);
        $userId = (int)Auth::id();

        if ($catId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid category identifier.']);
            exit;
        }

        $cat = Database::fetch("SELECT id, name FROM categories WHERE id = ?", [$catId]);
        if (!$cat) {
            echo json_encode(['success' => false, 'error' => 'Category not found.']);
            exit;
        }

        $existing = Database::fetch("SELECT id FROM user_subscriptions WHERE user_id = ? AND subscribable_type = 'category' AND subscribable_id = ?", [$userId, $catId]);

        if ($existing) {
            Database::execute("DELETE FROM user_subscriptions WHERE id = ?", [$existing['id']]);
            $isSubscribed = false;
            $msg = "Unsubscribed from {$cat['name']}.";
        } else {
            Database::execute("INSERT INTO user_subscriptions (user_id, subscribable_type, subscribable_id, created_at) VALUES (?, 'category', ?, NOW())", [$userId, $catId]);
            $isSubscribed = true;
            $msg = "Subscribed to {$cat['name']}!";
        }

        $followerCount = (int)(Database::fetch("SELECT COUNT(*) as c FROM user_subscriptions WHERE subscribable_type = 'category' AND subscribable_id = ?", [$catId])['c'] ?? 0);

        echo json_encode([
            'success' => true,
            'is_subscribed' => $isSubscribed,
            'follower_count' => $followerCount,
            'message' => $msg
        ]);
        exit;
    }

    /**
     * Category Subscription Alias for Router compatibility
     */
    public function subscribe(Request $request, array $params = []): void {
        $this->toggleSubscribe($request, $params);
    }

    /**
     * Legacy Topics Redirection Helpers
     */
    public function legacyTopics(): void {
        Response::redirect('/categories', 301);
    }

    public function legacyTopicsRedirect(Request $request = null): void {
        Response::redirect('/categories', 301);
    }

    public function legacyTopicSingle(Request $request, array $params = []): void {
        $slug = $params['slug'] ?? ($request ? $request->param('slug', '') : '');
        Response::redirect('/category/' . urlencode($slug), 301);
    }

    public function legacyTopicSingleRedirect(Request $request = null, array $params = []): void {
        $slug = $params['slug'] ?? ($request ? $request->param('slug', '') : '');
        Response::redirect('/category/' . urlencode($slug), 301);
    }
}
