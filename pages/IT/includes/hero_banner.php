<?php
// Reusable green hero/banner for IT pages
// Usage:
//   $hero_title = 'Title';
//   $hero_subtitle = 'Subtitle';
//   $hero_actions_html = '<a>...</a>'; // optional HTML for actions
//   $hero_right_image_src = '../../assets/img/illustrations/rocket-white.png'; // optional image
//   include __DIR__ . '/hero_banner.php';

$__hero_title = isset($hero_title) ? (string)$hero_title : 'Title';
$__hero_subtitle = isset($hero_subtitle) ? (string)$hero_subtitle : '';
$__hero_actions_html = isset($hero_actions_html) ? (string)$hero_actions_html : '';
$__hero_right_image_src = isset($hero_right_image_src) ? (string)$hero_right_image_src : '';
$__hero_right_image_class = isset($hero_right_image_class) && is_string($hero_right_image_class)
    ? $hero_right_image_class
    : 'hidden sm:block absolute right-8 top-1/2 -translate-y-1/2 transform rotate-[28deg] origin-center w-36 h-36 md:w-44 md:h-44 object-contain drop-shadow-lg pointer-events-none select-none';
?>
<section class="relative overflow-hidden rounded-2xl p-6 mb-6 shadow-sm border border-slate-200/60 hero-banner" style="color: white;">
    <div class="pointer-events-none absolute inset-0">
        <svg width="100%" height="100%" viewBox="0 0 1200 300" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <g fill="none" stroke="rgba(255,255,255,0.18)" stroke-width="110">
                <path d="M-200 300 A800 420 0 0 1 1400 300"/>
                <path d="M-300 300 A900 520 0 0 1 1500 300"/>
                <path d="M-400 300 A1000 620 0 0 1 1600 300"/>
            </g>
        </svg>
    </div>
    <div class="relative flex items-center">
        <div class="flex-1">
            <h2 class="text-xl sm:text-2xl font-semibold"><?php echo htmlspecialchars($__hero_title); ?></h2>
            <?php if ($__hero_subtitle !== ''): ?>
            <p class="mt-1 text-white/90"><?php echo htmlspecialchars($__hero_subtitle); ?></p>
            <?php endif; ?>
            <?php if ($__hero_actions_html !== ''): ?>
            <div class="mt-4">
                <?php echo $__hero_actions_html; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php if ($__hero_right_image_src !== ''): ?>
        <img src="<?php echo htmlspecialchars($__hero_right_image_src); ?>" alt="Banner Art" class="<?php echo htmlspecialchars($__hero_right_image_class); ?>" />
        <?php endif; ?>
    </div>
</section>


