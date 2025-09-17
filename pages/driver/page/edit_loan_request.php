<?php
session_start();
require_once '../../../config/db_connect.php';
if (!isset($_SESSION['driver_id'])) {
    header('Location: ../../sign-in.php');
    exit();
}
$driver_id = $_SESSION['driver_id'];
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
$alert = '';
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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Security error: Invalid CSRF token.</div>';
    } else {
        $fields = ['full_name', 'email', 'mobile', 'address', 'company', 'truck_id', 'loan_amount', 'repayment_amount', 'repayment_date', 'loan_purpose', 'borrower_signature', 'guarantor_signature'];
        $data = [];
        $missing = [];
        foreach ($fields as $f) {
            $data[$f] = isset($_POST[$f]) ? trim($_POST[$f]) : null;
        }
        $required = ['full_name','email','mobile','address','company','truck_id','loan_amount','repayment_amount','repayment_date','loan_purpose','borrower_signature'];
        foreach ($required as $f) {
            if (empty($data[$f])) {
                $missing[] = $f;
            }
        }
        if (!empty($missing)) {
            $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Please fill in all required fields.</div>';
        } else if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Invalid email address.</div>';
        } else {
            $stmt = $conn->prepare('UPDATE tblloan_requests SET full_name=?, email=?, mobile=?, address=?, company=?, truck_id=?, loan_amount=?, repayment_amount=?, repayment_date=?, loan_purpose=?, borrower_signature=?, guarantor_signature=? WHERE id=? AND driver_id=?');
            $stmt->execute([
                htmlspecialchars($data['full_name']), htmlspecialchars($data['email']), htmlspecialchars($data['mobile']), htmlspecialchars($data['address']), htmlspecialchars($data['company']), htmlspecialchars($data['truck_id']),
                $data['loan_amount'], $data['repayment_amount'], $data['repayment_date'], htmlspecialchars($data['loan_purpose']),
                htmlspecialchars($data['borrower_signature']), htmlspecialchars($data['guarantor_signature']),
                $id, $driver_id
            ]);
            $_SESSION['loan_edit_success'] = true;
            header('Location: loan_request.php');
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Loan Request</title>
    <link rel="stylesheet" href="../assets/css/soft-ui-dashboard.css">
</head>
<body>
<div class="page-container">
    <h1 class="text-2xl font-bold theme-text mb-4">Edit Loan Request</h1>
    <?= $alert ?>
    <form method="post" autocomplete="off" style="max-width:600px;margin:auto;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
        <div class="form-row"><label>Full Name</label><input type="text" name="full_name" value="<?= htmlspecialchars($req['full_name']) ?>" required></div>
        <div class="form-row"><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($req['email']) ?>" required></div>
        <div class="form-row"><label>Mobile</label><input type="text" name="mobile" value="<?= htmlspecialchars($req['mobile']) ?>" required></div>
        <div class="form-row"><label>Address</label><input type="text" name="address" value="<?= htmlspecialchars($req['address']) ?>" required></div>
        <div class="form-row"><label>Company</label><input type="text" name="company" value="<?= htmlspecialchars($req['company']) ?>" required></div>
        <div class="form-row"><label>Truck ID / VIN</label><input type="text" name="truck_id" value="<?= htmlspecialchars($req['truck_id']) ?>" required></div>
        <div class="form-row"><label>Loan Amount</label><input type="number" step="0.01" min="0" name="loan_amount" value="<?= htmlspecialchars($req['loan_amount']) ?>" required></div>
        <div class="form-row"><label>Repayment Amount</label><input type="number" step="0.01" min="0" name="repayment_amount" value="<?= htmlspecialchars($req['repayment_amount']) ?>" required></div>
        <div class="form-row"><label>Repayment Date</label><input type="date" name="repayment_date" value="<?= htmlspecialchars($req['repayment_date']) ?>" required></div>
        <div class="form-row"><label>Loan Purpose</label><input type="text" name="loan_purpose" value="<?= htmlspecialchars($req['loan_purpose']) ?>" required></div>
        <div class="form-row"><label>Borrower Signature</label><input type="text" name="borrower_signature" value="<?= htmlspecialchars($req['borrower_signature']) ?>" required></div>
        <div class="form-row"><label>Guarantor Signature</label><input type="text" name="guarantor_signature" value="<?= htmlspecialchars($req['guarantor_signature']) ?>"></div>
        <div class="form-row" style="text-align:right;"><button type="submit" class="action-button">Save Changes</button></div>
    </form>
    <div style="text-align:center;margin-top:2rem;"><a href="loan_request.php">&larr; Back to Loan Requests</a></div>
</div>
</body>
</html> 

