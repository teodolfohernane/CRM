<?php
 require_once __DIR__ . '/../../../config/db_connect.php';
$latest_quote = [
    'quote' => 'Success is not the key to happiness. Happiness is the key to success.',
    'author' => 'Albert Schweitzer',
    'image' => ''
];
$stmt = $conn->query("SELECT quote, author, image FROM tblquote ORDER BY id DESC LIMIT 1");
if ($row = $stmt->fetch()) {
    $latest_quote = $row;
}
// Determine if the image exists (absolute or relative)
$image_exists = false;
if (!empty($latest_quote['image'])) {
    $image_path = $latest_quote['image'];
    if (!preg_match('/^https?:\\/\\//', $image_path)) {
        $image_path_full = __DIR__ . '/../../../' . ltrim($image_path, '/');
        $image_exists = file_exists($image_path_full);
    } else {
        $image_exists = true; // Assume remote images exist
    }
}
?>
<div class="container-fluid" style="margin-top: 1rem; margin-bottom: 1.5rem;">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
            <div class="quote-preview" style="position:relative;width:100%;min-height:120px;background:#222;color:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);display:flex;align-items:center;justify-content:center;">
                <?php if (!empty($latest_quote['image']) && $image_exists): ?>
                    <div class="quote-preview-bg" style="position:absolute;inset:0;background-size:contain;background-repeat:no-repeat;background-position:center;width:100%;height:100%;opacity:0.5;z-index:1;background-image:url('<?php echo htmlspecialchars($latest_quote['image']); ?>');"></div>
                <?php else: ?>
                    <div class="quote-preview-bg" style="position:absolute;inset:0;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);width:100%;height:100%;opacity:0.5;z-index:1;"></div>
                <?php endif; ?>
                <div class="quote-preview-content" style="position:relative;z-index:2;padding:1rem;width:100%;text-align:center;">
                    <div class="quote-text" style="font-size:1.1rem;font-style:italic;">"<?php echo htmlspecialchars($latest_quote['quote']); ?>"</div>
                    <div class="quote-author" style="font-size:1rem;margin-top:0.5rem;font-weight:500;">- <?php echo htmlspecialchars($latest_quote['author']); ?></div>
                </div>
            </div>
        </div>
    </div>
</div> 