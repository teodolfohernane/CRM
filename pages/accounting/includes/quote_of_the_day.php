<?php
// Fetch latest quote of the day
$latest_quote = [
    'quote' => 'Success is not the key to happiness. Happiness is the key to success.',
    'author' => 'Albert Schweitzer',
    'image' => ''
];
if (!isset($conn)) {
    require_once __DIR__ . '/../../../config/db_connect.php';
}
if (isset($conn)) {
    $stmt = $conn->query("SELECT quote, author, image FROM tblquote ORDER BY id DESC LIMIT 1");
    if ($row = $stmt->fetch()) {
        $latest_quote = $row;
    }
}
?>
<div class="mb-6">
    <div class="max-w-4xl mx-auto">
        <div class="relative w-full min-h-32 bg-gradient-to-r from-blue-600 to-purple-600 text-white rounded-xl overflow-hidden shadow-lg">
            <?php if (!empty($latest_quote['image']) && file_exists($latest_quote['image'])): ?>
                <div class="absolute inset-0 bg-cover bg-center bg-no-repeat opacity-30" style="background-image: url('<?php echo htmlspecialchars($latest_quote['image']); ?>');"></div>
            <?php else: ?>
                <div class="absolute inset-0 bg-gradient-to-r from-blue-600 to-purple-600 opacity-80"></div>
            <?php endif; ?>
            <div class="relative z-10 p-6 flex items-center justify-center text-center">
                <div class="max-w-3xl w-full text-center">
                    <div class="text-lg md:text-xl font-medium italic mb-3">"<?php echo htmlspecialchars($latest_quote['quote']); ?>"</div>
                    <div class="text-base font-semibold">- <?php echo htmlspecialchars($latest_quote['author']); ?></div>
                </div>
            </div>
        </div>
    </div>
</div> 