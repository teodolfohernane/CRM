<?php
// IT Quote of the Day (Tailwind styled)
if (!isset($conn)) {
	require_once __DIR__ . '/../../../config/db_connect.php';
}

$latest_quote = [
	'quote' => 'Success is not the key to happiness. Happiness is the key to success.',
	'author' => 'Albert Schweitzer',
	'image' => ''
];

try {
	$stmt = $conn->query("SELECT quote, author, image FROM tblquote ORDER BY id DESC LIMIT 1");
	if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
		$latest_quote = $row;
	}
} catch (Throwable $e) { /* ignore and use defaults */ }

$bgImage = trim((string)($latest_quote['image'] ?? ''));
?>

<div class="max-w-2xl mx-auto">
<section class="relative overflow-hidden rounded-lg p-3 mb-4 shadow-sm border border-slate-200/60 bg-slate-900 text-white min-h-[80px]">
	<?php if ($bgImage !== '' && file_exists($bgImage)): ?>
		<div class="absolute inset-0 opacity-50 bg-cover bg-center" style="background-image:url('<?= htmlspecialchars($bgImage) ?>');"></div>
	<?php else: ?>
		<div class="absolute inset-0 opacity-50" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);"></div>
	<?php endif; ?>
	<div class="relative flex items-center">
		<div class="flex-1 text-center">
			<div class="text-sm italic leading-relaxed">"<?= htmlspecialchars($latest_quote['quote']) ?>"</div>
			<div class="mt-1 text-xs font-medium">- <?= htmlspecialchars($latest_quote['author']) ?></div>
		</div>
	</div>
</section>
</div>

