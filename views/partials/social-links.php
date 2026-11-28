<?php
/**
 * Renders store social media links from admin site settings.
 *
 * Optional vars:
 *   $socialWrapperClass (string) — wrapper div class, default footer-social
 *   $socialUsePlatformClasses (bool) — add social-{platform} classes for footer styling
 */
if (!function_exists('store_social_links')) {
    require_once __DIR__ . '/../../helpers/store.php';
}

$links = store_social_links();
if ($links === []) {
    return;
}

$wrapperClass = $socialWrapperClass ?? 'footer-social';
$usePlatformClasses = $socialUsePlatformClasses ?? true;
?>
<div class="<?php echo htmlspecialchars($wrapperClass); ?>">
<?php foreach ($links as $link): ?>
    <a href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo htmlspecialchars($link['label']); ?>"<?php if ($usePlatformClasses): ?> class="social-<?php echo htmlspecialchars($link['key']); ?>"<?php endif; ?>><i class="<?php echo htmlspecialchars($link['icon']); ?>" aria-hidden="true"></i></a>
<?php endforeach; ?>
</div>
