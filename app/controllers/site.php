<?php
declare(strict_types=1);

function site_home(): void
{
    $siteName = (string) setting('site_name');
    render('site/home', [
        'isHome'       => true,
        'meta'         => page_meta(['schema' => [
            '@context' => 'https://schema.org',
            '@graph'   => [
                [
                    '@type' => 'Organization',
                    '@id'   => absolute_url('/') . '#organization',
                    'name'  => $siteName,
                    'url'   => absolute_url('/'),
                    'logo'  => absolute_url((string) setting('site_mark')),
                    // Ties the name people search for to the apps and profiles that are ours.
                    'alternateName' => ['thebrix', 'thebrix.io', 'BRIX Apps'],
                    'description'   => 'BRIX builds Shopify apps that help stores sell more, including BRIX Convert, BRIX Try On and BRIX Connect.',
                    'sameAs'        => [
                        'https://apps.shopify.com/thebrix-io',
                        'https://apps.shopify.com/brix-tryon',
                        'https://apps.shopify.com/push-nova',
                        'https://www.linkedin.com/company/brix-convert/',
                        'https://x.com/app_thebrix',
                        'https://www.instagram.com/thebrix.io/',
                    ],
                ],
                [
                    '@type'     => 'WebSite',
                    '@id'       => absolute_url('/') . '#website',
                    'name'      => $siteName,
                    'alternateName' => ['thebrix', 'thebrix.io'],
                    'url'       => absolute_url('/'),
                    'publisher' => ['@id' => absolute_url('/') . '#organization'],
                ],
            ],
        ]]),
        'products'     => active_products(),
        'apps'         => setting_on('home_apps_enabled') ? home_apps() : [],
        'heroTags'     => hero_suggestions('hero'),
        'chatTags'     => hero_suggestions('chat'),
        'caseStudies'  => setting_on('home_results_enabled') ? featured_case_studies(6) : [],
        'testimonials' => setting_on('home_testimonials_enabled') ? active_rows('testimonials') : [],
        'plans'        => setting_on('home_pricing_enabled') ? active_rows('pricing_plans') : [],
        'faqs'         => setting_on('home_faq_enabled') ? active_rows('faqs') : [],
        'posts'        => setting_on('home_blog_enabled') ? find_posts(['limit' => 3])['items'] : [],
    ]);
}

function site_page(string $path): void
{
    $slug = trim($path, '/');
    $page = find_page($slug);
    // Signed-in admins can preview drafts.
    if (!$page && current_admin()) {
        $page = db_one('SELECT * FROM pages WHERE slug = ?', [$slug]);
    }
    if (!$page) {
        redirect_moved($path);
        abort(404);
    }

    render('site/page', [
        'page' => $page,
        'meta' => page_meta([
            'title'       => $page['meta_title'] ?: $page['title'],
            'description' => $page['meta_description'] ?: str_limit(plain_text($page['content']), 160),
            'image'       => $page['og_image'] ?: null,
            'noindex'     => (bool) $page['noindex'] || $page['status'] !== 'published',
            'schema'      => $slug !== 'about' ? null : [
                '@context' => 'https://schema.org',
                '@type'    => 'AboutPage',
                '@id'      => absolute_url('/about') . '#webpage',
                'url'      => absolute_url('/about'),
                'name'     => $page['title'],
                'about'    => ['@id' => absolute_url('/') . '#organization'],
            ],
        ]),
    ]);
}

function site_privacy_policy(): void
{
    render('site/privacy-policy', [
        'meta' => page_meta([
            'title'       => 'Privacy Policy',
            'description' => 'How BRIX collects, uses, shares and protects personal information on our website, in our Partner Program and in our Shopify apps.',
        ]),
    ]);
}

function site_terms(): void
{
    render('site/terms-and-conditions', [
        'meta' => page_meta([
            'title'       => 'Terms and Conditions',
            'description' => 'The terms for using the BRIX website, BRIX AI, the BRIX Partner Program and our Shopify apps Brix Convert, Brix Try On and Brix Connect.',
        ]),
    ]);
}

function site_blog(): void
{
    blog_listing([], ['heading' => 'The BRIX blog', 'intro' => 'Practical guides and real case studies on growing a Shopify store.']);
}

function site_blog_category(string $slug): void
{
    $category = db_one('SELECT * FROM categories WHERE slug = ?', [$slug]) ?? abort(404);
    blog_listing(['category_id' => $category['id']], [
        'heading'  => $category['name'],
        'intro'    => $category['description'] ?: 'Articles filed under ' . $category['name'] . '.',
        'category' => $category,
    ]);
}

function site_blog_tag(string $slug): void
{
    $tag = db_one('SELECT * FROM tags WHERE slug = ?', [$slug]) ?? abort(404);
    blog_listing(['tag_id' => $tag['id']], ['heading' => '#' . $tag['name'], 'intro' => 'Articles tagged ' . $tag['name'] . '.', 'tag' => $tag]);
}

function blog_listing(array $filter, array $context): void
{
    $search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
    if ($search !== '') {
        $filter['search'] = $search;
    }
    $perPage = 9;
    $total = find_posts($filter + ['limit' => 1])['total'];
    $pager = paginate($total, $perPage, max(1, (int) ($_GET['page'] ?? 1)));
    $posts = find_posts($filter + ['limit' => $perPage, 'offset' => $pager['offset']])['items'];

    render('site/blog', $context + [
        'posts'      => $posts,
        'pager'      => $pager,
        'search'     => $search,
        'categories' => blog_categories(),
        'meta'       => page_meta([
            'title'       => $context['heading'] . ($pager['page'] > 1 ? ' (page ' . $pager['page'] . ')' : ''),
            'description' => $context['intro'],
            'noindex'     => $search !== '' || isset($context['tag']),
        ]),
    ]);
}

function site_post(string $slug): void
{
    $post = find_post($slug);
    if (!$post && current_admin()) {
        $post = db_one('SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM posts p LEFT JOIN categories c ON c.id = p.category_id WHERE p.slug = ?', [$slug]);
    }
    if (!$post) {
        redirect_moved('blog/' . $slug);
        abort(404);
    }
    // One address per post: /blog/name/ moves to /blog/name.
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $path = (string) parse_url($uri, PHP_URL_PATH);
    if (str_ends_with($path, '/')) {
        $query = (string) parse_url($uri, PHP_URL_QUERY);
        redirect('/blog/' . $post['slug'] . ($query !== '' ? '?' . $query : ''), 301);
    }
    if ($post['status'] === 'published') {
        db_exec('UPDATE posts SET views = views + 1 WHERE id = ?', [$post['id']]);
    }

    $image = $post['og_image'] ?: $post['featured_image'];
    // A byline that is just the brand name is the organisation, not a person.
    $author = trim((string) $post['author_name']);
    $isBrand = $author === '' || in_array(mb_strtolower($author), ['brix', 'brix team', mb_strtolower((string) setting('site_name'))], true);
    $faq = article_faq((string) $post['content']);
    $crumbs = [['name' => 'Home', 'url' => '/'], ['name' => 'Blog', 'url' => '/blog']];
    if ($post['category_name']) {
        $crumbs[] = ['name' => $post['category_name'], 'url' => '/blog/category/' . $post['category_slug']];
    }
    $crumbs[] = ['name' => $post['title'], 'url' => '/blog/' . $post['slug']];
    $items = [];
    foreach ($crumbs as $i => $crumb) {
        $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $crumb['name'], 'item' => absolute_url($crumb['url'])];
    }
    render('site/post', [
        'post'    => $post,
        'tags'    => post_tags((int) $post['id']),
        'related' => related_posts($post, 3),
        'meta'    => page_meta([
            'title'       => $post['meta_title'] ?: $post['title'],
            'description' => $post['meta_description'] ?: ($post['excerpt'] ?: str_limit(plain_text($post['content']), 160)),
            'image'       => $image ?: null,
            'canonical'   => $post['canonical_url'] ?: null,
            'noindex'     => (bool) $post['noindex'] || $post['status'] !== 'published',
            'type'        => 'article',
            'schema'      => ['@context' => 'https://schema.org', '@graph' => array_values(array_filter([[
                '@type'         => 'BlogPosting',
                'headline'      => $post['title'],
                'description'   => $post['excerpt'],
                'datePublished' => date('c', strtotime((string) $post['published_at'])),
                'dateModified'  => date('c', strtotime((string) ($post['updated_at'] ?: $post['published_at']))),
                'author'        => ['@type' => $isBrand ? 'Organization' : 'Person', 'name' => $author !== '' ? $author : setting('site_name')],
                'publisher'     => [
                    '@type' => 'Organization',
                    'name'  => setting('site_name'),
                    'logo'  => ['@type' => 'ImageObject', 'url' => absolute_url((string) setting('site_mark'))],
                ],
                'image'         => absolute_url($image ?: (string) setting('og_image')),
                'mainEntityOfPage' => absolute_url('/blog/' . $post['slug']),
            ], ['@type' => 'BreadcrumbList', 'itemListElement' => $items],
                $faq ? ['@type' => 'FAQPage', 'mainEntity' => $faq] : null,
            ]))],
        ]),
    ]);
}

function site_sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $urls = [['loc' => absolute_url('/'), 'lastmod' => null], ['loc' => absolute_url('/blog'), 'lastmod' => null], ['loc' => absolute_url('/privacy-policy'), 'lastmod' => '2026-11-21'], ['loc' => absolute_url('/terms-and-conditions'), 'lastmod' => '2026-12-03'],['loc' => absolute_url('/brix-scale/'), 'lastmod' => null]];
    foreach (db_all("SELECT slug, updated_at, published_at FROM pages WHERE status = 'published' AND noindex = 0") as $p) {
        $urls[] = ['loc' => absolute_url('/' . $p['slug']), 'lastmod' => $p['updated_at'] ?: $p['published_at']];
    }
    foreach (db_all("SELECT slug, updated_at, published_at FROM posts WHERE status = 'published' AND published_at <= ? AND noindex = 0", [now()]) as $p) {
        $urls[] = ['loc' => absolute_url('/blog/' . $p['slug']), 'lastmod' => $p['updated_at'] ?: $p['published_at']];
    }
    foreach (blog_categories() as $c) {
        $urls[] = ['loc' => absolute_url('/blog/category/' . $c['slug']), 'lastmod' => null];
    }

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) {
        echo '  <url><loc>' . e($u['loc']) . '</loc>' . ($u['lastmod'] ? '<lastmod>' . date('Y-m-d', strtotime($u['lastmod'])) . '</lastmod>' : '') . "</url>\n";
    }
    echo '</urlset>';
}

function site_robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /admin\nDisallow: /api/\n\nSitemap: " . absolute_url('/sitemap.xml') . "\n";
}
