<?php
declare(strict_types=1);

namespace App\Core;

class SectionGate {
    /**
     * Canonical catalog of toggleable public platform sections.
     * By default, only 'enable_prompts' is active; all other public sections
     * display the Coming Soon page with a "Go to Prompts" CTA until enabled in Admin.
     */
    public static function getPublicSections(): array {
        return [
            'enable_prompts' => [
                'flag_key' => 'enable_prompts',
                'title' => 'AI Prompt Library',
                'short_label' => 'Prompts',
                'tagline' => 'Text Prompts & Visual Image Prompts',
                'description' => 'Battle-tested LLM system prompts, text prompts, and curated Midjourney, Flux.1, and DALL-E image prompts.',
                'icon' => 'terminal',
                'accent' => '#10b981',
                'preview_url' => '/prompts',
                'default_enabled' => true,
            ],
            'enable_home' => [
                'flag_key' => 'enable_home',
                'title' => 'TechScout Main Hub',
                'short_label' => 'Home Hub',
                'tagline' => 'Unified AI & Engineering Discovery Feed',
                'description' => 'Our full multi-module discovery homepage is being finalized. Jump straight into our live Prompt Library in the meantime!',
                'icon' => 'radar',
                'accent' => '#38bdf8',
                'preview_url' => '/',
                'default_enabled' => false,
            ],
            'enable_articles' => [
                'flag_key' => 'enable_articles',
                'title' => 'Technical Articles & Editorial',
                'short_label' => 'Articles',
                'tagline' => 'Deep-Dive Engineering Guides & AI Briefings',
                'description' => 'In-depth architecture breakdowns, production tutorials, and curated AI journalism are launching soon.',
                'icon' => 'file-text',
                'accent' => '#6366f1',
                'preview_url' => '/blog',
                'default_enabled' => false,
            ],
            'enable_ai_tools' => [
                'flag_key' => 'enable_ai_tools',
                'title' => 'AI Tools Directory & Radar',
                'short_label' => 'AI Tools',
                'tagline' => 'Benchmarked AI Software & Developer Stack',
                'description' => 'Compare pricing, capabilities, and hands-on benchmarks across top AI developer tools — launching soon.',
                'icon' => 'cpu',
                'accent' => '#06b6d4',
                'preview_url' => '/tools',
                'default_enabled' => false,
            ],
            'enable_gpts' => [
                'flag_key' => 'enable_gpts',
                'title' => 'Custom GPT Agents Directory',
                'short_label' => 'Custom GPTs',
                'tagline' => 'Specialized AI Agents & Workflows',
                'description' => 'A curated directory of verified Custom GPT agents for coding, research, and automation is coming soon.',
                'icon' => 'bot',
                'accent' => '#a855f7',
                'preview_url' => '/gpts',
                'default_enabled' => false,
            ],
            'enable_challenges' => [
                'flag_key' => 'enable_challenges',
                'title' => 'Developer Challenges & Hackathons',
                'short_label' => 'Challenges',
                'tagline' => 'Build, Compete & Win Creator Bounties',
                'description' => 'Community coding hackathons, AI prompt challenges, and live voting competitions are rolling out soon.',
                'icon' => 'flag',
                'accent' => '#ec4899',
                'preview_url' => '/campaigns',
                'default_enabled' => false,
            ],
            'enable_jobs' => [
                'flag_key' => 'enable_jobs',
                'title' => 'Tech Jobs & AI Bounties Board',
                'short_label' => 'Jobs',
                'tagline' => 'High-Signal Engineering & AI Roles',
                'description' => 'Verified AI engineering roles, remote contracts, and builder bounties will open soon.',
                'icon' => 'briefcase',
                'accent' => '#f59e0b',
                'preview_url' => '/jobs',
                'default_enabled' => false,
            ],
            'enable_categories' => [
                'flag_key' => 'enable_categories',
                'title' => 'Categories & Topic Explorer',
                'short_label' => 'Categories',
                'tagline' => 'Scoped Taxonomy Browser for Active Modules',
                'description' => 'Browse categories and subcategories scoped automatically to currently active platform sections.',
                'icon' => 'layers',
                'accent' => '#14b8a6',
                'preview_url' => '/categories',
                'default_enabled' => true,
            ],
            'enable_search' => [
                'flag_key' => 'enable_search',
                'title' => 'Platform Search',
                'short_label' => 'Search',
                'tagline' => 'Instant Discovery Across Active Sections',
                'description' => 'Search across all currently active platform modules and prompt collections.',
                'icon' => 'search',
                'accent' => '#0ea5e9',
                'preview_url' => '/search',
                'default_enabled' => true,
            ],
            'enable_authors_public' => [
                'flag_key' => 'enable_authors_public',
                'title' => 'Creator Profiles & Author Portal',
                'short_label' => 'Creators',
                'tagline' => 'Public Author Portfolios & Applications',
                'description' => 'Public creator portfolios, follow feeds, and author applications are launching soon.',
                'icon' => 'users',
                'accent' => '#f472b6',
                'preview_url' => '/author/apply',
                'default_enabled' => false,
            ],
            'enable_sponsor' => [
                'flag_key' => 'enable_sponsor',
                'title' => 'Sponsorship & Advertising Portal',
                'short_label' => 'Sponsor',
                'tagline' => 'Partner With TechScout Builders',
                'description' => 'Self-serve sponsorship packages and featured placements are launching soon.',
                'icon' => 'sparkles',
                'accent' => '#eab308',
                'preview_url' => '/sponsor',
                'default_enabled' => false,
            ],
            'enable_support_help' => [
                'flag_key' => 'enable_support_help',
                'title' => 'Help Center, Support & About',
                'short_label' => 'Help & Info',
                'tagline' => 'Knowledge Base, Support Desk & Contact',
                'description' => 'Our public Help Center, Support Desk, and About pages are currently being prepared for launch.',
                'icon' => 'life-buoy',
                'accent' => '#60a5fa',
                'preview_url' => '/help',
                'default_enabled' => false,
            ],
        ];
    }

    /**
     * Check whether a given public section flag is currently enabled.
     */
    public static function isSectionEnabled(string $flagKey): bool {
        $sections = self::getPublicSections();
        $default = $sections[$flagKey]['default_enabled'] ?? false;
        return FeatureFlag::isEnabled($flagKey, $default);
    }

    /**
     * Return the list of `contents.content_type` values corresponding to currently enabled public sections.
     */
    public static function getEnabledContentTypes(): array {
        $map = [
            'enable_prompts'    => 'prompt',
            'enable_articles'   => 'article',
            'enable_ai_tools'   => 'ai_tool',
            'enable_gpts'       => 'gpt_listing',
            'enable_challenges' => 'campaign',
            'enable_jobs'       => 'job',
        ];
        $enabled = [];
        foreach ($map as $flagKey => $contentType) {
            if (self::isSectionEnabled($flagKey)) {
                $enabled[] = $contentType;
            }
        }
        return $enabled;
    }

    /**
     * Determine whether a navigation URL points to an enabled public section.
     */
    public static function isUrlEnabled(string $url): bool {
        $path = parse_url($url, PHP_URL_PATH) ?? '/';
        $path = '/' . trim($path, '/');
        if ($path === '//') $path = '/';
        $section = self::matchSectionForPath($path);
        if (!$section) {
            return true;
        }
        return self::isSectionEnabled($section['flag_key']);
    }

    /**
     * Map an incoming request path to its public section definition, or null if exempt.
     */
    public static function matchSectionForPath(string $path): ?array {
        $normalized = '/' . trim($path, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }

        // Always-exempt system, auth, admin, API, legal, feed, and workspace paths
        $exemptPrefixes = [
            '/admin',
            '/auth',
            '/login',
            '/logout',
            '/forgot-password',
            '/reset-password',
            '/verify-email',
            '/two-factor',
            '/onboarding',
            '/account',
            '/user/change-password',
            '/user/sessions',
            '/api/',
            '/install',
            '/assets/',
            '/public/',
            '/storage/',
            '/newsletter/',
            '/mail/',
            '/ad/',
            '/go/',
            '/feed',
            '/sitemap',
            '/bookmark',
            '/bookmarks',
            '/saved',
            '/history',
            '/inbox',
            '/notifications',
            '/author/dashboard',
            '/author/editor',
            '/author/save',
            '/author/analytics',
            '/author/profile/update',
            '/author/tip-wallets',
            '/author/payout',
            '/author/collaborations',
            '/author/monetization',
            '/author/content',
            '/author/feedback',
            '/author/inbox',
        ];

        $exemptExact = [
            '/favicon.ico',
            '/robots.txt',
            '/manifest.json',
            '/sw.js',
            '/legal',
            '/privacy',
            '/terms',
            '/cookies',
            '/community-guidelines',
            '/copyright',
            '/accessibility',
            '/acceptable-use',
            '/security',
            '/disclosure',
            '/status',
            '/qa-testing',
            '/go',
        ];

        if (in_array($normalized, $exemptExact, true)) {
            return null;
        }
        foreach ($exemptPrefixes as $prefix) {
            if ($normalized === rtrim($prefix, '/') || str_starts_with($normalized, $prefix)) {
                return null;
            }
        }

        $sections = self::getPublicSections();

        if ($normalized === '/') {
            return $sections['enable_home'];
        }
        if ($normalized === '/prompts' || str_starts_with($normalized, '/prompts/')) {
            return $sections['enable_prompts'];
        }
        if ($normalized === '/blog' || str_starts_with($normalized, '/blog/')
            || $normalized === '/articles' || str_starts_with($normalized, '/articles/')
            || str_starts_with($normalized, '/article/')
            || str_starts_with($normalized, '/tag/')) {
            return $sections['enable_articles'];
        }
        if ($normalized === '/tools' || str_starts_with($normalized, '/tools/')) {
            return $sections['enable_ai_tools'];
        }
        if ($normalized === '/gpts' || str_starts_with($normalized, '/gpts/')) {
            return $sections['enable_gpts'];
        }
        if ($normalized === '/campaigns' || str_starts_with($normalized, '/campaigns/')) {
            return $sections['enable_challenges'];
        }
        if ($normalized === '/jobs' || str_starts_with($normalized, '/jobs/')) {
            return $sections['enable_jobs'];
        }
        if ($normalized === '/categories' || str_starts_with($normalized, '/category/')
            || $normalized === '/topics' || str_starts_with($normalized, '/topic/')) {
            return $sections['enable_categories'];
        }
        if ($normalized === '/search' || str_starts_with($normalized, '/search/')) {
            return $sections['enable_search'];
        }
        if ($normalized === '/apply-author'
            || $normalized === '/author'
            || str_starts_with($normalized, '/author/')
            || str_starts_with($normalized, '/profile/')
            || str_starts_with($normalized, '/user/')
            || str_starts_with($normalized, '/u/')) {
            return $sections['enable_authors_public'];
        }
        if ($normalized === '/sponsor' || str_starts_with($normalized, '/sponsor/')
            || $normalized === '/advertise' || str_starts_with($normalized, '/advertise/')) {
            return $sections['enable_sponsor'];
        }
        if ($normalized === '/help' || str_starts_with($normalized, '/help/')
            || $normalized === '/support' || str_starts_with($normalized, '/support/')
            || $normalized === '/contact'
            || $normalized === '/about'
            || $normalized === '/editorial'
            || $normalized === '/write/guidelines') {
            return $sections['enable_support_help'];
        }

        return null;
    }

    /**
     * Enforce public section availability. Renders the dual-theme Coming Soon screen
     * with a "Go to Prompts" button whenever a public section is disabled.
     */
    public static function enforce(Request $request): void {
        try {
            $path = $request->getPath();
            $section = self::matchSectionForPath($path);
            if (!$section) {
                return;
            }

            $isAdmin = Auth::isAdmin();
            $isEnabled = self::isSectionEnabled($section['flag_key']);

            // Allow admins to preview the real live page without enabling it publicly
            if (!$isEnabled && $isAdmin && $request->query('admin_preview') === '1') {
                return;
            }

            // Allow admins to preview the Coming Soon screen even on enabled sections
            $forcePreview = $isAdmin && $request->query('preview_coming_soon') === '1';

            if ($isEnabled && !$forcePreview) {
                return;
            }

            // While Home Hub (`enable_home`) is disabled, route `/` directly to AI Image Prompts
            // until `enable_home` itself is explicitly enabled (unless admin requests coming soon preview).
            if ($section['flag_key'] === 'enable_home' && !$isEnabled && !$forcePreview && self::isSectionEnabled('enable_prompts')) {
                Response::redirect(url('/prompts/images'));
            }

            // Load custom Coming Soon messaging from site_settings
            $csSettings = [];
            try {
                $rows = Database::query("SELECT key_name, key_value FROM site_settings WHERE key_name IN ('coming_soon_headline', 'coming_soon_message', 'coming_soon_eta')");
                foreach ($rows as $r) {
                    $csSettings[$r['key_name']] = $r['key_value'];
                }
            } catch (\Throwable $e) {}

            // Load live prompt counts for interactive stats on Coming Soon page
            $textPromptCount = 0;
            $imagePromptCount = 0;
            try {
                $counts = Database::fetch("
                    SELECT
                        SUM(CASE WHEN p.prompt_type = 'image' THEN 1 ELSE 0 END) AS img_cnt,
                        SUM(CASE WHEN p.prompt_type IS NULL OR p.prompt_type != 'image' THEN 1 ELSE 0 END) AS txt_cnt
                    FROM contents c
                    LEFT JOIN prompts p ON p.content_id = c.id
                    WHERE c.content_type = 'prompt' AND c.status = 'published'
                ");
                $textPromptCount = (int)($counts['txt_cnt'] ?? 0);
                $imagePromptCount = (int)($counts['img_cnt'] ?? 0);
            } catch (\Throwable $e) {}

            // Build section roadmap status list
            $allSections = self::getPublicSections();
            $sectionStatuses = [];
            foreach ($allSections as $key => $meta) {
                $sectionStatuses[$key] = array_merge($meta, [
                    'is_enabled' => self::isSectionEnabled($key)
                ]);
            }

            http_response_code(200);
            header('X-Robots-Tag: noindex, follow');

            Response::view('errors/coming_soon', [
                'title' => $section['title'] . ' — Coming Soon | TechScout',
                'section' => $section,
                'allSections' => $sectionStatuses,
                'customHeadline' => $csSettings['coming_soon_headline'] ?? 'This Section Is Launching Soon',
                'customMessage' => $csSettings['coming_soon_message'] ?? 'We are putting the finishing touches on this section to deliver an extraordinary experience. Meanwhile, explore our live AI Prompt Library featuring curated Text Prompts and Visual Image Prompts!',
                'customEta' => $csSettings['coming_soon_eta'] ?? 'Rolling Out Soon',
                'textPromptCount' => $textPromptCount,
                'imagePromptCount' => $imagePromptCount,
                'isAdmin' => $isAdmin,
                'requestedPath' => $path,
            ]);
            exit;
        } catch (\Throwable $e) {
            if (class_exists(ErrorLogger::class)) {
                ErrorLogger::log('SECTION_GATE_ERROR', $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString());
            }
        }
    }
}
