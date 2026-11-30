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
    'terms' => 'https://convert.thebrix.io/terms',
    'author/irshaad' => 'https://convert.thebrix.io/author/irshaad',
    'blog/what-is-cart-upsell-and-how-does-it-work-on-shopify' => 'https://convert.thebrix.io/blog/what-is-cart-upsell-and-how-does-it-work-on-shopify',
    'blog/frequently-bought-together-shopify' => 'https://convert.thebrix.io/blog/frequently-bought-together-shopify',
    'blog/free-shipping-bar-threshold-shopify' => 'https://convert.thebrix.io/blog/free-shipping-bar-threshold-shopify',
    'blog/how-to-calculate-average-order-value-shopify' => 'https://convert.thebrix.io/blog/how-to-calculate-average-order-value-shopify',
    'blog/how-to-increase-average-order-value-in-shopify' => 'https://convert.thebrix.io/blog/how-to-increase-average-order-value-in-shopify',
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
    'case-study-aov-without-ad-spend.html' => '/blog/case-study-aov-without-ad-spend',
    'blog/blog-reasons-shopify-brands-struggle-aov' => '/blog/reasons-shopify-brands-struggle-aov',
];

/** Sends a 301 if the path has moved; otherwise returns. */
function redirect_moved(string $path): void
{
    $target = MOVED_URLS[trim($path, '/')] ?? null;
    if ($target === null) {
        return;
    }
    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
    redirect($target . ($query !== '' ? '?' . $query : ''), 301);
}
