<?php
session_start();
require_once '../../../config/db_connect.php';
if (!isset($_SESSION['driver_id'])) {
    header('Location: ../../sign-in.php');
    exit();
}
$driver_id = $_SESSION['driver_id'];
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: loan_request.php');
    exit();
}
$id = intval($_GET['id']);
$stmt = $conn->prepare('SELECT * FROM tblloan_requests WHERE id = ? AND driver_id = ?');
$stmt->execute([$id, $driver_id]);
$req = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$req) {
    header('Location: loan_request.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Loan Request Details</title>
    <link rel="stylesheet" href="../assets/css/soft-ui-dashboard.css">
</head>
<body>
<div class="page-container">
    <h1 class="text-2xl font-bold theme-text mb-4">Loan Request Details</h1>
    <div class="theme-card rounded-xl shadow-lg p-6 max-w-xl mx-auto">
        <dl>
            <dt>Date/Time</dt><dd><?= htmlspecialchars($req['created_at']) ?></dd>
            <dt>Name</dt><dd><?= htmlspecialchars($req['full_name']) ?></dd>
            <dt>Email</dt><dd><?= htmlspecialchars($req['email']) ?></dd>
            <dt>Mobile</dt><dd><?= htmlspecialchars($req['mobile']) ?></dd>
            <dt>Address</dt><dd><?= htmlspecialchars($req['address']) ?></dd>
            <dt>Company</dt><dd><?= htmlspecialchars($req['company']) ?></dd>
            <dt>Truck ID / VIN</dt><dd><?= htmlspecialchars($req['truck_id']) ?></dd>
            <dt>Loan Amount</dt><dd>$<?= number_format($req['loan_amount'], 2) ?></dd>
            <dt>Repayment Amount</dt><dd>$<?= number_format($req['repayment_amount'], 2) ?></dd>
            <dt>Repayment Date</dt><dd><?= htmlspecialchars($req['repayment_date']) ?></dd>
            <dt>Loan Purpose</dt><dd><?= htmlspecialchars($req['loan_purpose']) ?></dd>
            <dt>Status</dt><dd><?= htmlspecialchars($req['status']) ?></dd>
            <dt>Borrower Signature</dt><dd>
                <?php if (preg_match('/^(uploads\/signatures\/loan\/|data:image)/', $req['borrower_signature'])): ?>
                    <img src="<?= (strpos($req['borrower_signature'], 'uploads/') === 0) ? '../../../' . $req['borrower_signature'] : $req['borrower_signature'] ?>" alt="Borrower Signature" style="max-width:260px;max-height:110px;border-bottom:1px solid #ccc;">
                <?php else: ?>
                    <?= htmlspecialchars($req['borrower_signature']) ?>
                <?php endif; ?>
            </dd>
            <dt>Borrower Date</dt><dd><?= htmlspecialchars($req['borrower_date']) ?></dd>
            <dt>Guarantor Signature</dt><dd>
                <?php if (!empty($req['guarantor_signature']) && preg_match('/^(uploads\/signatures\/loan\/|data:image)/', $req['guarantor_signature'])): ?>
                    <img src="<?= (strpos($req['guarantor_signature'], 'uploads/') === 0) ? '../../../' . $req['guarantor_signature'] : $req['guarantor_signature'] ?>" alt="Guarantor Signature" style="max-width:260px;max-height:110px;border-bottom:1px solid #ccc;">
                <?php else: ?>
                    <?= htmlspecialchars($req['guarantor_signature']) ?>
                <?php endif; ?>
            </dd>
            <dt>Guarantor Date</dt><dd><?= htmlspecialchars($req['guarantor_date']) ?></dd>
        </dl>
    </div>
    <div style="text-align:center;margin-top:2rem;"><a href="loan_request.php">&larr; Back to Loan Requests</a></div>
</div>
</body>
</html> 

