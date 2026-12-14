<?php
declare(strict_types=1);

/*
 * Old thebrix.io addresses whose pages now live elsewhere (mostly convert.thebrix.io).
 * Checked only when no page or post exists here, so admin content always wins.
 */
const MOVED_URLS = [
    'features' => 'https://convert.thebrix.io/features',
    'pricing' => 'https://convert.thebrix.io/pricing',
    'case-studies' => 'https://convert.thebrix.io/case-studies',
    'tutorials' => 'https://convert.thebrix.io/tutorials',
    'contact' => 'https://convert.thebrix.io/contact',
    'how-to' => 'https://convert.thebrix.io/how-to',
    'privacy' => 'https://convert.thebrix.io/privacy',
    'cod-data-policy' => 'https://convert.thebrix.io/cod-data-policy',
    'terms' => '/terms-and-conditions',
    'author/irshaad' => 'https://convert.thebrix.io/author/irshaad',
    'blog/what-is-cart-upsell-and-how-does-it-work-on-shopify' => 'https://convert.thebrix.io/blog/what-is-cart-upsell-and-how-does-it-work-on-shopify',
    'blog/frequently-bought-together-shopify' => 'https://convert.thebrix.io/blog/frequently-bought-together-shopify',
    'blog/free-shipping-bar-threshold-shopify' => 'https://convert.thebrix.io/blog/free-shipping-bar-threshold-shopify',
    'blog/how-to-calculate-average-order-value-shopify' => 'https://convert.thebrix.io/blog/how-to-calculate-average-order-value-shopify',
    'blog/how-to-increase-average-order-value-in-shopify' => '/blog/increase-average-order-value-shopify',
    'blog/shopify-product-bundles-that-convert' => 'https://convert.thebrix.io/blog/shopify-product-bundles-that-convert',
    'blog/coupon-slider-shopify-aov' => 'https://convert.thebrix.io/blog/coupon-slider-shopify-aov',
    'blog/coupon-slider-fmcg-aov' => 'https://convert.thebrix.io/blog/coupon-slider-fmcg-aov',
    'blog/aov-strategies-for-fashion-apparel-shopify' => 'https://convert.thebrix.io/blog/aov-strategies-for-fashion-apparel-shopify',
    'blog/ai-cart-recommendations-shopify' => 'https://convert.thebrix.io/blog/ai-cart-recommendations-shopify',
    'blog/bfcm-aov-playbook-shopify' => 'https://convert.thebrix.io/blog/bfcm-aov-playbook-shopify',
    'blog/mobile-cart-optimization-shopify' => 'https://convert.thebrix.io/blog/mobile-cart-optimization-shopify',
    'blog/is-a-cart-upsell-app-worth-it' => 'https://convert.thebrix.io/blog/is-a-cart-upsell-app-worth-it',
    'blog/product-bundles-vs-cart-upsells' => 'https://convert.thebrix.io/blog/product-bundles-vs-cart-upsells',
    'case-study/rewards-progress-bar' => 'https://convert.thebrix.io/case-study/rewards-progress-bar',
    'case-study/complete-look-recommendations' => 'https://convert.thebrix.io/case-study/complete-look-recommendations',
    'features.html' => 'https://convert.thebrix.io/features',
    'pricing.html' => 'https://convert.thebrix.io/pricing',
    'privacy.html' => 'https://convert.thebrix.io/privacy',
    'how-to.html' => 'https://convert.thebrix.io/how-to',
    'blog-cart-upsell-examples.html' => 'https://convert.thebrix.io/blog/cart-upsell-examples',
    'blog-shopify-apps-increase-aov.html' => 'https://convert.thebrix.io/blog/shopify-apps-increase-aov',
    'case-study-complete-look-recommendations.html' => 'https://convert.thebrix.io/case-study/complete-look-recommendations',
    'case-study-rewards-progress-bar.html' => 'https://convert.thebrix.io/case-study/rewards-progress-bar',
    'case-study-aov-without-ad-spend.html' => 'https://convert.thebrix.io/case-study/aov-without-ad-spend',
    'blog/blog-reasons-shopify-brands-struggle-aov' => 'https://convert.thebrix.io/blog/reasons-shopify-brands-struggle-aov',
    'blog/why-won-t-more-traffic-fix-a-low-aov-shopify-store' => 'https://convert.thebrix.io/blog/why-won-t-more-traffic-fix-a-low-aov-shopify-store',
    'case-study/fmcg-aov-without-ad-spend' => 'https://convert.thebrix.io/case-study/fmcg-aov-without-ad-spend',
    'aov-calculator' => 'https://convert.thebrix.io/aov-calculator',
    'digital' => 'https://convert.thebrix.io/digital/',
    'author/about' => '/about',
    'blog.html' => '/blog',
    'terms.html' => '/terms-and-conditions',
    'case-studies.html' => 'https://convert.thebrix.io/case-studies',
    'blog-increase-average-order-value-shopify.html' => '/blog/increase-average-order-value-shopify',
];

/*
 * Blog posts merged into their convert.thebrix.io copies (merge map M2 to M8, December 2026).
 * Content revision 3 unpublishes them here, so these redirects then apply.
 */
const MERGED_POSTS = [
    'blog/cart-upsell-examples' => 'https://convert.thebrix.io/blog/cart-upsell-examples',
    'blog/shopify-apps-increase-aov' => 'https://convert.thebrix.io/blog/shopify-apps-increase-aov',
    'blog/reasons-shopify-brands-struggle-aov' => 'https://convert.thebrix.io/blog/reasons-shopify-brands-struggle-aov',
    'blog/case-study-fmcg-aov-without-ad-spend' => 'https://convert.thebrix.io/case-study/fmcg-aov-without-ad-spend',
    'blog/case-study-rewards-progress-bar' => 'https://convert.thebrix.io/case-study/rewards-progress-bar',
    'blog/case-study-complete-look-recommendations' => 'https://convert.thebrix.io/case-study/complete-look-recommendations',
    'blog/case-study-aov-without-ad-spend' => 'https://convert.thebrix.io/case-study/aov-without-ad-spend',
];

/** Sends a 301 if the path has moved; otherwise returns. */
function redirect_moved(string $path): void
{
    $path = trim($path, '/');
    // A link once written as "thebrix.io/..." (without https://) was read as a relative
    // address, e.g. blog/thebrix.io/blog/x. Keep only what follows the domain.
    $clean = preg_replace('#^(?:.*/)?thebrix\.io(?:/|$)#', '', $path);
    $target = MOVED_URLS[$clean] ?? MERGED_POSTS[$clean]
        // ltrim stops "//other.site" becoming an off-site redirect.
        ?? ($clean !== $path ? '/' . ltrim($clean, '/\\') : null);
    if ($target === null) {
        return;
    }
    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
    redirect($target . ($query !== '' ? '?' . $query : ''), 301);
}
