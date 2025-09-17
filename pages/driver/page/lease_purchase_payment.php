<?php
session_start();
require_once '../../../config/db_connect.php';
require_once '../includes/page-template.php';

// Only show contracts for the logged-in driver
$contracts = [];
if (isset($_SESSION['driver_id'])) {
    $driver_id = $_SESSION['driver_id'];
    $stmt = $conn->prepare("SELECT lp.*, u.name as driver_name FROM tbllease_purchases lp LEFT JOIN tbluser u ON lp.driver_id = u.id WHERE lp.driver_id = ? ORDER BY lp.created_at DESC");
    $stmt->execute([$driver_id]);
    $contracts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Calculate remaining balance for each contract and get payment breakdown
    foreach ($contracts as &$contract) {
        $stmt2 = $conn->prepare("SELECT COALESCE(SUM(amount), 0) FROM tbllease_purchase_payments WHERE lease_id = ? AND status = 'Confirmed'");
        $stmt2->execute([$contract['id']]);
        $total_paid = $stmt2->fetchColumn();
        $contract['remaining_balance'] = $contract['contract_amount'] - $total_paid;
        
        // Get payment breakdown for this contract
        $stmt3 = $conn->prepare("
            SELECT payment_date, amount, description, created_at 
            FROM tbllease_purchase_payments 
            WHERE lease_id = ? AND status = 'Confirmed' 
            ORDER BY payment_date ASC, created_at ASC
        ");
        $stmt3->execute([$contract['id']]);
        $contract['payment_breakdown'] = $stmt3->fetchAll(PDO::FETCH_ASSOC);
    }
    unset($contract);
}

// Prepare table data
$table_headers = [
    'contract_number' => 'Contract #',
    'vehicle' => 'Vehicle',
    'contract_amount' => 'Contract Amount',
    'contract_start_date' => 'Start Date',
    'contract_end_date' => 'End Date',
    'remaining_balance' => 'Remaining Balance',
    'status' => 'Status',
];
$table_data = [];
foreach ($contracts as $c) {
    $table_data[] = [
        'id' => $c['id'], // Add ID for action button
        'contract_number' => $c['contract_number'],
        'vehicle' => $c['make'] . ' ' . $c['model'] . '<br><span style="font-size:0.9em;color:#a0aec0;">VIN: ' . htmlspecialchars($c['vin_number']) . '</span>',
        'contract_amount' => '$' . number_format($c['contract_amount'], 2),
        'contract_start_date' => htmlspecialchars($c['contract_start_date']),
        'contract_end_date' => htmlspecialchars($c['contract_end_date']),
        'remaining_balance' => '<span style="color:#00f3ff;font-weight:bold;">$' . number_format($c['remaining_balance'], 2) . '</span>',
        'status' => '<span class="status-badge">' . htmlspecialchars($c['status']) . '</span>',
    ];
}
?>
<div class="page-container">
    <?php renderPageHeader('Lease Purchase Payment', 'View your lease purchase contracts'); ?>
    <?php
    if (!isset($_SESSION['driver_id'])) {
        echo '<div class="no-data-message"><i class="fas fa-info-circle"></i> You must be logged in as a driver to view your lease purchase contracts.</div>';
    } else {
        $driver_name = $contracts[0]['driver_name'] ?? '';
        if (empty($contracts)) {
            renderCard('Lease Purchases', '<div class="no-data-message"><i class="fas fa-info-circle"></i> No lease purchase contracts found for your account.</div>', 'file-invoice-dollar');
        } else {
            ob_start();
            echo '<div class="contracts-grid">';
            foreach ($contracts as $contract) {
                $total_paid = array_sum(array_column($contract['payment_breakdown'], 'amount'));
                $remaining_balance = $contract['contract_amount'] - $total_paid;
                
                echo '<div class="contract-card">';
                echo '<div class="contract-header">';
                echo '<h3>' . htmlspecialchars($contract['contract_number']) . '</h3>';
                echo '<span class="status-badge">' . htmlspecialchars($contract['status']) . '</span>';
                echo '</div>';
                
                echo '<div class="contract-details">';
                echo '<div class="detail-row">';
                echo '<span class="label">Vehicle:</span>';
                echo '<span class="value">' . htmlspecialchars($contract['make'] . ' ' . $contract['model']) . '</span>';
                echo '</div>';
                
                echo '<div class="detail-row">';
                echo '<span class="label">VIN:</span>';
                echo '<span class="value">' . htmlspecialchars($contract['vin_number']) . '</span>';
                echo '</div>';
                
                echo '<div class="detail-row">';
                echo '<span class="label">Contract Amount:</span>';
                echo '<span class="value amount">$' . number_format($contract['contract_amount'], 2) . '</span>';
                echo '</div>';
                
                echo '<div class="detail-row">';
                echo '<span class="label">Total Paid:</span>';
                echo '<span class="value paid">$' . number_format($total_paid, 2) . '</span>';
                echo '</div>';
                
                echo '<div class="detail-row">';
                echo '<span class="label">Remaining:</span>';
                echo '<span class="value remaining">$' . number_format($remaining_balance, 2) . '</span>';
                echo '</div>';
                
                echo '<div class="detail-row">';
                echo '<span class="label">Dates:</span>';
                echo '<span class="value">' . htmlspecialchars($contract['contract_start_date']) . ' to ' . htmlspecialchars($contract['contract_end_date']) . '</span>';
                echo '</div>';
                echo '</div>';
                
                echo '<div class="contract-actions">';
                renderActionButton('View Payment Details', 'eye', '#', 'viewPaymentDetails(' . $contract['id'] . ')');
                echo '</div>';
                echo '</div>';
            }
            echo '</div>';
            $contracts_html = ob_get_clean();
            renderCard('Lease Purchases', $contracts_html, 'file-invoice-dollar');
        }
    }
    ?>
</div>

<!-- Payment Details Modal -->
<div id="paymentModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle">Payment Details</h2>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <div class="modal-body" id="modalBody">
            <!-- Content will be loaded here -->
        </div>
    </div>
</div>

<!-- Contract data for JavaScript -->
<script>
const contractData = <?php echo json_encode($contracts); ?>;

function viewPaymentDetails(contractId) {
    const contract = contractData.find(c => c.id == contractId);
    if (!contract) {
        alert('Contract not found');
        return;
    }
    
    const totalPaid = contract.payment_breakdown.reduce((sum, payment) => sum + parseFloat(payment.amount), 0);
    const remainingBalance = contract.contract_amount - totalPaid;
    
    let modalContent = `
        <div class="payment-summary">
            <h3>Contract Summary</h3>
            <div class="summary-table">
                <table>
                    <tbody>
                        <tr>
                            <td><strong>Contract Amount:</strong></td>
                            <td class="amount">$${parseFloat(contract.contract_amount).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                        </tr>
                        <tr>
                            <td><strong>Total Paid:</strong></td>
                            <td class="amount">$${totalPaid.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                        </tr>
                        <tr>
                            <td><strong>Remaining Balance:</strong></td>
                            <td class="amount">$${remainingBalance.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    `;
    
    if (contract.payment_breakdown.length > 0) {
        modalContent += `
            <div class="payment-breakdown">
                <h3>Payment Breakdown</h3>
                <div class="breakdown-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Payment Date</th>
                                <th>Amount</th>
                                <th>Description</th>
                                <th>Recorded On</th>
                            </tr>
                        </thead>
                        <tbody>
        `;
        
        contract.payment_breakdown.forEach(payment => {
            const paymentDate = new Date(payment.payment_date).toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric'});
            const recordedDate = new Date(payment.created_at).toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric'}) + 
                               ' ' + new Date(payment.created_at).toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit'});
            
            modalContent += `
                <tr>
                    <td>${paymentDate}</td>
                    <td class="amount">$${parseFloat(payment.amount).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                    <td>${payment.description || 'No description'}</td>
                    <td class="recorded-date">${recordedDate}</td>
                </tr>
            `;
        });
        
        modalContent += `
                        </tbody>
                        <tfoot>
                            <tr>
                                <td><strong>Total</strong></td>
                                <td class="total-amount"><strong>$${totalPaid.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></td>
                                <td><strong>${contract.payment_breakdown.length} payment${contract.payment_breakdown.length !== 1 ? 's' : ''}</strong></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        `;
    } else {
        modalContent += `
            <div class="no-payments">
                <p>No payments have been made on this contract yet.</p>
            </div>
        `;
    }
    
    document.getElementById('modalTitle').textContent = `Payment Details - ${contract.contract_number}`;
    document.getElementById('modalBody').innerHTML = modalContent;
    document.getElementById('paymentModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('paymentModal').style.display = 'none';
}

// Close modal when clicking outside of it
window.onclick = function(event) {
    const modal = document.getElementById('paymentModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>
<style>
.status-badge {
    padding: 0.3em 0.8em;
    border-radius: 8px;
    font-size: 0.9em;
    font-weight: 600;
    background: #ffe066;
    color: #856404;
    display: inline-block;
}
.data-table td, .data-table th { vertical-align: middle; }

.neon-select {
    width: 100%;
    padding: 0.85rem 2.5rem 0.85rem 1rem;
    font-size: 1.1rem;
    border-radius: 12px;
    border: 2px solid var(--neon-primary, #00f3ff);
    background: #181830;
    color: #fff;
    box-shadow: 0 2px 12px 0 rgba(0,243,255,0.08);
    outline: none;
    transition: border 0.2s, box-shadow 0.2s;
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    position: relative;
    background-image: url('data:image/svg+xml;utf8,<svg fill="%2300f3ff" height="20" viewBox="0 0 20 20" width="20" xmlns="http://www.w3.org/2000/svg"><path d="M7.293 7.293a1 1 0 011.414 0L10 8.586l1.293-1.293a1 1 0 111.414 1.414l-2 2a1 1 0 01-1.414 0l-2-2a1 1 0 010-1.414z"/></svg>');
    background-repeat: no-repeat;
    background-position: right 1rem center;
    background-size: 1.2rem;
}
.neon-select:focus {
    border-color: var(--neon-secondary, #9d00ff);
    box-shadow: 0 0 0 2px var(--neon-primary, #00f3ff), 0 2px 12px 0 rgba(0,243,255,0.12);
}
.neon-select option {
    background: #232946;
    color: #fff;
}



/* Modal Styles */
.modal {
    position: fixed;
    z-index: 10000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(5px);
}

.modal-content {
    background: var(--card-bg, rgba(16, 16, 40, 0.95));
    margin: 5% auto;
    padding: 0;
    border-radius: 16px;
    width: 90%;
    max-width: 800px;
    max-height: 80vh;
    overflow-y: auto;
    border: 1px solid var(--glass-border, rgba(255, 255, 255, 0.1));
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem 2rem;
    border-bottom: 1px solid var(--border-color, rgba(255, 255, 255, 0.1));
    background: var(--glass-bg, rgba(255, 255, 255, 0.05));
}

.modal-header h2 {
    color: var(--text-color, #fff);
    margin: 0;
    font-size: 1.5rem;
    font-weight: 600;
}

.close {
    color: var(--text-muted, #a0aec0);
    font-size: 2rem;
    font-weight: bold;
    cursor: pointer;
    transition: color 0.3s ease;
}

.close:hover {
    color: var(--text-color, #fff);
}

.modal-body {
    padding: 2rem;
    color: var(--text-color, #fff);
}

/* Payment Summary Styles */
.payment-summary {
    margin-bottom: 2rem;
}

.payment-summary h3 {
    color: var(--text-color, #fff);
    font-size: 1.3rem;
    margin-bottom: 1rem;
    font-weight: 600;
}

.summary-table {
    background: var(--glass-bg, rgba(255, 255, 255, 0.05));
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid var(--glass-border, rgba(255, 255, 255, 0.1));
    margin-bottom: 2rem;
}

.summary-table table {
    width: 100%;
    border-collapse: collapse;
}

.summary-table td {
    padding: 1rem;
    border-bottom: 1px solid var(--border-color, rgba(255, 255, 255, 0.1));
    color: var(--text-color, #fff);
}

.summary-table td:first-child {
    font-weight: 600;
    color: var(--text-muted, #a0aec0);
    width: 40%;
}

.summary-table .amount {
    color: var(--neon-primary, #00f3ff);
    font-weight: 700;
    font-size: 1.1rem;
}

/* Payment Breakdown Styles */
.payment-breakdown h3 {
    color: var(--text-color, #fff);
    font-size: 1.3rem;
    margin-bottom: 1rem;
    font-weight: 600;
}

.breakdown-table {
    background: var(--glass-bg, rgba(255, 255, 255, 0.05));
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid var(--glass-border, rgba(255, 255, 255, 0.1));
}

.breakdown-table table {
    width: 100%;
    border-collapse: collapse;
}

.breakdown-table th {
    background: var(--glass-bg, rgba(255, 255, 255, 0.1));
    color: var(--text-color, #fff);
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.breakdown-table td {
    padding: 1rem;
    border-bottom: 1px solid var(--border-color, rgba(255, 255, 255, 0.1));
    color: var(--text-color, #fff);
}

.breakdown-table tr:hover {
    background: rgba(255, 255, 255, 0.05);
}

.breakdown-table .amount {
    color: #48bb78;
    font-weight: 600;
}

.breakdown-table .total-amount {
    color: var(--neon-primary, #00f3ff);
    font-weight: 700;
}

.breakdown-table .recorded-date {
    color: var(--text-muted, #a0aec0);
    font-size: 0.85rem;
}

.breakdown-table tfoot {
    background: var(--glass-bg, rgba(255, 255, 255, 0.1));
}

.breakdown-table tfoot td {
    font-weight: 600;
    color: var(--text-color, #fff);
}

/* No Payments Message */
.no-payments {
    text-align: center;
    padding: 2rem;
    color: var(--text-muted, #a0aec0);
}

.no-payments p {
    font-size: 1.1rem;
    margin: 0;
}

/* Contract Cards Styles */
.contracts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.contract-card {
    background: var(--card-bg, rgba(16, 16, 40, 0.6));
    border: 1px solid var(--glass-border, rgba(255, 255, 255, 0.1));
    border-radius: 16px;
    padding: 1.5rem;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.contract-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, rgba(0, 243, 255, 0.1), rgba(157, 0, 255, 0.1));
    opacity: 0;
    transition: opacity 0.3s ease;
    z-index: -1;
}

.contract-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0, 243, 255, 0.1);
}

.contract-card:hover::before {
    opacity: 1;
}

.contract-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--border-color, rgba(255, 255, 255, 0.1));
}

.contract-header h3 {
    color: var(--text-color, #fff);
    font-size: 1.3rem;
    font-weight: 600;
    margin: 0;
}

.contract-details {
    margin-bottom: 1.5rem;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-row .label {
    color: var(--text-muted, #a0aec0);
    font-weight: 500;
    font-size: 0.9rem;
}

.detail-row .value {
    color: var(--text-color, #fff);
    font-weight: 600;
    text-align: right;
}

.detail-row .value.amount {
    color: #fbbf24;
    font-weight: 700;
}

.detail-row .value.paid {
    color: #48bb78;
    font-weight: 700;
}

.detail-row .value.remaining {
    color: var(--neon-primary, #00f3ff);
    font-weight: 700;
}

.contract-actions {
    display: flex;
    justify-content: center;
    padding-top: 1rem;
    border-top: 1px solid var(--border-color, rgba(255, 255, 255, 0.1));
}

/* Responsive Design */
@media (max-width: 768px) {
    .contracts-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .contract-card {
        padding: 1rem;
    }
    
    .contract-header h3 {
        font-size: 1.1rem;
    }
    
    .detail-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.25rem;
    }
    
    .detail-row .value {
        text-align: left;
    }
    
    .modal-content {
        width: 95%;
        margin: 10% auto;
    }
    
    .modal-header {
        padding: 1rem 1.5rem;
    }
    
    .modal-body {
        padding: 1.5rem;
    }
    
    .breakdown-table {
        overflow-x: auto;
    }
    
    .breakdown-table table {
        min-width: 600px;
    }
}
</style> 

