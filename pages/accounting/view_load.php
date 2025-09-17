<?php
require_once '../../config/db_connect.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo '<p>Invalid load ID.</p>';
    echo '<a href="loads.php" class="btn btn-primary">Back</a>';
    exit();
}

$id = (int)$_GET['id'];
$stmt = $conn->prepare("SELECT l.*, u.name as driver_name FROM tblloads l LEFT JOIN tbluser u ON l.driver_id = u.id WHERE l.id = ?");
$stmt->execute([$id]);
$load = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$load) {
    echo '<p>Load not found.</p>';
    echo '<a href="loads.php" class="btn btn-primary">Back</a>';
    exit();
}

// Fetch load history (support both admin and user as performed_by)
$history_stmt = $conn->prepare("SELECT lh.*, 
    CASE 
        WHEN lh.performed_by_type = 'admin' THEN a.name 
        WHEN lh.performed_by_type = 'user' THEN u.name 
        ELSE NULL 
    END as performed_by_name
FROM tblload_history lh
LEFT JOIN tbladmin a ON lh.performed_by_type = 'admin' AND lh.performed_by = a.id
LEFT JOIN tbluser u ON lh.performed_by_type = 'user' AND lh.performed_by = u.id
WHERE lh.load_id = ?
ORDER BY lh.performed_at DESC");
$history_stmt->execute([$id]);
$history = $history_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch confirmed_by_name using the same logic as loads.php
$confirmed_by_name = null;
if ($load['confirmed_by']) {
    $stmt = $conn->prepare("SELECT COALESCE(a.name, u.name) as confirmed_by_name
        FROM tblloads l
        LEFT JOIN tbladmin a ON l.confirmed_by = a.id
        LEFT JOIN tbluser u ON l.confirmed_by = u.id
        WHERE l.id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $confirmed_by_name = $row ? $row['confirmed_by_name'] : null;
}

include 'includes/header.php';
?>
<style>
    .report-card {
        background: linear-gradient(135deg, #f0f4ff 0%, #f9fafb 100%);
        border-radius: 1.5rem;
        box-shadow: 0 8px 32px 0 rgba(34, 41, 47, 0.12);
        padding: 0;
        margin-top: 2.5rem;
        max-width: 820px;
        position: relative;
        overflow: hidden;
    }

    .report-header {
        background: linear-gradient(90deg, #3B82F6 0%, #6366F1 100%);
        color: #fff;
        padding: 2rem 2.5rem 1.5rem 2.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
    }

    .report-header .icon {
        font-size: 2.5rem;
        margin-right: 1.2rem;
        opacity: 0.9;
    }

    .report-header .main-title {
        font-size: 2.2rem;
        font-weight: 800;
        letter-spacing: 1px;
        display: flex;
        align-items: center;
    }

    .report-header .status-badge {
        font-size: 1.1rem;
        font-weight: 700;
        padding: 0.4rem 1.5rem;
        border-radius: 9999px;
        background: #fbbf24;
        color: #92400e;
        box-shadow: 0 2px 8px 0 rgba(251, 191, 36, 0.12);
        margin-left: 1.5rem;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
    }

    .report-header .status-badge.Confirmed {
        background: #34d399;
        color: #065f46;
    }

    .report-header .status-badge.Processed {
        background: #818cf8;
        color: #312e81;
    }

    .report-watermark {
        position: absolute;
        right: 2rem;
        top: 1.2rem;
        font-size: 6rem;
        color: #fff;
        opacity: 0.08;
        pointer-events: none;
        z-index: 0;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: rgba(59, 130, 246, 0.07);
        padding: 1.2rem 2.5rem;
        border-bottom: 1px solid #e5e7eb;
        font-size: 1.1rem;
        font-weight: 600;
        color: #374151;
    }

    .summary-row .summary-label {
        color: #6b7280;
        font-weight: 500;
        margin-right: 0.5rem;
    }

    .section-divider {
        border: none;
        border-top: 2px dashed #e5e7eb;
        margin: 2rem 0 1.5rem 0;
    }

    .details-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.2rem 2rem;
        padding: 0 2.5rem;
        margin-bottom: 1.5rem;
    }

    .details-label {
        font-weight: 500;
        color: #6b7280;
        margin-bottom: 0.25rem;
    }

    .details-value {
        color: #1f2937;
        font-weight: 600;
        word-break: break-word;
        font-size: 1.08rem;
    }

    .details-section-title {
        font-size: 1.15rem;
        font-weight: 700;
        color: #3B82F6;
        margin: 1.5rem 0 0.5rem 0;
        grid-column: 1 / -1;
        letter-spacing: 0.5px;
    }

    .details-notes {
        background: #f3f4f6;
        border-radius: 0.5rem;
        padding: 1.2rem;
        color: #374151;
        font-size: 1.05rem;
        margin-bottom: 1.5rem;
        margin-left: 2.5rem;
        margin-right: 2.5rem;
    }

    .report-actions {
        display: flex;
        justify-content: flex-end;
        gap: 1rem;
        padding: 0 2.5rem 2rem 2.5rem;
    }

    .print-btn {
        background: linear-gradient(90deg, #6366F1 0%, #3B82F6 100%);
        color: #fff;
        padding: 0.7rem 2rem;
        border-radius: 0.5rem;
        font-weight: 700;
        font-size: 1rem;
        border: none;
        cursor: pointer;
        box-shadow: 0 2px 8px 0 rgba(99, 102, 241, 0.10);
        transition: background 0.2s;
    }

    .print-btn:hover {
        background: linear-gradient(90deg, #3B82F6 0%, #6366F1 100%);
    }

    .back-btn {
        background: #fff;
        color: #3B82F6;
        border: 2px solid #3B82F6;
        padding: 0.7rem 2rem;
        border-radius: 0.5rem;
        font-weight: 700;
        font-size: 1rem;
        transition: background 0.2s, color 0.2s;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .back-btn:hover {
        background: #3B82F6;
        color: #fff;
    }

    @media (max-width: 700px) {
        .report-card {
            padding: 0;
        }

        .report-header,
        .summary-row,
        .details-grid,
        .report-actions {
            padding-left: 1rem;
            padding-right: 1rem;
        }

        .details-notes {
            margin-left: 1rem;
            margin-right: 1rem;
        }
    }

    @media (max-width: 600px) {
        .details-grid {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .report-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }

        .summary-row {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
    }
</style>
<div class="report-card mx-auto">
    <div class="report-header">
        <div class="main-title"><span class="icon"><i class="fas fa-truck"></i></span>Load Report</div>
        <span class="status-badge <?php echo htmlspecialchars($load['status']); ?>"><?php echo htmlspecialchars($load['status']); ?></span>
        <span class="report-watermark"><i class="fas fa-clipboard-list"></i></span>
    </div>
    <div class="summary-row">
        <div><span class="summary-label">Load #:</span> <?php echo htmlspecialchars($load['load_number']); ?></div>
        <div><span class="summary-label">Carrier:</span> <?php echo htmlspecialchars($load['carrier']); ?></div>
        <div><span class="summary-label">Driver:</span> <?php echo htmlspecialchars($load['driver_name']); ?></div>
        <div><span class="summary-label">Date:</span> <?php echo htmlspecialchars($load['load_date']); ?></div>
    </div>
    <hr class="section-divider">
    <div class="details-grid">
        <div>
            <div class="details-label">Company</div>
            <div class="details-value"><?php echo htmlspecialchars($load['company']); ?></div>
        </div>
        <div>
            <div class="details-label">Factoring Company</div>
            <div class="details-value"><?php echo htmlspecialchars($load['factoring_company']); ?></div>
        </div>
        <div>
            <div class="details-label">Shipper (Origin)</div>
            <div class="details-value"><?php echo htmlspecialchars($load['origin']); ?></div>
        </div>
        <div>
            <div class="details-label">Receiver (Destination)</div>
            <div class="details-value"><?php echo htmlspecialchars($load['destination']); ?></div>
        </div>
        <div>
            <div class="details-label">Loaded Miles</div>
            <div class="details-value"><?php echo htmlspecialchars($load['loaded_miles']); ?></div>
        </div>
        <div>
            <div class="details-label">Deadhead Miles</div>
            <div class="details-value"><?php echo htmlspecialchars($load['deadhead_miles']); ?></div>
        </div>
        <div>
            <div class="details-label">Pickup Time</div>
            <div class="details-value"><?php echo htmlspecialchars($load['pickup_time']); ?></div>
        </div>
        <div>
            <div class="details-label">Drop Off Time</div>
            <div class="details-value"><?php echo htmlspecialchars($load['dropoff_time']); ?></div>
        </div>
        <div>
            <div class="details-label">Truck #</div>
            <div class="details-value"><?php echo htmlspecialchars($load['truck_number']); ?></div>
        </div>
        <div>
            <div class="details-label">Trailer #</div>
            <div class="details-value"><?php echo htmlspecialchars($load['trailer_number']); ?></div>
        </div>
        <div>
            <div class="details-label">Weight</div>
            <div class="details-value"><?php echo htmlspecialchars($load['weight']); ?></div>
        </div>
        <div>
            <div class="details-label">Rate Amount</div>
            <div class="details-value"><?php echo htmlspecialchars($load['rate_amount']); ?></div>
        </div>
        <div>
            <div class="details-label">Rate Per Mile</div>
            <div class="details-value"><?php echo htmlspecialchars($load['rate_per_mile']); ?></div>
        </div>
        <div>
            <div class="details-label">Created At</div>
            <div class="details-value"><?php echo htmlspecialchars($load['created_at']); ?></div>
        </div>
        <div>
            <div class="details-label">Confirmed Date</div>
            <div class="details-value"><?php echo htmlspecialchars($load['confirmed_date']); ?></div>
        </div>
        <div>
            <div class="details-label">Confirmed By</div>
            <div class="details-value"><?php echo htmlspecialchars($confirmed_by_name ?: 'N/A'); ?></div>
        </div>
    </div>
    <div class="details-section-title">Notes</div>
    <div class="details-notes"><?php echo nl2br(htmlspecialchars($load['notes'])); ?></div>

    <!-- Load History Section -->
    <?php if (!empty($history)): ?>
        <div class="details-section-title">Load History</div>
        <div style="padding: 0 2.5rem 1.5rem 2.5rem;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Action</th>
                            <th>Performed By</th>
                            <th>Changes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $entry): ?>
                            <tr>
                                <td><?php echo date('M d, Y H:i', strtotime($entry['performed_at'])); ?></td>
                                <td><?php echo htmlspecialchars($entry['action']); ?></td>
                                <td><?php echo htmlspecialchars($entry['performed_by_name'] ?: 'N/A'); ?></td>
                                <td>
                                    <?php
                                    $changes = json_decode($entry['changes'], true);
                                    if (is_array($changes)) {
                                        foreach ($changes as $key => $value) {
                                            echo "<strong>" . htmlspecialchars($key) . ":</strong> " . htmlspecialchars($value) . "<br>";
                                        }
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div class="report-actions">
        <button class="print-btn" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
        <a href="loads.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
</div>
<?php include 'includes/footer.php'; ?>