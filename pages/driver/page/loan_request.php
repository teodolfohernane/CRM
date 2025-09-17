<?php
session_start();
require_once '../../../config/db_connect.php';

// Ensure driver is logged in
if (!isset($_SESSION['driver_id'])) {
    header('Location: ../../sign-in.php');
    exit();
}
$driver_id = $_SESSION['driver_id'];

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$alert = '';

// Save data URL signatures as image files and return relative path
function save_signature_image($dataUrl, $driverId, $role) {
    if (!is_string($dataUrl) || strpos($dataUrl, 'data:image') !== 0) {
        return $dataUrl; // Not a data URL; return original
    }
    $root = realpath(__DIR__ . '/../../../');
    if ($root === false) {
        return null;
    }
    $dir = $root . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'signatures' . DIRECTORY_SEPARATOR . 'loan' . DIRECTORY_SEPARATOR;
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    if (!preg_match('/^data:image\/(png|jpeg);base64,/', $dataUrl, $m)) {
        return null;
    }
    $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
    $raw = substr($dataUrl, strpos($dataUrl, ',') + 1);
    $bin = base64_decode($raw);
    if ($bin === false) {
        return null;
    }
    $filename = sprintf('%s_%d_%d.%s', $role, (int)$driverId, time(), $ext);
    $path = $dir . $filename;
    if (@file_put_contents($path, $bin) === false) {
        return null;
    }
    return 'uploads/signatures/loan/' . $filename;
}

// Safely delete a signature image file if it belongs to the loan signatures directory
function delete_signature_file($relativePath) {
    if (!is_string($relativePath) || strpos($relativePath, 'uploads/signatures/loan/') !== 0) {
        return;
    }
    $root = realpath(__DIR__ . '/../../../');
    if ($root === false) {
        return;
    }
    $normalized = ltrim(str_replace('\\', '/', $relativePath), '/');
    $file = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
    $allowedDir = realpath($root . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'signatures' . DIRECTORY_SEPARATOR . 'loan');
    $targetDir = realpath(dirname($file));
    if ($allowedDir && $targetDir && strpos($targetDir, $allowedDir) === 0) {
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Security error: Invalid CSRF token.</div>';
    } else {
        $fields = [
            'full_name', 'email', 'mobile', 'address', 'company', 'truck_id', 'loan_amount', 'loan_purpose',
            'permission', 'confirmation', 'borrower_signature', 'borrower_date', 'guarantor_signature', 'guarantor_date'
        ];
        $data = [];
        $missing = [];
        foreach ($fields as $f) {
            $data[$f] = isset($_POST[$f]) ? trim($_POST[$f]) : null;
        }
        // Server-side validation for required fields
        $required = ['full_name','email','mobile','address','company','truck_id','loan_amount','loan_purpose','permission','confirmation','borrower_signature'];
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
            $borrower_date = date('Y-m-d');
            $guarantor_date = date('Y-m-d');
            $borrowerSigPath = save_signature_image($data['borrower_signature'], $driver_id, 'borrower');
            $guarantorSigPath = !empty($data['guarantor_signature']) ? save_signature_image($data['guarantor_signature'], $driver_id, 'guarantor') : null;
            try {
                $stmt = $conn->prepare("INSERT INTO tblloan_requests (
                    driver_id, full_name, email, mobile, address, company, truck_id, loan_amount, loan_purpose,
                    permission, confirmation, borrower_signature, borrower_date, guarantor_signature, guarantor_date
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $driver_id,
                    htmlspecialchars($data['full_name']), htmlspecialchars($data['email']), htmlspecialchars($data['mobile']), htmlspecialchars($data['address']), htmlspecialchars($data['company']), htmlspecialchars($data['truck_id']),
                    $data['loan_amount'], htmlspecialchars($data['loan_purpose']),
                    isset($_POST['permission']) ? 1 : 0,
                    isset($_POST['confirmation']) ? 1 : 0,
                    htmlspecialchars($borrowerSigPath ?: $data['borrower_signature']), $borrower_date,
                    htmlspecialchars($guarantorSigPath ?: $data['guarantor_signature']), $guarantor_date
                ]);
                $_SESSION['loan_success'] = true;
                header('Location: loan_request.php');
                exit();
            } catch (Exception $e) {
                $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">An error occurred. Please try again.</div>';
            }
        }
    }
}

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Security error: Invalid CSRF token.</div>';
    } else {
        $delete_id = intval($_POST['delete_id']);
        // Fetch existing signatures before delete
        $sigStmt = $conn->prepare('SELECT borrower_signature, guarantor_signature FROM tblloan_requests WHERE id = ? AND driver_id = ?');
        $sigStmt->execute([$delete_id, $driver_id]);
        $existing = $sigStmt->fetch(PDO::FETCH_ASSOC);
        $stmt = $conn->prepare('DELETE FROM tblloan_requests WHERE id = ? AND driver_id = ?');
        $stmt->execute([$delete_id, $driver_id]);
        if ($stmt->rowCount() > 0) {
            if ($existing) {
                if (!empty($existing['borrower_signature'])) { delete_signature_file($existing['borrower_signature']); }
                if (!empty($existing['guarantor_signature'])) { delete_signature_file($existing['guarantor_signature']); }
            }
            $alert = '<div class="alert alert-success" style="background:#d1fae5;color:#065f46;padding:10px;border-radius:6px;margin-bottom:20px;">Loan request deleted successfully.</div>';
        } else {
            $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Failed to delete loan request.</div>';
        }
    }
}
// Handle single field edit
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['single_edit_id'], $_POST['single_field_name'], $_POST['single_field_value'])
) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Security error: Invalid CSRF token.</div>';
    } else {
        $edit_id = intval($_POST['single_edit_id']);
        $field = $_POST['single_field_name'];
        $value = trim($_POST['single_field_value']);
        // Only allow editing of specific fields
        $allowed_fields = [
            'full_name', 'email', 'mobile', 'address', 'company', 'truck_id', 'loan_amount', 'loan_purpose', 'borrower_signature', 'guarantor_signature'
        ];
        if (in_array($field, $allowed_fields)) {
            // Additional validation for email, numbers, etc.
            if ($field === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Invalid email address.</div>';
            } else if ($field === 'loan_amount' && !is_numeric($value)) {
                $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Loan amount must be a number.</div>';
            } else {
                // Get old value for potential cleanup
                $oldVal = null;
                try {
                    $sel = $conn->prepare("SELECT `$field` FROM tblloan_requests WHERE id = ? AND driver_id = ?");
                    $sel->execute([$edit_id, $driver_id]);
                    $oldVal = $sel->fetchColumn();
                } catch (Exception $e) { /* ignore */ }
                $didSaveNewSignature = false;
                if (in_array($field, ['borrower_signature','guarantor_signature'])) {
                    $saved = save_signature_image($value, $driver_id, $field === 'borrower_signature' ? 'borrower' : 'guarantor');
                    if ($saved) {
                        $value = $saved;
                        $didSaveNewSignature = true;
                    }
                }
                $stmt = $conn->prepare("UPDATE tblloan_requests SET `$field` = ? WHERE id = ? AND driver_id = ?");
                $stmt->execute([$value, $edit_id, $driver_id]);
                if ($stmt->rowCount() > 0) {
                    if ($didSaveNewSignature && !empty($oldVal) && $oldVal !== $value) {
                        delete_signature_file($oldVal);
                    }
                    $alert = '<div class="alert alert-success" style="background:#d1fae5;color:#065f46;padding:10px;border-radius:6px;margin-bottom:20px;">Loan request updated successfully.</div>';
                } else {
                    $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Failed to update loan request.</div>';
                }
            }
        } else {
            $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Invalid field.</div>';
        }
    }
}

// PHP: Handle full loan edit
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['edit_loan_id'])
) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Security error: Invalid CSRF token.</div>';
    } else {
        $edit_id = intval($_POST['edit_loan_id']);
        // Fetch existing signatures for cleanup after successful update
        $existing = null;
        try {
            $es = $conn->prepare('SELECT borrower_signature, guarantor_signature FROM tblloan_requests WHERE id = ? AND driver_id = ?');
            $es->execute([$edit_id, $driver_id]);
            $existing = $es->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) { /* ignore */ }
        $fields = [
            'full_name', 'email', 'mobile', 'address', 'company', 'truck_id', 'loan_amount', 'loan_purpose', 'borrower_signature', 'borrower_date', 'guarantor_signature', 'guarantor_date'
        ];
        $data = [];
        foreach ($fields as $f) {
            $data[$f] = isset($_POST['edit_' . $f]) ? trim($_POST['edit_' . $f]) : null;
        }
        // Validation
        $required = ['full_name','email','mobile','address','company','truck_id','loan_amount','loan_purpose','borrower_signature'];
        $missing = [];
        foreach ($required as $f) {
            if (empty($data[$f])) {
                $missing[] = $f;
            }
        }
        if (!empty($missing)) {
            $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Please fill in all required fields.</div>';
        } else if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Invalid email address.</div>';
        } else if (!is_numeric($data['loan_amount'])) {
            $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Loan amount must be a number.</div>';
        } else {
            // Persist possible data URL signatures
            $borrowerSavedNew = false;
            $guarantorSavedNew = false;
            if (!empty($data['borrower_signature'])) {
                $saved = save_signature_image($data['borrower_signature'], $driver_id, 'borrower');
                if ($saved) { $data['borrower_signature'] = $saved; $borrowerSavedNew = true; }
            }
            if (!empty($data['guarantor_signature'])) {
                $saved2 = save_signature_image($data['guarantor_signature'], $driver_id, 'guarantor');
                if ($saved2) { $data['guarantor_signature'] = $saved2; $guarantorSavedNew = true; }
            }
            $stmt = $conn->prepare("UPDATE tblloan_requests SET full_name=?, email=?, mobile=?, address=?, company=?, truck_id=?, loan_amount=?, loan_purpose=?, borrower_signature=?, borrower_date=?, guarantor_signature=?, guarantor_date=? WHERE id=? AND driver_id=?");
            $stmt->execute([
                htmlspecialchars($data['full_name']), htmlspecialchars($data['email']), htmlspecialchars($data['mobile']), htmlspecialchars($data['address']), htmlspecialchars($data['company']), htmlspecialchars($data['truck_id']),
                $data['loan_amount'], htmlspecialchars($data['loan_purpose']),
                htmlspecialchars($data['borrower_signature']), $data['borrower_date'],
                htmlspecialchars($data['guarantor_signature']), $data['guarantor_date'],
                $edit_id, $driver_id
            ]);
            if ($stmt->rowCount() > 0) {
                if ($existing) {
                    if ($borrowerSavedNew && !empty($existing['borrower_signature']) && $existing['borrower_signature'] !== $data['borrower_signature']) {
                        delete_signature_file($existing['borrower_signature']);
                    }
                    if ($guarantorSavedNew && !empty($existing['guarantor_signature']) && $existing['guarantor_signature'] !== $data['guarantor_signature']) {
                        delete_signature_file($existing['guarantor_signature']);
                    }
                }
                $alert = '<div class="alert alert-success" style="background:#d1fae5;color:#065f46;padding:10px;border-radius:6px;margin-bottom:20px;">Loan request updated successfully.</div>';
            } else {
                $alert = '<div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">Failed to update loan request.</div>';
            }
        }
    }
}

require_once '../includes/page-template.php';

// Fetch loan requests for this driver
$stmt = $conn->prepare("SELECT * FROM tblloan_requests WHERE driver_id = ? ORDER BY created_at DESC");
$stmt->execute([$driver_id]);
$loan_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Show success alert if redirected after successful submission
if (!empty($_SESSION['loan_success'])) {
    $alert = '<div class="alert alert-success" style="background:#d1fae5;color:#065f46;padding:10px;border-radius:6px;margin-bottom:20px;">Loan request submitted successfully!</div>';
    unset($_SESSION['loan_success']);
}
?>
<?php include_once '../includes/quote_of_the_day.php'; ?>
<div class="page-container">
    <?php renderPageHeader('Loan Requests', 'View your loan requests and submit a new application.'); ?>
    <?= $alert ?>
    <!-- Loan Requests Table -->
    <div style="width:100%;margin:2rem 0 2.5rem 0;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.2rem;">
            <h3 style="margin:0;font-size:1.15rem;color:#00f3ff;font-weight:700;">Your Loan Requests</h3>
            <button type="button" class="action-button" onclick="openLoanModal()"><i class="fas fa-plus"></i> Request Loan</button>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Request #</th>
                    <th>Amount</th>
                    <th>Purpose</th>
                    <th>Date/Time</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($loan_requests)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;color:#a0aec0;padding:2rem 0;">No loan requests found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($loan_requests as $req): ?>
                        <tr>
                            <td><?= htmlspecialchars($req['id']) ?></td>
                            <td><span style="color:#00f3ff;font-weight:bold;">$<?= number_format($req['loan_amount'], 2) ?></span></td>
                            <td><?= htmlspecialchars($req['loan_purpose']) ?></td>
                            <td><?= htmlspecialchars($req['created_at']) ?></td>
                            <td><span class="status-badge"><?= htmlspecialchars($req['status']) ?></span></td>
                            <td>
                                <a href="#" class="action-link see-more-link" title="See More" data-id="<?= $req['id'] ?>" style="color:#00b894;margin-right:8px;"><i class="fas fa-eye"></i> See More</a>
                                <a href="#" class="action-link edit-link" title="Edit" data-id="<?= $req['id'] ?>" style="color:#27ae60;margin-right:8px;"><i class="fas fa-pen"></i> Edit</a>
                                <form method="post" action="loan_request.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this loan request?');">
                                    <input type="hidden" name="delete_id" value="<?= htmlspecialchars($req['id']) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                    <button type="submit" class="action-link" title="Delete" style="color:#e74c3c;background:none;border:none;padding:0;cursor:pointer;"><i class="fas fa-trash"></i> Delete</button>
                                </form>
                                <script type="application/json" id="loan-data-<?= $req['id'] ?>">
                                    <?= json_encode($req) ?>
                                </script>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <!-- Loan Application Modal -->
    <div id="loanModal" class="modal-overlay" style="display:none;">
        <div class="modal-content">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.7rem;">
                <h2 style="margin:0;font-size:1rem;color:#00f3ff;font-weight:700;">Loan Application Form</h2>
                <button type="button" class="close-modal" onclick="closeLoanModal()">&times;</button>
            </div>
            <form method="post" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <h3 class="section-header">Borrower Contact Information</h3>
                <div class="form-row">
                    <label for="full_name">First &amp; Last Name</label>
                    <input type="text" name="full_name" id="full_name" class="form-control neon-input" required>
                </div>
                <div class="form-row">
                    <label for="email">Email Address</label>
                    <input type="email" name="email" id="email" class="form-control neon-input" required>
                </div>
                <div class="form-row">
                    <label for="mobile">Mobile Number</label>
                    <input type="text" name="mobile" id="mobile" class="form-control neon-input" required>
                </div>
                <div class="form-row">
                    <label for="address">Address</label>
                    <input type="text" name="address" id="address" class="form-control neon-input" required>
                </div>

                <h3 class="section-header">Loan Details</h3>
                <div class="form-row">
                    <label for="company">Company</label>
                    <input type="text" name="company" id="company" class="form-control neon-input" required>
                </div>
                <div class="form-row">
                    <label for="truck_id">Truck ID / VIN</label>
                    <input type="text" name="truck_id" id="truck_id" class="form-control neon-input" required>
                </div>
                <div class="form-row">
                    <label for="loan_amount">Loan Amount</label>
                    <input type="number" step="0.01" min="0" name="loan_amount" id="loan_amount" class="form-control neon-input" required>
                </div>
                <div class="form-row">
                    <label for="loan_purpose">Loan Purpose</label>
                    <input type="text" name="loan_purpose" id="loan_purpose" class="form-control neon-input" required>
                </div>

                <div class="form-row checkbox-row">
                    <input type="checkbox" name="permission" id="permission" required>
                    <label for="permission" class="checkbox-label">I give my permission to Asset Transport LLC to access my personal financial and credit information. This information may be requested from my employer, associates, lending institutions and banks that I have used, credit reporting organizations, and any individual or institution with which I have had financial interactions, in accordance with relevant privacy laws and regulations.</label>
                </div>
                <div class="form-row checkbox-row">
                    <input type="checkbox" name="confirmation" id="confirmation" required>
                    <label for="confirmation" class="checkbox-label">I confirm that the information provided above is, to the best of my knowledge, true and correct.</label>
                </div>

                <h3 class="section-header">Signatures</h3>
                <div class="form-row signature-row">
                    <div style="flex:1;">
                        <label>Borrower's Signature</label>
                        <div class="signature-pad">
                            <canvas id="borrower_canvas" class="signature-canvas"></canvas>
                            <div class="signature-actions">
                                <button type="button" class="action-link" id="clear_borrower">Clear</button>
                            </div>
                            <input type="hidden" name="borrower_signature" id="borrower_signature">
                        </div>
                        <div style="margin-top:0.4rem">
                            <label style="display:block;color:#a0aec0;font-size:0.9rem;margin-bottom:0.25rem;">Or upload signature (PNG/JPG)</label>
                            <input type="file" id="borrower_upload" accept="image/png,image/jpeg" style="color:#a0aec0;">
                        </div>
                    </div>
                    <div style="width:1rem;"></div>
                    <div style="flex:1;">
                        <label for="borrower_date">Date</label>
                        <input type="date" name="borrower_date" id="borrower_date" class="form-control neon-input" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="form-row signature-row">
                    <div style="flex:1;">
                        <label>Guarantor's Signature</label>
                        <div class="signature-pad">
                            <canvas id="guarantor_canvas" class="signature-canvas"></canvas>
                            <div class="signature-actions">
                                <button type="button" class="action-link" id="clear_guarantor">Clear</button>
                            </div>
                            <input type="hidden" name="guarantor_signature" id="guarantor_signature">
                        </div>
                        <div style="margin-top:0.4rem">
                            <label style="display:block;color:#a0aec0;font-size:0.9rem;margin-bottom:0.25rem;">Or upload signature (PNG/JPG)</label>
                            <input type="file" id="guarantor_upload" accept="image/png,image/jpeg" style="color:#a0aec0;">
                        </div>
                    </div>
                    <div style="width:1rem;"></div>
                    <div style="flex:1;">
                        <label for="guarantor_date">Date</label>
                        <input type="date" name="guarantor_date" id="guarantor_date" class="form-control neon-input" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <button type="submit" class="action-button" style="width:100%;margin-top:2rem;"><i class="fas fa-paper-plane"></i> Submit Request</button>
            </form>
        </div>
    </div>
    <!-- See More Modal -->
    <div id="seeMoreModal" class="modal-overlay" style="display:none;">
        <div class="modal-content see-more-form-modal">
            <div class="see-more-logo-container">
                <img src="../../../media/assetlogo-removebg-preview.png" alt="Asset Transport Logo" class="see-more-logo" />
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.7rem;">
                <h2 style="margin:0;font-size:1rem;color:#00f3ff;font-weight:700;">Loan Application Form</h2>
                <button type="button" class="close-modal" onclick="closeSeeMoreModal()">&times;</button>
            </div>
            <div id="seeMoreContent"></div>
        </div>
    </div>
    <!-- Edit Loan Request Modal -->
    <div id="editLoanModal" class="modal-overlay" style="display:none;">
        <div class="modal-content">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.7rem;">
                <h2 style="margin:0;font-size:1rem;color:#00f3ff;font-weight:700;">Edit Loan Request</h2>
                <button type="button" class="close-modal" onclick="closeEditLoanModal()">&times;</button>
            </div>
            <form method="post" autocomplete="off" id="editLoanForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <input type="hidden" name="edit_loan_id" id="edit_loan_id">
                <h3 class="section-header">Borrower Contact Information</h3>
                <div class="form-row">
                    <label for="edit_full_name">First &amp; Last Name</label>
                    <input type="text" name="edit_full_name" id="edit_full_name" class="form-control neon-input" required>
                </div>
                <div class="form-row">
                    <label for="edit_email">Email Address</label>
                    <input type="email" name="edit_email" id="edit_email" class="form-control neon-input" required>
                </div>
                <div class="form-row">
                    <label for="edit_mobile">Mobile Number</label>
                    <input type="text" name="edit_mobile" id="edit_mobile" class="form-control neon-input" required>
                </div>
                <div class="form-row">
                    <label for="edit_address">Address</label>
                    <input type="text" name="edit_address" id="edit_address" class="form-control neon-input" required>
                </div>
                <h3 class="section-header">Loan Details</h3>
                <div class="form-row">
                    <label for="edit_company">Company</label>
                    <input type="text" name="edit_company" id="edit_company" class="form-control neon-input" required>
                </div>
                <div class="form-row">
                    <label for="edit_truck_id">Truck ID / VIN</label>
                    <input type="text" name="edit_truck_id" id="edit_truck_id" class="form-control neon-input" required>
                </div>
                <div class="form-row">
                    <label for="edit_loan_amount">Loan Amount</label>
                    <input type="number" step="0.01" min="0" name="edit_loan_amount" id="edit_loan_amount" class="form-control neon-input" required>
                </div>
                <div class="form-row">
                    <label for="edit_loan_purpose">Loan Purpose</label>
                    <input type="text" name="edit_loan_purpose" id="edit_loan_purpose" class="form-control neon-input" required>
                </div>
                <div class="form-row signature-row">
                    <div style="flex:1;">
                        <label>Borrower's Signature</label>
                        <div class="signature-pad">
                            <canvas id="edit_borrower_canvas" class="signature-canvas"></canvas>
                            <div class="signature-actions">
                                <button type="button" class="action-link" id="clear_edit_borrower">Clear</button>
                            </div>
                            <input type="hidden" name="edit_borrower_signature" id="edit_borrower_signature">
                        </div>
                        <div style="margin-top:0.4rem">
                            <label style="display:block;color:#a0aec0;font-size:0.9rem;margin-bottom:0.25rem;">Or upload signature (PNG/JPG)</label>
                            <input type="file" id="edit_borrower_upload" accept="image/png,image/jpeg" style="color:#a0aec0;">
                        </div>
                    </div>
                    <div style="width:1rem;"></div>
                    <div style="flex:1;">
                        <label for="edit_borrower_date">Date</label>
                        <input type="date" name="edit_borrower_date" id="edit_borrower_date" class="form-control neon-input">
                    </div>
                </div>
                <div class="form-row signature-row">
                    <div style="flex:1;">
                        <label for="edit_guarantor_signature">Guarantor's Signature</label>
                        <div class="signature-pad">
                            <canvas id="edit_guarantor_canvas" class="signature-canvas"></canvas>
                            <div class="signature-actions">
                                <button type="button" class="action-link" id="clear_edit_guarantor">Clear</button>
                            </div>
                            <input type="hidden" name="edit_guarantor_signature" id="edit_guarantor_signature">
                        </div>
                        <div style="margin-top:0.4rem">
                            <label style="display:block;color:#a0aec0;font-size:0.9rem;margin-bottom:0.25rem;">Or upload signature (PNG/JPG)</label>
                            <input type="file" id="edit_guarantor_upload" accept="image/png,image/jpeg" style="color:#a0aec0;">
                        </div>
                    </div>
                    <div style="width:1rem;"></div>
                    <div style="flex:1;">
                        <label for="edit_guarantor_date">Date</label>
                        <input type="date" name="edit_guarantor_date" id="edit_guarantor_date" class="form-control neon-input">
                    </div>
                </div>
                <div style="display:flex;justify-content:flex-end;gap:1rem;margin-top:2rem;">
                    <button type="button" class="action-link" onclick="closeEditLoanModal()" style="background:#eee;color:#222;">Cancel</button>
                    <button type="submit" class="action-button" style="margin:0;"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Single Field Edit Modal -->
<div id="singleFieldEditModal" class="modal-overlay" style="display:none;">
    <div class="modal-content" style="max-width:400px;">
        <form method="post" autocomplete="off" style="margin:0;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <input type="hidden" name="single_edit_id" id="single_edit_id">
            <input type="hidden" name="single_field_name" id="single_field_name">
            <div style="margin-bottom:1rem;">
                <label id="single_field_label" for="single_field_value" style="font-weight:bold;"></label>
                <input type="text" name="single_field_value" id="single_field_value" class="form-control neon-input" required>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:1rem;">
                <button type="button" class="action-link" onclick="closeSingleFieldEditModal()" style="background:#eee;color:#222;">Cancel</button>
                <button type="submit" class="action-button" style="margin:0;"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>
<style>
.section-header {
    margin-top: 1.2rem;
    margin-bottom: 0.7rem;
    color: var(--neon-primary, #00f3ff);
    font-size: 1rem;
    font-weight: 700;
    letter-spacing: 0.02em;
}
.form-row {
    margin-bottom: 0.7rem;
    display: flex;
    flex-direction: column;
}
.signature-row {
    flex-direction: row;
    gap: 0.7rem;
}
.neon-input, .form-control {
    background: #181830;
    color: #fff;
    border: 1.5px solid #444;
    border-radius: 8px;
    padding: 0.7rem 1rem;
    font-size: 1rem;
    transition: border 0.2s, box-shadow 0.2s;
}
.neon-input:focus, .form-control:focus {
    border-color: var(--neon-primary, #00f3ff);
    outline: none;
    box-shadow: 0 0 0 2px var(--neon-primary, #00f3ff);
}
.checkbox-row {
    flex-direction: row;
    align-items: flex-start;
    gap: 0.7rem;
    margin-bottom: 1.2rem;
}
.checkbox-label {
    font-size: 0.97rem;
    color: #a0aec0;
    line-height: 1.5;
}
.data-table {
    width: 100%;
    border-collapse: collapse;
    background: #181830;
    color: #fff;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 12px #0002;
}
.data-table th, .data-table td {
    padding: 0.8rem 1.1rem;
    border-bottom: 1px solid #23234a;
    text-align: left;
}
.data-table th {
    background: #23234a;
    color: #00f3ff;
    font-weight: 700;
    font-size: 1rem;
}
.data-table tr:last-child td {
    border-bottom: none;
}
.status-badge {
    padding: 0.3em 0.8em;
    border-radius: 8px;
    font-size: 0.9em;
    font-weight: 600;
    background: #ffe066;
    color: #856404;
    display: inline-block;
}
/* Modal Styles */
.modal-overlay {
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.7);
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
}
.modal-content {
    background: linear-gradient(135deg, #23234a 80%, #181830 100%);
    border-radius: 18px;
    padding: 1.8rem 1.8rem 1.2rem 1.8rem;
    box-shadow: 0 8px 32px 0 rgba(0,243,255,0.18), 0 2px 8px #0008;
    min-width: 350px;
    max-width: 700px;
    width: 98%;
    position: relative;
    max-height: 80vh;
    overflow-y: auto;
    border: 2.5px solid #00f3ff;
    transition: box-shadow 0.2s;
}
.modal-content:hover {
    box-shadow: 0 12px 40px 0 rgba(0,243,255,0.28), 0 4px 16px #000a;
}
.modal-content h2 {
    margin: 0 0 1.2rem 0;
    font-size: 1.25rem;
    color: #00f3ff;
    font-weight: 800;
    letter-spacing: 0.02em;
    border-bottom: 2px solid #00f3ff;
    padding-bottom: 0.5rem;
    background: linear-gradient(90deg, #00f3ff 0%, #9d00ff 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
.close-modal {
    background: none;
    border: none;
    color: #fff;
    font-size: 1.5rem;
    cursor: pointer;
    line-height: 1;
    margin-left: 1.5rem;
    transition: color 0.2s;
}
.close-modal:hover {
    color: #00f3ff;
}
.action-link {
    display: inline-block;
    padding: 0.3em 0.7em;
    border-radius: 6px;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.2s, color 0.2s;
    margin-bottom: 2px;
}
.action-link:hover {
    background: #232946;
    color: #00f3ff !important;
    text-decoration: underline;
}
.see-more-form-modal {
    max-width: 650px;
    width: 98%;
    font-family: Arial, sans-serif;
    max-height: none;
    overflow: visible;
    background: #fff !important;
    box-shadow: 0 2px 12px #0002;
    border-radius: 10px;
    padding-bottom: 1.5em;
}
.see-more-logo-container {
    text-align: center;
    margin-top: 0;
    margin-bottom: 0;
}
.see-more-logo {
    max-width: 180px;
    width: 100%;
    height: auto;
    display: inline-block;
}
#seeMoreModal .modal-content {
    max-height: none !important;
    overflow: visible !important;
}
#seeMoreModal {
    align-items: flex-start;
    overflow-y: auto;
    background: none !important;
}
.see-more-form-modal h3 {
    font-size: 1.08rem;
    font-weight: bold;
    margin: 1.2rem 0 0.5rem 0;
    color: #222;
    border-bottom: 1px solid #e0e0e0;
    padding-bottom: 0.2rem;
    text-align: center;
}
.see-more-section {
    background: #fafafa;
    border: 1px solid #ececec;
    border-radius: 10px;
    padding: 0.8em 1em;
    margin: 1em 0;
}
.see-more-form-modal .see-more-label {
    font-weight: 600;
    color: #333;
    display: inline-block;
    min-width: 200px;
    text-align: left;
    vertical-align: top;
}
.see-more-form-modal .see-more-field {
    display: inline-block;
    min-width: 180px;
    padding: 0.15em 0.45em;
    margin-bottom: 0.2em;
    color: #111;
    text-align: left;
    border-radius: 6px;
    background: #fff;
    box-shadow: inset 0 0 0 1px #e6e6e6;
}
.see-more-form-modal .see-more-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.8em;
    padding: 0.35em 0;
    border-bottom: 1px dashed #e6e6e6;
}
.see-more-form-modal .see-more-row:last-child { border-bottom: none; }
.see-more-form-modal .see-more-checkbox {
    margin: 0.7em 0 0.7em 0;
    display: flex;
    align-items: flex-start;
    gap: 0.5em;
    font-size: 0.97rem;
    color: #444;
    background: #fafafa;
    border: 1px solid #ececec;
    border-radius: 10px;
    padding: 0.7em 0.9em;
}
.see-more-form-modal .see-more-signature {
    margin-top: 1.2em;
    margin-bottom: 0.7em;
}
.see-more-form-modal .see-more-signature-row {
    display: flex;
    gap: 1.5em;
    margin-bottom: 0.5em;
}
.see-more-form-modal .see-more-sign-label {
    min-width: 110px;
    display: inline-block;
    color: #222;
}
.see-more-form-modal .see-more-sign-field {
    border-bottom: 1px solid #222;
    min-width: 120px;
    display: inline-block;
    padding: 0 0.2em;
    color: #333;
}
.see-more-form-modal .see-more-signature img {
    max-width: 100%;
    height: auto;
    border: 1px solid #ddd;
    border-radius: 6px;
    padding: 4px;
    background: #fff;
}
.see-more-form-modal .see-more-checkbox input[type='checkbox'] {
    width: 1.2em;
    height: 1.2em;
    accent-color: #000;
    background: #fff;
    border: 2px solid #000;
    border-radius: 4px;
    margin-right: 0.5em;
    vertical-align: middle;
}
@media (max-width: 600px) {
    .see-more-form-modal .see-more-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.2em;
    }
    .see-more-form-modal .see-more-label {
        min-width: 0;
    }
}
/* Signature pad styles */
.signature-pad { background:#0b0b1a; border:1px solid #444; border-radius:8px; padding:0.5rem; }
.signature-canvas { width:100%; height:140px; background:#fff; border-radius:6px; }
.signature-actions { margin-top:0.4rem; display:flex; justify-content:flex-end; }
</style>
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
<script>
function openLoanModal() {
    document.getElementById('loanModal').style.display = 'flex';
    // Ensure canvases are properly sized after becoming visible
    var bc = document.getElementById('borrower_canvas');
    var gc = document.getElementById('guarantor_canvas');
    if (bc) resizeSignatureCanvas(bc);
    if (gc) resizeSignatureCanvas(gc);
}
function closeLoanModal() {
    document.getElementById('loanModal').style.display = 'none';
}
// Optional: Close modal on overlay click
window.addEventListener('click', function(e) {
    var modal = document.getElementById('loanModal');
    if (e.target === modal) closeLoanModal();
});

// Signature pads
function resizeSignatureCanvas(canvas) {
    var ratio = Math.max(window.devicePixelRatio || 1, 1);
    var rect = canvas.getBoundingClientRect();
    canvas.width = rect.width * ratio;
    canvas.height = rect.height * ratio;
    var ctx = canvas.getContext('2d');
    ctx.scale(ratio, ratio);
}
function setupSignaturePad(canvasId) {
    var canvas = document.getElementById(canvasId);
    if (!canvas) return null;
    resizeSignatureCanvas(canvas);
    var pad = new SignaturePad(canvas, { backgroundColor: 'rgba(255,255,255,0)', penColor: '#000' });
    window.addEventListener('resize', function() { resizeSignatureCanvas(canvas); pad.clear(); });
    return pad;
}
var borrowerPad = setupSignaturePad('borrower_canvas');
var guarantorPad = setupSignaturePad('guarantor_canvas');
var clearBorrower = document.getElementById('clear_borrower');
if (clearBorrower) clearBorrower.addEventListener('click', function(){ borrowerPad && borrowerPad.clear(); });
var clearGuarantor = document.getElementById('clear_guarantor');
if (clearGuarantor) clearGuarantor.addEventListener('click', function(){ guarantorPad && guarantorPad.clear(); });

// Edit modal signature pads
var editBorrowerPad = setupSignaturePad('edit_borrower_canvas');
var editGuarantorPad = setupSignaturePad('edit_guarantor_canvas');
var clearEditBorrower = document.getElementById('clear_edit_borrower');
if (clearEditBorrower) clearEditBorrower.addEventListener('click', function(){
    if (!editBorrowerPad) return;
    editBorrowerPad.clear();
    var hidden = document.getElementById('edit_borrower_signature');
    if (hidden) hidden.value = '';
});
var clearEditGuarantor = document.getElementById('clear_edit_guarantor');
if (clearEditGuarantor) clearEditGuarantor.addEventListener('click', function(){
    if (!editGuarantorPad) return;
    editGuarantorPad.clear();
    var hidden = document.getElementById('edit_guarantor_signature');
    if (hidden) hidden.value = '';
});

// Upload image -> draw to signature canvas (edit modal)
(function(){
    function attachUploadToPad(inputId, pad) {
        var input = document.getElementById(inputId);
        if (!input || !pad) return;
        input.addEventListener('change', function(){
            var file = this.files && this.files[0];
            if (!file) return;
            if (!/^image\/(png|jpe?g)$/i.test(file.type)) { alert('Please select a PNG or JPG image.'); this.value=''; return; }
            var reader = new FileReader();
            reader.onload = function(ev){
                try { pad.fromDataURL(ev.target.result); } catch(_) { alert('Could not load image as signature.'); }
            };
            reader.readAsDataURL(file);
        });
    }
    attachUploadToPad('edit_borrower_upload', editBorrowerPad);
    attachUploadToPad('edit_guarantor_upload', editGuarantorPad);
})();

// Serialize signatures on submit
(function(){
    var loanForm = document.querySelector('#loanModal form');
    if (!loanForm) return;
    loanForm.addEventListener('submit', function(e){
        if (!borrowerPad || borrowerPad.isEmpty()) {
            alert('Please provide borrower\'s digital signature.');
            e.preventDefault();
            return false;
        }
        document.getElementById('borrower_signature').value = borrowerPad.toDataURL('image/png');
        if (guarantorPad && !guarantorPad.isEmpty()) {
            document.getElementById('guarantor_signature').value = guarantorPad.toDataURL('image/png');
        }
        return true;
    });
})();
// Upload image -> draw to signature canvas (create modal)
(function(){
    function attachUploadToPad(inputId, pad) {
        var input = document.getElementById(inputId);
        if (!input || !pad) return;
        input.addEventListener('change', function(){
            var file = this.files && this.files[0];
            if (!file) return;
            if (!/^image\/(png|jpe?g)$/i.test(file.type)) { alert('Please select a PNG or JPG image.'); this.value=''; return; }
            var reader = new FileReader();
            reader.onload = function(ev){
                try { pad.fromDataURL(ev.target.result); } catch(_) { alert('Could not load image as signature.'); }
            };
            reader.readAsDataURL(file);
        });
    }
    attachUploadToPad('borrower_upload', borrowerPad);
    attachUploadToPad('guarantor_upload', guarantorPad);
})();
function openSeeMoreModal(loan) {
    var html = '';
    function editBtn(field, label) {
        return '';
    }
    html += `<div class='see-more-section'>`;
    html += `<h3>Borrower Contact Information</h3>`;
    html += `<div class='see-more-row'><span class='see-more-label'>First &amp; Last Name:</span><span class='see-more-field'>${escapeHtml(loan.full_name || '')}</span>${editBtn('full_name','First & Last Name')}</div>`;
    html += `<div class='see-more-row'><span class='see-more-label'>Email Address:</span><span class='see-more-field'>${escapeHtml(loan.email || '')}</span>${editBtn('email','Email Address')}</div>`;
    html += `<div class='see-more-row'><span class='see-more-label'>Mobile Number:</span><span class='see-more-field'>${escapeHtml(loan.mobile || '')}</span>${editBtn('mobile','Mobile Number')}</div>`;
    html += `<div class='see-more-row'><span class='see-more-label'>Address:</span><span class='see-more-field'>${escapeHtml(loan.address || '')}</span>${editBtn('address','Address')}</div>`;
    html += `</div>`;
    html += `<div class='see-more-section'>`;
    html += `<h3>Loan Details</h3>`;
    html += `<div class='see-more-row'><span class='see-more-label'>Company:</span><span class='see-more-field'>${escapeHtml(loan.company || '')}</span>${editBtn('company','Company')}</div>`;
    html += `<div class='see-more-row'><span class='see-more-label'>Truck ID / VIN:</span><span class='see-more-field'>${escapeHtml(loan.truck_id || '')}</span>${editBtn('truck_id','Truck ID / VIN')}</div>`;
    html += `<div class='see-more-row'><span class='see-more-label'>Loan Amount:</span><span class='see-more-field'>$${Number(loan.loan_amount).toFixed(2)}</span>${editBtn('loan_amount','Loan Amount')}</div>`;
    html += `<div class='see-more-row'><span class='see-more-label'>Loan Purpose:</span><span class='see-more-field'>${escapeHtml(loan.loan_purpose || '')}</span>${editBtn('loan_purpose','Loan Purpose')}</div>`;
    html += `</div>`;
    html += `<div class='see-more-checkbox'><input type='checkbox' disabled ${loan.permission == 1 ? 'checked' : ''}> <span>I give my permission to Asset Transport LLC to access my personal financial and credit information. This information may be requested from my employer, associates, lending institutions and banks that I have used, credit reporting organizations, and any individual or institution with which I have had financial interactions, in accordance with relevant privacy laws and regulations.</span></div>`;
    html += `<div class='see-more-checkbox'><input type='checkbox' disabled ${loan.confirmation == 1 ? 'checked' : ''}> <span>I confirm that the information provided above is, to the best of my knowledge, true and correct.</span></div>`;
    html += `<div class='see-more-section see-more-signature'><div style='font-weight:700;color:#222;margin-bottom:0.4em;'>Borrower</div>`;
    function sigSrc(val){ if(!val) return ''; return val.startsWith('uploads/') ? ('../../../' + val) : val; }
    function sigExt(val){ if(!val) return 'png'; var m=/^data:image\/([a-zA-Z0-9.+-]+);base64,/.exec(val); if(m){return m[1].toLowerCase().replace('jpeg','jpg');} var p=/\.([a-zA-Z0-9]+)(?:\?|#|$)/.exec(val); return p? p[1].toLowerCase() : 'png'; }
    function signatureBlock(val, label, fnameBase){
        var v = String(val||'');
        if(!v){
            return `<div style='display:flex;flex-direction:column;gap:0.35em;'>
                <span class='see-more-sign-label'>${label}:</span>
                <span class='see-more-sign-field' style='color:#888;'>None</span>
            </div>`;
        }
        var src = sigSrc(v);
        var ext = sigExt(v);
        var fname = (fnameBase||'signature') + '.' + ext;
        return `<div style='display:flex;flex-direction:column;gap:0.4em;'>
            <span class='see-more-sign-label'>${label}:</span>
            <img src='${src}' alt='${label}' style='max-width:260px;max-height:110px;border:1px solid #ddd;border-radius:6px;padding:4px;background:#fff;'>
            <div style='display:flex;gap:0.5rem;'>
                <a href='${src}' target='_blank' rel='noopener' class='action-link' style='background:#e8f0fe;color:#1a73e8;'>View</a>
                <a href='${src}' download='${fname}' class='action-link' style='background:#e6f4ea;color:#137333;'>Download</a>
            </div>
        </div>`;
    }
    html += `<div class='see-more-signature-row' style='align-items:flex-start;'>${signatureBlock(loan.borrower_signature, "Borrower's Signature", `borrower_signature_${loan.id || ''}`)}${editBtn('borrower_signature','Borrower Signature')}</div>`;
    html += `<div class='see-more-signature-row'><span class='see-more-sign-label'>Date:</span> <span class='see-more-sign-field'>${escapeHtml(loan.borrower_date || '')}</span></div></div>`;
    html += `<div class='see-more-section see-more-signature'><div style='font-weight:700;color:#222;margin-bottom:0.4em;'>Guarantor</div>`;
    html += `<div class='see-more-signature-row' style='align-items:flex-start;'>${signatureBlock(loan.guarantor_signature, "Guarantor's Signature", `guarantor_signature_${loan.id || ''}`)}${editBtn('guarantor_signature','Guarantor Signature')}</div>`;
    html += `<div class='see-more-signature-row'><span class='see-more-sign-label'>Date:</span> <span class='see-more-sign-field'>${escapeHtml(loan.guarantor_date || '')}</span></div></div>`;
    document.getElementById('seeMoreContent').innerHTML = html;
    document.getElementById('seeMoreModal').style.display = 'flex';
    // Attach event listeners for single-field edit buttons
    document.querySelectorAll('.single-edit-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('single_edit_id').value = btn.getAttribute('data-id');
            document.getElementById('single_field_name').value = btn.getAttribute('data-field');
            document.getElementById('single_field_label').textContent = btn.getAttribute('data-label');
            document.getElementById('single_field_value').value = btn.getAttribute('data-value');
            document.getElementById('singleFieldEditModal').style.display = 'flex';
        });
    });
}
function closeSeeMoreModal() {
    document.getElementById('seeMoreModal').style.display = 'none';
}
document.querySelectorAll('.see-more-link').forEach(function(link) {
    link.addEventListener('click', function(e) {
        e.preventDefault(); // Prevent default link behavior
        var id = this.getAttribute('data-id');
        var data = document.getElementById('loan-data-' + id).textContent;
        var loan = JSON.parse(data);
        openSeeMoreModal(loan);
    });
});
// Add event listeners for new Edit buttons in the table
// They open the See More modal as well
setTimeout(function() {
    document.querySelectorAll('.edit-link').forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            var id = this.getAttribute('data-id');
            var data = document.getElementById('loan-data-' + id).textContent;
            var loan = JSON.parse(data);
            openEditLoanModal(loan); // Changed to openEditLoanModal
        });
    });
}, 0);
function escapeHtml(text) {
    var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
}
// Optional: Close modal on overlay click
window.addEventListener('click', function(e) {
    var modal = document.getElementById('seeMoreModal');
    if (e.target === modal) closeSeeMoreModal();
});
function openEditLoanModal(loan) {
    // Make modal visible first so canvases have size
    document.getElementById('editLoanModal').style.display = 'flex';
    // Resize canvases now that modal is visible
    var ebc = document.getElementById('edit_borrower_canvas');
    var egc = document.getElementById('edit_guarantor_canvas');
    if (ebc) resizeSignatureCanvas(ebc);
    if (egc) resizeSignatureCanvas(egc);
    document.getElementById('edit_loan_id').value = loan.id;
    document.getElementById('edit_full_name').value = loan.full_name || '';
    document.getElementById('edit_email').value = loan.email || '';
    document.getElementById('edit_mobile').value = loan.mobile || '';
    document.getElementById('edit_address').value = loan.address || '';
    document.getElementById('edit_company').value = loan.company || '';
    document.getElementById('edit_truck_id').value = loan.truck_id || '';
    document.getElementById('edit_loan_amount').value = loan.loan_amount || '';
    document.getElementById('edit_loan_purpose').value = loan.loan_purpose || '';
    // Set hidden signature values so existing signatures are preserved if user doesn't redraw
    document.getElementById('edit_borrower_signature').value = loan.borrower_signature || '';
    document.getElementById('edit_borrower_date').value = loan.borrower_date || '';
    document.getElementById('edit_guarantor_signature').value = loan.guarantor_signature || '';
    document.getElementById('edit_guarantor_date').value = loan.guarantor_date || '';
    // Draw existing signatures onto canvases (if present)
    try {
        if (editBorrowerPad) {
            editBorrowerPad.clear();
            var bs = loan.borrower_signature || '';
            if (bs) {
                var srcB = bs.startsWith('uploads/') ? ('../../../' + bs) : bs;
                if (srcB.startsWith('data:image') || srcB.indexOf('/') !== -1) {
                    editBorrowerPad.fromDataURL(srcB);
                }
            }
        }
    } catch (e) { /* noop */ }
    try {
        if (editGuarantorPad) {
            editGuarantorPad.clear();
            var gs = loan.guarantor_signature || '';
            if (gs) {
                var srcG = gs.startsWith('uploads/') ? ('../../../' + gs) : gs;
                if (srcG.startsWith('data:image') || srcG.indexOf('/') !== -1) {
                    editGuarantorPad.fromDataURL(srcG);
                }
            }
        }
    } catch (e) { /* noop */ }
}
function closeEditLoanModal() {
    document.getElementById('editLoanModal').style.display = 'none';
}
// Optional: Close modal on overlay click
window.addEventListener('click', function(e) {
    var modal = document.getElementById('editLoanModal');
    if (e.target === modal) closeEditLoanModal();
});

// Serialize edit signatures on submit
(function(){
    var editForm = document.getElementById('editLoanForm');
    if (!editForm) return;
    editForm.addEventListener('submit', function(e){
        var borrowerHidden = document.getElementById('edit_borrower_signature');
        if (editBorrowerPad && !editBorrowerPad.isEmpty()) {
            borrowerHidden.value = editBorrowerPad.toDataURL('image/png');
        }
        if (!borrowerHidden.value) {
            alert('Please provide borrower\'s digital signature.');
            e.preventDefault();
            return false;
        }
        var guarantorHidden = document.getElementById('edit_guarantor_signature');
        if (editGuarantorPad && !editGuarantorPad.isEmpty()) {
            guarantorHidden.value = editGuarantorPad.toDataURL('image/png');
        }
        return true;
    });
})();
</script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> 

