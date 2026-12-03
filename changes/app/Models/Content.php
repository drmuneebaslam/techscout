<?php
namespace App\Models;

use App\Core\Database;

class Content {
    private static ?bool $hasSecondaryTable = null;

    public static function hasSecondaryCategoriesTable(): bool {
        if (self::$hasSecondaryTable !== null) {
            return self::$hasSecondaryTable;
        }
        try {
            $rows = Database::query("SHOW TABLES LIKE 'content_secondary_categories'");
            self::$hasSecondaryTable = !empty($rows);
        } catch (\Throwable $e) {
            self::$hasSecondaryTable = false;
        }
        return self::$hasSecondaryTable;
    }

    public static function getFeed(?string $type = null, ?string $category = null, string $sort = 'latest', int $limit = 12, int $offset = 0, array $filters = []): array {
        $sql = "SELECT c.*, 
                       cat.name as category_name, cat.slug as category_slug, cat.color_hex as category_color, cat.parent_id,
                       pcat.name as parent_category_name, pcat.slug as parent_category_slug,
                       a.display_name as author_name, a.slug as author_slug, a.avatar_url as author_avatar, a.verification_badge,
                       art.reading_time_mins, art.difficulty_level,
                       tool.pricing_model, tool.rating_avg as tool_rating, tool.website_url,
                       gpt.openai_url, gpt.model_base, gpt.prompt_starters,
                       p.prompt_type, p.prompt_template, p.copy_count, p.template_variables, p.target_models,
                       camp.prize_pool, camp.end_date, camp.start_date, camp.campaign_type
                FROM contents c
                LEFT JOIN categories cat ON c.category_id = cat.id
                LEFT JOIN categories pcat ON cat.parent_id = pcat.id
                LEFT JOIN authors a ON c.author_id = a.id
                LEFT JOIN articles art ON c.id = art.content_id
                LEFT JOIN ai_tools tool ON c.id = tool.content_id
                LEFT JOIN gpt_listings gpt ON c.id = gpt.content_id
                LEFT JOIN prompts p ON c.id = p.content_id
                LEFT JOIN campaigns camp ON c.id = camp.content_id
                WHERE c.status = 'published' AND c.visibility = 'public'";
        
        $params = [];
        if ($type && $type !== 'all') {
            $sql .= " AND c.content_type = ?";
            $params[] = $type;
        }

        if (!empty($filters['allowed_types']) && is_array($filters['allowed_types'])) {
            $allowed = array_values(array_filter(array_map('strval', $filters['allowed_types'])));
            if (empty($allowed)) {
                return [];
            }
            $inClause = implode(',', array_fill(0, count($allowed), '?'));
            $sql .= " AND c.content_type IN ({$inClause})";
            $params = array_merge($params, $allowed);
        }

        if ($category && $category !== 'all') {
            $catConditions = [
                "cat.slug = ?",
                "cat.parent_id IN (SELECT subc.id FROM categories subc WHERE subc.slug = ?)",
                "EXISTS (SELECT 1 FROM content_categories cc_f INNER JOIN categories cat_f ON cat_f.id = cc_f.category_id WHERE cc_f.content_id = c.id AND (cat_f.slug = ? OR cat_f.parent_id IN (SELECT subc2.id FROM categories subc2 WHERE subc2.slug = ?)))"
            ];
            $params[] = $category;
            $params[] = $category;
            $params[] = $category;
            $params[] = $category;

            if (self::hasSecondaryCategoriesTable()) {
                $catConditions[] = "EXISTS (SELECT 1 FROM content_secondary_categories csc_f INNER JOIN categories cat_s ON cat_s.id = csc_f.category_id WHERE csc_f.content_id = c.id AND (cat_s.slug = ? OR cat_s.parent_id IN (SELECT subc3.id FROM categories subc3 WHERE subc3.slug = ?)))";
                $params[] = $category;
                $params[] = $category;
            }

            $sql .= " AND (" . implode(" OR ", $catConditions) . ")";
        }

        // Prompt Kind Filter (Text vs Image)
        if (!empty($filters['prompt_kind']) && $filters['prompt_kind'] !== 'all') {
            if ($filters['prompt_kind'] === 'image') {
                $sql .= " AND (p.prompt_type = 'image' 
                              OR cat.slug IN ('ai-image-prompts', 'midjourney', 'dall-e', 'flux', 'stable-diffusion', 'photorealism', '3d-renders', 'cyberpunk', 'anime', 'architecture', 'landscapes', 'fantasy') 
                              OR cat.parent_id IN (SELECT subc.id FROM categories subc WHERE subc.slug = 'ai-image-prompts')
                              OR p.target_models LIKE '%Midjourney%' 
                              OR p.target_models LIKE '%DALL-E%' 
                              OR p.target_models LIKE '%Flux%' 
                              OR p.target_models LIKE '%Stable Diffusion%'
                              OR p.target_models LIKE '%Leonardo%'
                              OR p.target_models LIKE '%Ideogram%')";
            } elseif ($filters['prompt_kind'] === 'text') {
                $sql .= " AND (p.prompt_type = 'text' 
                              OR (p.prompt_type IS NULL 
                                  AND cat.slug NOT IN ('ai-image-prompts', 'midjourney', 'dall-e', 'flux', 'stable-diffusion', 'photorealism', '3d-renders', 'cyberpunk', 'anime', 'architecture', 'landscapes', 'fantasy') 
                                  AND (p.target_models IS NULL OR (p.target_models NOT LIKE '%Midjourney%' AND p.target_models NOT LIKE '%Flux%' AND p.target_models NOT LIKE '%Stable Diffusion%'))))";
            }
        }

        // Search Filter
        if (!empty($filters['search'])) {
            $sql .= " AND (c.title LIKE ? OR c.summary LIKE ?)";
            $params[] = '%' . $filters['search'] . '%';
            $params[] = '%' . $filters['search'] . '%';
        }

        // Pricing Filter (AI Tools)
        if (!empty($filters['pricing']) && $filters['pricing'] !== 'all') {
            $sql .= " AND LOWER(tool.pricing_model) = ?";
            $params[] = strtolower($filters['pricing']);
        }

        // Reading Time Filter (Articles)
        if (!empty($filters['reading_time']) && $filters['reading_time'] !== 'all') {
            if ($filters['reading_time'] === 'short') {
                $sql .= " AND art.reading_time_mins <= 5";
            } elseif ($filters['reading_time'] === 'medium') {
                $sql .= " AND art.reading_time_mins > 5 AND art.reading_time_mins <= 10";
            } elseif ($filters['reading_time'] === 'deep') {
                $sql .= " AND art.reading_time_mins > 10";
            }
        }

        // Target Model Filter (Prompts & GPTs)
        if (!empty($filters['model']) && $filters['model'] !== 'all') {
            $sql .= " AND (p.target_models LIKE ? OR gpt.model_base LIKE ?)";
            $params[] = '%' . $filters['model'] . '%';
            $params[] = '%' . $filters['model'] . '%';
        }

        // Campaign Status Filter
        if (!empty($filters['campaign_status']) && $filters['campaign_status'] !== 'all') {
            if ($filters['campaign_status'] === 'active') {
                $sql .= " AND (camp.end_date IS NULL OR camp.end_date >= NOW())";
            } elseif ($filters['campaign_status'] === 'completed') {
                $sql .= " AND camp.end_date < NOW()";
            }
        }

        switch ($sort) {
            case 'trending':
                $sql .= " ORDER BY c.is_pinned DESC, c.is_trending DESC, c.reaction_count DESC, c.view_count DESC, c.published_at DESC";
                break;
            case 'popular':
                $sql .= " ORDER BY c.is_pinned DESC, c.view_count DESC, c.reaction_count DESC";
                break;
            case 'featured':
                $sql .= " ORDER BY c.is_pinned DESC, c.is_featured DESC, c.published_at DESC";
                break;
            case 'rating':
                $sql .= " ORDER BY c.is_pinned DESC, tool.rating_avg DESC, c.view_count DESC";
                break;
            case 'copies':
                $sql .= " ORDER BY c.is_pinned DESC, p.copy_count DESC, c.view_count DESC";
                break;
            case 'reading_time':
                $sql .= " ORDER BY c.is_pinned DESC, art.reading_time_mins ASC, c.published_at DESC";
                break;
            case 'algorithmic':
            case 'latest':
            default:
                // Advanced Engagement & Freshness Algorithm with Hourly Rotation
                // Prevents static feeds by combining views, reactions, and an hourly random seed
                $sql .= " ORDER BY c.is_pinned DESC, ((COALESCE(c.reaction_count, 0) * 10) + COALESCE(c.view_count, 0) + 1) * RAND(UNIX_TIMESTAMP(NOW()) DIV 3600) DESC, c.published_at DESC";
                break;
        }

        $sql .= " LIMIT {$limit} OFFSET {$offset}";
        return Database::cachedQuery($sql, $params, 300, ['contents', 'feed']);
    }

    public static function findBySlug(string $slug): ?array {
        $sql = "SELECT c.*, 
                       cat.name as category_name, cat.slug as category_slug, cat.color_hex as category_color, cat.topic_id, cat.parent_id,
                       pcat.name as parent_category_name, pcat.slug as parent_category_slug, pcat.id as parent_category_id,
                       t.name as topic_name, t.slug as topic_slug, t.icon_name as topic_icon, t.color_hex as topic_color,
                       a.id as author_id, a.display_name as author_name, a.slug as author_slug, a.headline as author_headline, a.bio as author_bio, a.avatar_url as author_avatar, a.verification_badge, a.reputation_score, a.follower_count as author_followers,
                       art.reading_time_mins, art.difficulty_level, art.table_of_contents, art.citation_sources,
                       tool.*, tool.rating_avg as tool_rating, tool.rating_count as tool_reviews,
                       gpt.openai_url, gpt.model_base, gpt.prompt_starters,
                       p.prompt_type, p.prompt_template, p.template_variables, p.target_models, p.copy_count, p.sample_output,
                       camp.campaign_type, camp.start_date, camp.end_date, camp.prize_pool, camp.rules_markdown,
                       c.slug as slug, c.id as id
                FROM contents c
                LEFT JOIN categories cat ON c.category_id = cat.id
                LEFT JOIN categories pcat ON cat.parent_id = pcat.id
                LEFT JOIN topics t ON cat.topic_id = t.id
                LEFT JOIN authors a ON c.author_id = a.id
                LEFT JOIN articles art ON c.id = art.content_id
                LEFT JOIN ai_tools tool ON c.id = tool.content_id
                LEFT JOIN gpt_listings gpt ON c.id = gpt.content_id
                LEFT JOIN prompts p ON c.id = p.content_id
                LEFT JOIN campaigns camp ON c.id = camp.content_id
                WHERE c.slug = ?";
        
        return Database::cachedFetch($sql, [$slug], 600, ['contents', 'content:slug:' . $slug]);
    }

    public static function invalidateCache(?int $id = null, ?string $slug = null): void {
        \App\Core\Cache::invalidateTag('contents');
        \App\Core\Cache::invalidateTag('feed');
        if ($id) {
            \App\Core\Cache::invalidateTag('content:' . $id);
        }
        if ($slug) {
            \App\Core\Cache::invalidateTag('content:slug:' . $slug);
        }
    }

    /**
     * Returns per-reaction breakdown ('like','clap','rocket','insightful','mind_blown')
     * combining genuine rows from `reactions` + simulated per-type counters in `internal_notes`
     * + proportional distribution of any legacy aggregate delta in `contents.reaction_count`.
     */
    public static function getReactionBreakdown(int $contentId, ?int $storedTotal = null, ?string $internalNotesJson = null): array {
        $types = ['like', 'clap', 'rocket', 'insightful', 'mind_blown'];
        $counts = array_fill_keys($types, 0);

        if ($contentId <= 0) {
            return ['counts' => $counts, 'total' => 0];
        }

        if ($storedTotal === null || $internalNotesJson === null) {
            try {
                $row = Database::fetch("SELECT reaction_count, internal_notes FROM contents WHERE id = ?", [$contentId]);
                if ($row) {
                    if ($storedTotal === null) {
                        $storedTotal = (int)($row['reaction_count'] ?? 0);
                    }
                    if ($internalNotesJson === null) {
                        $internalNotesJson = (string)($row['internal_notes'] ?? '');
                    }
                }
            } catch (\Throwable $e) {}
        }

        // 1. Real user reactions from relational `reactions` table
        try {
            $rows = Database::query(
                "SELECT reaction_type, COUNT(*) AS cnt FROM reactions WHERE content_id = ? GROUP BY reaction_type",
                [$contentId]
            );
            foreach ($rows as $r) {
                $rt = (string)($r['reaction_type'] ?? '');
                if (array_key_exists($rt, $counts)) {
                    $counts[$rt] += (int)($r['cnt'] ?? 0);
                }
            }
        } catch (\Throwable $e) {}

        // 2. Simulated per-type reactions persisted in `contents.internal_notes` JSON
        if (!empty($internalNotesJson)) {
            $notes = json_decode($internalNotesJson, true);
            if (is_array($notes) && !empty($notes['simulated_reactions']) && is_array($notes['simulated_reactions'])) {
                foreach ($types as $t) {
                    $simVal = (int)($notes['simulated_reactions'][$t] ?? 0);
                    if ($simVal > 0) {
                        $counts[$t] += $simVal;
                    }
                }
            }
        }

        // 3. Reconcile legacy aggregate reaction_count delta deterministically across the 5 reaction types
        $sumNow = array_sum($counts);
        $targetTotal = max($sumNow, max(0, (int)($storedTotal ?? 0)));
        $delta = $targetTotal - $sumNow;
        if ($delta > 0) {
            $weights = [
                'like' => 0.36,
                'clap' => 0.24,
                'rocket' => 0.18,
                'insightful' => 0.13,
                'mind_blown' => 0.09,
            ];
            $allocated = 0;
            foreach ($weights as $t => $w) {
                $share = (int)floor($delta * $w);
                $counts[$t] += $share;
                $allocated += $share;
            }
            $rem = $delta - $allocated;
            $idx = 0;
            while ($rem > 0) {
                $t = $types[$idx % count($types)];
                $counts[$t] += 1;
                $rem--;
                $idx++;
            }
        }

        return [
            'counts' => $counts,
            'total' => array_sum($counts),
        ];
    }

    /**
     * Returns effective bookmark/save count combining genuine `bookmarks` rows and `contents.bookmark_count`.
     */
    public static function getBookmarkCount(int $contentId, ?int $storedTotal = null): int {
        if ($contentId <= 0) {
            return 0;
        }
        $realCount = 0;
        try {
            $realCount = (int)(Database::fetch("SELECT COUNT(*) AS c FROM bookmarks WHERE content_id = ?", [$contentId])['c'] ?? 0);
        } catch (\Throwable $e) {}

        if ($storedTotal === null) {
            try {
                $storedTotal = (int)(Database::fetch("SELECT bookmark_count FROM contents WHERE id = ?", [$contentId])['bookmark_count'] ?? 0);
            } catch (\Throwable $e) {
                $storedTotal = 0;
            }
        }

        return max($realCount, max(0, (int)$storedTotal));
    }

    public static function incrementViews(int $id): void {
        // Admin views do NOT count towards analytics
        if (\App\Core\Auth::isAdmin()) {
            return;
        }

        // Author views of own content do NOT count towards analytics
        $userId = \App\Core\Auth::id();
        if ($userId) {
            $item = Database::fetch("SELECT c.author_id, a.user_id FROM contents c LEFT JOIN authors a ON c.author_id = a.id WHERE c.id = ?", [$id]);
            if ($item && !empty($item['user_id']) && (int)$item['user_id'] === (int)$userId) {
                return;
            }
        }

        Database::execute("UPDATE contents SET view_count = view_count + 1 WHERE id = ?", [$id]);
    }

    public static function getTagsForContent(int $contentId): array {
        $seen = [];
        $merged = [];

        if (self::hasSecondaryCategoriesTable()) {
            try {
                $rows = Database::query("SELECT c.id, c.name, c.slug FROM categories c INNER JOIN content_secondary_categories csc ON c.id = csc.category_id WHERE csc.content_id = ?", [$contentId]);
                foreach ($rows as $r) {
                    $seen[(int)$r['id']] = true;
                    $merged[] = $r;
                }
            } catch (\Throwable $e) {}
        }

        try {
            $rows = Database::query("SELECT c.id, c.name, c.slug FROM categories c INNER JOIN content_categories cc ON c.id = cc.category_id WHERE cc.content_id = ? AND cc.is_primary = 0", [$contentId]);
            foreach ($rows as $r) {
                if (empty($seen[(int)$r['id']])) {
                    $seen[(int)$r['id']] = true;
                    $merged[] = $r;
                }
            }
        } catch (\Throwable $e) {}

        return $merged;
    }

    public static function getRelatedPrompts(int $promptId, bool $isImage, ?int $primaryCatId = null, array $secondaryCatIds = [], int $limit = 4): array {
        $limit = max(1, min(12, $limit));
        $catIds = array_values(array_unique(array_filter(
            array_map('intval', array_merge([$primaryCatId ?: 0], $secondaryCatIds)),
            fn($v) => $v > 0
        )));

        $params = [];
        $scoreParts = ['0'];

        if (!empty($primaryCatId) && $primaryCatId > 0) {
            $scoreParts[] = "(CASE WHEN c.category_id = ? THEN 12 ELSE 0 END)";
            $params[] = (int)$primaryCatId;
        }

        if (!empty($catIds)) {
            $ph = implode(',', array_fill(0, count($catIds), '?'));
            $scoreParts[] = "(CASE WHEN c.category_id IN ({$ph}) THEN 8 ELSE 0 END)";
            $params = array_merge($params, $catIds);

            $scoreParts[] = "(CASE WHEN EXISTS (SELECT 1 FROM content_categories cc_r WHERE cc_r.content_id = c.id AND cc_r.category_id IN ({$ph})) THEN 6 ELSE 0 END)";
            $params = array_merge($params, $catIds);

            if (self::hasSecondaryCategoriesTable()) {
                $scoreParts[] = "(CASE WHEN EXISTS (SELECT 1 FROM content_secondary_categories csc_r WHERE csc_r.content_id = c.id AND csc_r.category_id IN ({$ph})) THEN 6 ELSE 0 END)";
                $params = array_merge($params, $catIds);
            }
        }

        $scoreExpr = implode(' + ', $scoreParts);

        $kindWhere = $isImage
            ? "(p.prompt_type = 'image' OR cat.slug IN ('ai-image-prompts', 'midjourney', 'dall-e', 'flux', 'stable-diffusion', 'photorealism', '3d-renders', 'cyberpunk', 'anime', 'architecture', 'landscapes', 'fantasy') OR cat.parent_id IN (SELECT subc.id FROM categories subc WHERE subc.slug = 'ai-image-prompts'))"
            : "(p.prompt_type = 'text' OR (p.prompt_type IS NULL AND cat.slug NOT IN ('ai-image-prompts', 'midjourney', 'dall-e', 'flux', 'stable-diffusion', 'photorealism', '3d-renders', 'cyberpunk', 'anime', 'architecture', 'landscapes', 'fantasy')))";

        $sql = "SELECT c.*,
                       cat.name AS category_name, cat.slug AS category_slug, cat.color_hex AS category_color,
                       a.display_name AS author_name, a.slug AS author_slug, a.avatar_url AS author_avatar,
                       p.prompt_type, p.copy_count, p.target_models,
                       ({$scoreExpr}) AS relevance_score
                FROM contents c
                LEFT JOIN categories cat ON c.category_id = cat.id
                LEFT JOIN authors a ON c.author_id = a.id
                LEFT JOIN prompts p ON c.id = p.content_id
                WHERE c.status = 'published'
                  AND c.visibility = 'public'
                  AND c.content_type = 'prompt'
                  AND c.id != ?
                  AND {$kindWhere}
                ORDER BY relevance_score DESC, c.is_featured DESC, COALESCE(p.copy_count, 0) DESC, c.view_count DESC, c.published_at DESC
                LIMIT {$limit}";
        $params[] = $promptId;

        $results = Database::query($sql, $params);
        if (!empty($results)) {
            return $results;
        }

        // Fallback to any other published prompt if none exist of the same kind
        return Database::query(
            "SELECT c.*, cat.name AS category_name, cat.slug AS category_slug,
                    a.display_name AS author_name, a.slug AS author_slug,
                    p.prompt_type, p.copy_count, p.target_models
             FROM contents c
             LEFT JOIN categories cat ON c.category_id = cat.id
             LEFT JOIN authors a ON c.author_id = a.id
             LEFT JOIN prompts p ON c.id = p.content_id
             WHERE c.status = 'published' AND c.visibility = 'public' AND c.content_type = 'prompt' AND c.id != ?
             ORDER BY c.is_featured DESC, COALESCE(p.copy_count, 0) DESC, c.view_count DESC
             LIMIT {$limit}",
            [$promptId]
        );
    }

    public static function search(string $query, string $type = 'all', int $limit = 20, ?array $allowedTypes = null): array {
        $limit = max(1, min(100, $limit));
        $term = "%{$query}%";
        $sql = "SELECT c.*, cat.name as category_name, cat.slug as category_slug,
                       a.display_name as author_name, a.slug as author_slug,
                       p.prompt_type, p.copy_count, p.target_models
                FROM contents c
                LEFT JOIN categories cat ON c.category_id = cat.id
                LEFT JOIN authors a ON c.author_id = a.id
                LEFT JOIN prompts p ON c.id = p.content_id
                WHERE c.status = 'published' AND c.visibility = 'public'
                  AND (c.title LIKE ? OR c.summary LIKE ? OR c.body_html LIKE ? OR p.prompt_template LIKE ? OR cat.name LIKE ?)";
        $params = [$term, $term, $term, $term, $term];

        if ($allowedTypes !== null) {
            $allowed = array_values(array_filter(array_map('strval', $allowedTypes)));
            if (empty($allowed)) {
                return [];
            }
            $inPh = implode(',', array_fill(0, count($allowed), '?'));
            $sql .= " AND c.content_type IN ({$inPh})";
            $params = array_merge($params, $allowed);
        }

        if ($type === 'image_prompt') {
            $sql .= " AND c.content_type = 'prompt' AND p.prompt_type = 'image'";
        } elseif ($type === 'text_prompt') {
            $sql .= " AND c.content_type = 'prompt' AND (p.prompt_type IS NULL OR p.prompt_type != 'image')";
        } elseif ($type !== 'all' && $type !== '') {
            $sql .= " AND c.content_type = ?";
            $params[] = $type;
        }

        $sql .= " ORDER BY c.is_featured DESC, c.view_count DESC, c.published_at DESC LIMIT {$limit}";
        return Database::query($sql, $params);
    }

    /**
     * Get personalized feed based on user subscriptions (topics, categories, authors)
     */
    public static function getPersonalizedFeed(int $userId, ?string $type = null, int $limit = 12): array {
        if ($userId <= 0) {
            return self::getFeed($type, null, 'trending', $limit);
        }

        // 1. Get subscribed topics
        $topicSubs = Database::query("SELECT subscribable_id FROM user_subscriptions WHERE user_id = ? AND subscribable_type = 'topic'", [$userId]);
        $topicIds = array_column($topicSubs, 'subscribable_id');

        // 2. Get categories under subscribed topics
        $topicCatIds = [];
        if (!empty($topicIds)) {
            $topicPlaceholders = implode(',', array_fill(0, count($topicIds), '?'));
            $topicCats = Database::query("SELECT id FROM categories WHERE topic_id IN ({$topicPlaceholders}) OR parent_id IN ({$topicPlaceholders})", array_merge($topicIds, $topicIds));
            $topicCatIds = array_column($topicCats, 'id');
        }

        // 3. Get directly subscribed categories
        $catSubs = Database::query("SELECT subscribable_id FROM user_subscriptions WHERE user_id = ? AND subscribable_type = 'category'", [$userId]);
        $directCatIds = array_column($catSubs, 'subscribable_id');

        $allTargetCategoryIds = array_unique(array_merge($topicCatIds, $directCatIds));

        // 4. Get followed authors
        $authorSubs = Database::query("SELECT subscribable_id FROM user_subscriptions WHERE user_id = ? AND subscribable_type = 'author' 
                                       UNION 
                                       SELECT following_author_id FROM follows WHERE follower_user_id = ?", [$userId, $userId]);
        $targetAuthorIds = array_unique(array_column($authorSubs, 'subscribable_id'));

        if (empty($allTargetCategoryIds) && empty($targetAuthorIds)) {
            // No subscriptions yet: return featured/trending items
            return self::getFeed($type, null, 'trending', $limit);
        }

        $conditions = [];
        $params = [];

        if (!empty($allTargetCategoryIds)) {
            $catPlaceholders = implode(',', array_fill(0, count($allTargetCategoryIds), '?'));
            $conditions[] = "c.category_id IN ({$catPlaceholders})";
            $params = array_merge($params, array_values($allTargetCategoryIds));
        }

        if (!empty($targetAuthorIds)) {
            $authorPlaceholders = implode(',', array_fill(0, count($targetAuthorIds), '?'));
            $conditions[] = "c.author_id IN ({$authorPlaceholders})";
            $params = array_merge($params, array_values($targetAuthorIds));
        }

        $whereClause = "(" . implode(' OR ', $conditions) . ")";

        $typeClause = "";
        if ($type && $type !== 'all') {
            $typeClause = " AND c.content_type = ?";
            $params[] = $type;
        }

        $sql = "SELECT c.*, 
                       cat.name as category_name, cat.slug as category_slug, cat.color_hex as category_color,
                       a.display_name as author_name, a.slug as author_slug, a.avatar_url as author_avatar, a.verification_badge,
                       art.reading_time_mins, art.difficulty_level,
                       tool.pricing_model, tool.rating_avg as tool_rating, tool.website_url,
                       gpt.openai_url, gpt.model_base, gpt.prompt_starters,
                       p.copy_count, p.template_variables,
                       camp.prize_pool, camp.end_date
                FROM contents c
                LEFT JOIN categories cat ON c.category_id = cat.id
                LEFT JOIN authors a ON c.author_id = a.id
                LEFT JOIN articles art ON c.id = art.content_id
                LEFT JOIN ai_tools tool ON c.id = tool.content_id
                LEFT JOIN gpt_listings gpt ON c.id = gpt.content_id
                LEFT JOIN prompts p ON c.id = p.content_id
                LEFT JOIN campaigns camp ON c.id = camp.content_id
                WHERE c.status = 'published' AND c.visibility = 'public' AND {$whereClause} {$typeClause}
                ORDER BY c.published_at DESC 
                LIMIT {$limit}";

        $results = Database::query($sql, $params);
        if (empty($results)) {
            return self::getFeed($type, null, 'trending', $limit);
        }
        return $results;
    }

    public static function getByTag(string $tagSlug, int $limit = 20): array {
        $sql = "SELECT c.*, 
                       cat.name as category_name, cat.slug as category_slug, cat.color_hex as category_color,
                       a.display_name as author_name, a.slug as author_slug, a.avatar_url as author_avatar,
                       art.reading_time_mins, art.difficulty_level,
                       tool.pricing_model, tool.rating_avg as tool_rating, tool.website_url,
                       gpt.openai_url, gpt.model_base,
                       p.copy_count
                FROM contents c
                JOIN content_secondary_categories csc ON c.id = csc.content_id
                JOIN categories sec_cat ON csc.category_id = sec_cat.id
                LEFT JOIN categories cat ON c.category_id = cat.id
                LEFT JOIN authors a ON c.author_id = a.id
                LEFT JOIN articles art ON c.id = art.content_id
                LEFT JOIN ai_tools tool ON c.id = tool.content_id
                LEFT JOIN gpt_listings gpt ON c.id = gpt.content_id
                LEFT JOIN prompts p ON c.id = p.content_id
                WHERE sec_cat.slug = ? AND c.status = 'published' AND c.visibility = 'public' AND c.content_type = 'article'
                ORDER BY c.published_at DESC LIMIT {$limit}";
        try {
            $results = Database::query($sql, [$tagSlug]);
            if (!empty($results)) {
                return $results;
            }
        } catch (\Throwable $e) {}

        try {
            $fallbackSql = "SELECT c.*, cat.name as category_name, cat.slug as category_slug,
                                   a.display_name as author_name, a.slug as author_slug, a.avatar_url as author_avatar,
                                   art.reading_time_mins, art.difficulty_level,
                                   tool.pricing_model, tool.rating_avg as tool_rating, tool.website_url,
                                   gpt.openai_url, gpt.model_base,
                                   p.copy_count
                            FROM contents c
                            JOIN content_categories cc ON c.id = cc.content_id AND cc.is_primary = 0
                            JOIN categories sec_cat ON cc.category_id = sec_cat.id
                            LEFT JOIN categories cat ON c.category_id = cat.id
                            LEFT JOIN authors a ON c.author_id = a.id
                            LEFT JOIN articles art ON c.id = art.content_id
                            LEFT JOIN ai_tools tool ON c.id = tool.content_id
                            LEFT JOIN gpt_listings gpt ON c.id = gpt.content_id
                            LEFT JOIN prompts p ON c.id = p.content_id
                            WHERE sec_cat.slug = ? AND c.status = 'published' AND c.visibility = 'public' AND c.content_type = 'article'
                            ORDER BY c.published_at DESC LIMIT {$limit}";
            return Database::query($fallbackSql, [$tagSlug]);
        } catch (\Throwable $e) {
            return [];
        }
    }
}

