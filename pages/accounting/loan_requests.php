<?php include 'includes/header.php'; ?>
<?php
require_once '../../config/db_connect.php';
// Optionally, require accounting/admin login here

// Fetch all loan requests with driver info and loan details
$stmt = $conn->prepare("SELECT lr.*, u.name as driver_name, l.payback_amount, l.repayment_due_date, l.interest_rate, l.terms, l.weekly_payment, l.first_payment_date, l.collateral FROM tblloan_requests lr LEFT JOIN tbluser u ON lr.driver_id = u.id LEFT JOIN tblloans l ON l.loan_number = CONCAT('REQ-', lr.id) ORDER BY lr.created_at DESC");
$stmt->execute();
$loan_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="mb-8">
    <h1 class="text-2xl font-bold theme-text flex items-center gap-2">
        <i class="fas fa-hand-holding-usd"></i> Loan Requests
    </h1>
</div>

<div class="theme-card rounded-xl shadow-lg p-6">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date/Time</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Purpose</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($loan_requests)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-gray-400 py-8">No loan requests found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($loan_requests as $req): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700"><?= htmlspecialchars($req['created_at']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700"><?= htmlspecialchars($req['driver_name']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600 font-semibold">$<?= number_format($req['loan_amount'], 2) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700"><?= htmlspecialchars($req['loan_purpose']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold
                                    <?php
                                        $status = strtolower($req['status']);
                                        if ($status === 'pending') echo 'bg-yellow-100 text-yellow-800';
                                        elseif ($status === 'approved') echo 'bg-green-100 text-green-800';
                                        elseif ($status === 'rejected') echo 'bg-red-100 text-red-800';
                                        else echo 'bg-gray-100 text-gray-800';
                                    ?>
                                ">
                                    <?= htmlspecialchars($req['status']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex flex-row gap-2">
                                    <button class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-2 view-btn" data-loan='<?= htmlspecialchars(json_encode($req), ENT_QUOTES, 'UTF-8') ?>'>
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                    <?php if (strtolower($req['status']) === 'pending'): ?>
                                        <button class="bg-green-500 text-white px-3 py-2 rounded-lg text-xs font-semibold approve-btn flex items-center gap-1" data-id="<?= $req['id'] ?>" data-loan='<?= htmlspecialchars(json_encode($req), ENT_QUOTES, 'UTF-8') ?>'>
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                        <button class="bg-red-500 text-white px-3 py-2 rounded-lg text-xs font-semibold reject-btn flex items-center gap-1" data-id="<?= $req['id'] ?>">
                                            <i class="fas fa-times"></i> Reject
                                        </button>
                                    <?php elseif (strtolower($req['status']) === 'approved'): ?>
                                        <a class="bg-purple-500 hover:bg-purple-600 text-white px-3 py-2 rounded-lg text-xs font-semibold flex items-center gap-1" href="loan_agreement.php?id=<?= (int)$req['id'] ?>" target="_blank">
                                            <i class="fas fa-file-signature"></i> Agreement
                                        </a>
                                    <?php else: ?>
                                        <span class="text-gray-400 text-xs font-semibold capitalize"><?= htmlspecialchars($req['status']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<!-- Loan Details Modal -->
<div id="loanDetailsModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black bg-opacity-40 p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full p-8 relative animate-fade-in modal-container" style="min-width:340px; max-height:90vh;">
        <button class="absolute top-3 right-3 text-gray-400 hover:text-blue-500 text-2xl font-bold focus:outline-none z-10" onclick="closeLoanDetailsModal()">&times;</button>
        <h2 class="text-xl font-bold mb-4 text-blue-600 flex items-center gap-2"><i class="fas fa-hand-holding-usd"></i> Loan Request Details</h2>
        <div id="loanDetailsContent" class="space-y-3 text-gray-800 text-sm modal-content">
            <!-- Populated by JS -->
        </div>
    </div>
</div>

<style>
/* Invisible Scrollbar Styling */
.modal-container {
    overflow: hidden;
}

.modal-content {
    max-height: calc(90vh - 120px);
    overflow-y: auto;
    padding-right: 0;
}

.modal-content::-webkit-scrollbar {
    width: 0px;
    background: transparent;
}

.modal-content::-webkit-scrollbar-track {
    background: transparent;
}

.modal-content::-webkit-scrollbar-thumb {
    background: transparent;
}

.modal-content::-webkit-scrollbar-thumb:hover {
    background: transparent;
}

/* Firefox scrollbar */
.modal-content {
    scrollbar-width: none;
    -ms-overflow-style: none;
}

/* Ensure content doesn't get cut off */
.modal-content > *:last-child {
    margin-bottom: 0;
}
</style>

<!-- Loan Approval Modal -->
<div id="loanApprovalModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black bg-opacity-40 p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full p-8 relative animate-fade-in" style="min-width:400px;">
        <button class="absolute top-3 right-3 text-gray-400 hover:text-blue-500 text-2xl font-bold focus:outline-none" onclick="closeLoanApprovalModal()">&times;</button>
        <h2 class="text-xl font-bold mb-4 text-green-600 flex items-center gap-2"><i class="fas fa-check-circle"></i> Approve Loan Request</h2>
        
        <div class="mb-4 p-4 bg-blue-50 rounded-lg">
            <h3 class="font-semibold text-blue-800 mb-2">Loan Request Summary</h3>
            <div id="approvalSummary" class="text-sm text-blue-700">
                <!-- Populated by JS -->
            </div>
        </div>

        <form id="loanApprovalForm" class="space-y-4">
            <input type="hidden" id="approvalLoanId" name="loan_id">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="interest_rate" class="block text-sm font-medium text-gray-700 mb-1">Interest Rate (%)</label>
                    <input type="number" id="interest_rate" name="interest_rate" step="0.01" min="0" max="100" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>
                
                <div>
                    <label for="terms" class="block text-sm font-medium text-gray-700 mb-1">Terms (Weeks)</label>
                    <input type="number" id="terms" name="terms" min="1" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>
            </div>
            
            <div>
                <label for="first_payment_date" class="block text-sm font-medium text-gray-700 mb-1">First Payment Date</label>
                <input type="date" id="first_payment_date" name="first_payment_date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
            </div>
            
            <div>
                <label for="collateral" class="block text-sm font-medium text-gray-700 mb-1">Collateral (Optional)</label>
                <input type="text" id="collateral" name="collateral" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="e.g., Vehicle, Equipment, etc.">
            </div>

            <div class="bg-gray-50 p-4 rounded-lg">
                <h4 class="font-semibold text-gray-800 mb-2">Loan Summary</h4>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div>
                        <span class="text-gray-600">Total Interest:</span>
                        <div class="font-semibold text-blue-600" id="totalInterest">$0.00</div>
                    </div>
                    <div>
                        <span class="text-gray-600">Total Payable:</span>
                        <div class="font-semibold text-green-600" id="totalPayable">$0.00</div>
                    </div>
                    <div>
                        <span class="text-gray-600">Weekly Payment:</span>
                        <div class="font-semibold text-purple-600" id="weeklyPayment">$0.00</div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4">
                <button type="button" onclick="closeLoanApprovalModal()" class="px-4 py-2 text-gray-600 bg-gray-200 rounded-lg hover:bg-gray-300 transition-colors">
                    Cancel
                </button>
                <button type="submit" class="px-6 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors font-semibold">
                    <i class="fas fa-check mr-2"></i>Approve Loan
                </button>
            </div>
        </form>
    </div>
</div>
<style>
@keyframes fade-in { from { opacity: 0; transform: translateY(30px);} to { opacity: 1; transform: none;}}
.animate-fade-in { animation: fade-in 0.25s ease; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Set default first payment date to next week
    document.getElementById('first_payment_date').value = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
    
    // Calculate loan summary when form fields change
    function calculateLoanSummary() {
        const loanAmount = parseFloat(document.getElementById('approvalLoanId').getAttribute('data-amount')) || 0;
        const interestRate = parseFloat(document.getElementById('interest_rate').value) || 0;
        const terms = parseInt(document.getElementById('terms').value) || 0;
        
        const totalInterest = loanAmount * (interestRate / 100);
        const totalPayable = loanAmount + totalInterest;
        const weeklyPayment = terms > 0 ? totalPayable / terms : 0;
        
        document.getElementById('totalInterest').textContent = '$' + totalInterest.toFixed(2);
        document.getElementById('totalPayable').textContent = '$' + totalPayable.toFixed(2);
        document.getElementById('weeklyPayment').textContent = '$' + weeklyPayment.toFixed(2);
    }
    
    // Add event listeners for calculation
    document.getElementById('interest_rate').addEventListener('input', calculateLoanSummary);
    document.getElementById('terms').addEventListener('input', calculateLoanSummary);
    
    function updateLoanStatus(id, status, btn) {
        fetch('../../ajax/update_loan_request_status.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + encodeURIComponent(id) + '&status=' + encodeURIComponent(status)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Optionally, update the row or reload the page
                btn.closest('tr').querySelector('span.inline-block').textContent = status.charAt(0).toUpperCase() + status.slice(1);
                btn.closest('tr').querySelector('span.inline-block').className =
                    'inline-block px-3 py-1 rounded-full text-xs font-bold ' +
                    (status === 'approved' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800');
                // Rebuild action buttons to include Agreement link when approved
                var td = btn.closest('td');
                var tr = btn.closest('tr');
                var loanData = tr.querySelector('.view-btn').getAttribute('data-loan');
                var loan = {};
                try { loan = JSON.parse(loanData); } catch(e) {}
                td.innerHTML = '';
                var view = document.createElement('button');
                view.className = 'bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-2 view-btn';
                view.innerHTML = '<i class="fas fa-eye"></i> View';
                view.setAttribute('data-loan', loanData);
                td.appendChild(view);
                if (status === 'approved') {
                    var a = document.createElement('a');
                    a.className = 'bg-purple-500 hover:bg-purple-600 text-white px-3 py-2 rounded-lg text-xs font-semibold flex items-center gap-1';
                    a.target = '_blank';
                    a.rel = 'noopener';
                    a.href = 'loan_agreement.php?id=' + encodeURIComponent(loan.id || btn.getAttribute('data-id'));
                    a.innerHTML = '<i class="fas fa-file-signature"></i> Agreement';
                    td.appendChild(a);
                } else {
                    var span = document.createElement('span');
                    span.className = 'text-gray-400 text-xs font-semibold capitalize';
                    span.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                    td.appendChild(span);
                }
                // Re-bind the view button
                view.addEventListener('click', function(){
                    try { openLoanDetailsModal(loan); } catch(e) {}
                });
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(() => alert('AJAX error. Please try again.'));
    }
    
    document.querySelectorAll('.approve-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const loan = JSON.parse(this.getAttribute('data-loan'));
            openLoanApprovalModal(loan);
        });
    });
    
    document.querySelectorAll('.reject-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var id = this.getAttribute('data-id');
            if(confirm('Reject this loan request?')) {
                updateLoanStatus(id, 'rejected', this);
            }
        });
    });
    
    // Handle loan approval form submission
    document.getElementById('loanApprovalForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const loanId = formData.get('loan_id');
        
        // Add the approval data to the form
        formData.append('status', 'approved');
        formData.append('interest_rate', document.getElementById('interest_rate').value);
        formData.append('terms', document.getElementById('terms').value);
        formData.append('first_payment_date', document.getElementById('first_payment_date').value);
        formData.append('collateral', document.getElementById('collateral').value);
        
        fetch('../../ajax/update_loan_request_status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeLoanApprovalModal();
                // Reload the page to show updated status
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(() => alert('AJAX error. Please try again.'));
    });
});
function closeLoanDetailsModal() {
    document.getElementById('loanDetailsModal').classList.add('hidden');
    document.body.style.overflow = '';
}

function openLoanApprovalModal(loan) {
    // Populate the approval summary
    const summary = document.getElementById('approvalSummary');
    summary.innerHTML = `
        <div><strong>Driver:</strong> ${loan.driver_name || ''}</div>
        <div><strong>Amount:</strong> $${Number(loan.loan_amount).toFixed(2)}</div>
        <div><strong>Purpose:</strong> ${loan.loan_purpose || ''}</div>
    `;
    
    // Set the loan ID and amount for calculations
    document.getElementById('approvalLoanId').value = loan.id;
    document.getElementById('approvalLoanId').setAttribute('data-amount', loan.loan_amount);
    
    // Reset form fields
    document.getElementById('interest_rate').value = '';
    document.getElementById('terms').value = '';
    document.getElementById('collateral').value = '';
    
    // Show the modal
    document.getElementById('loanApprovalModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeLoanApprovalModal() {
    document.getElementById('loanApprovalModal').classList.add('hidden');
    document.body.style.overflow = '';
}
function resolveSignatureSrc(sig) {
	if (!sig) return '';
	if (/^uploads\//i.test(sig)) return '../../' + sig;
	return sig;
}
function getSignatureExtension(sig) {
	if (!sig) return 'png';
	var dataMatch = /^data:image\/([a-zA-Z0-9.+-]+);base64,/.exec(sig);
	if (dataMatch) return dataMatch[1].toLowerCase().replace('jpeg','jpg');
	var pathMatch = /\.([a-zA-Z0-9]+)(?:\?|#|$)/.exec(sig);
	if (pathMatch) return pathMatch[1].toLowerCase();
	return 'png';
}
function signatureBlock(sig, label, filenameBase) {
	if (!sig) {
		return `<div class='p-4 rounded-xl border border-gray-200 bg-gray-50'>
			<div class='text-xs font-semibold text-gray-600 mb-2'>${label}</div>
			<div class='text-gray-400 text-sm'>None</div>
		</div>`;
	}
	var src = resolveSignatureSrc(sig);
	var ext = getSignatureExtension(sig);
	var filename = (filenameBase || 'signature') + '.' + ext;
	return `<div class='p-4 rounded-xl border border-gray-200 bg-gray-50'>
		<div class='text-xs font-semibold text-gray-600 mb-2'>${label}</div>
		<div class='flex items-center gap-3'>
			<img src='${src}' alt='${label}' class='bg-white rounded-md shadow-sm border border-gray-200' style='max-width:260px;max-height:110px;object-fit:contain' />
		</div>
		<div class='mt-3 flex gap-2'>
			<a href='${src}' target='_blank' rel='noopener' class='px-3 py-1.5 rounded-md text-xs font-semibold bg-blue-50 text-blue-600 hover:bg-blue-100'>View</a>
			<a href='${src}' download='${filename}' class='px-3 py-1.5 rounded-md text-xs font-semibold bg-green-50 text-green-600 hover:bg-green-100'>Download</a>
		</div>
	</div>`;
}
function openLoanDetailsModal(loan) {
    // Build details HTML with improved readability
    let html = '';
    
    // Header with better styling
    html += `<div class="mb-6 pb-4 border-b-2 border-blue-200">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-xl font-bold text-gray-800 mb-1">Loan Request #${loan.id}</h3>
                <p class="text-sm text-gray-500">Submitted on ${loan.created_at || ''}</p>
            </div>
            <span class="px-3 py-2 text-sm font-semibold rounded-lg shadow-sm ${
                loan.status && loan.status.toLowerCase() === 'pending' ? 'bg-yellow-100 text-yellow-800 border border-yellow-300' :
                loan.status && loan.status.toLowerCase() === 'approved' ? 'bg-green-100 text-green-800 border border-green-300' :
                loan.status && loan.status.toLowerCase() === 'rejected' ? 'bg-red-100 text-red-800 border border-red-300' :
                'bg-gray-100 text-gray-800 border border-gray-300'
            }">${loan.status || 'Unknown'}</span>
        </div>
    </div>`;
    
    // Basic information with better layout
    html += `<div class="mb-6">
        <h4 class="text-lg font-semibold text-gray-700 mb-4 flex items-center gap-2">
            <i class="fas fa-user text-blue-500"></i> Basic Information
        </h4>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Driver Name</div>
                <div class="text-sm font-semibold text-gray-800">${loan.driver_name || 'N/A'}</div>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Company</div>
                <div class="text-sm font-semibold text-gray-800">${loan.company || 'N/A'}</div>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Email</div>
                <div class="text-sm font-semibold text-gray-800">${loan.email || 'N/A'}</div>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Mobile</div>
                <div class="text-sm font-semibold text-gray-800">${loan.mobile || 'N/A'}</div>
            </div>
        </div>
        <div class="mt-4 bg-gray-50 p-4 rounded-lg border border-gray-200">
            <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Address</div>
            <div class="text-sm font-semibold text-gray-800">${loan.address || 'N/A'}</div>
        </div>
    </div>`;
    
    // Loan details section
    html += `<div class="mb-6">
        <h4 class="text-lg font-semibold text-gray-700 mb-4 flex items-center gap-2">
            <i class="fas fa-hand-holding-usd text-green-500"></i> Loan Details
        </h4>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                <div class="text-xs font-medium text-green-600 uppercase tracking-wide mb-1">Loan Amount</div>
                <div class="text-xl font-bold text-green-700">$${Number(loan.loan_amount).toFixed(2)}</div>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Purpose</div>
                <div class="text-sm font-semibold text-gray-800">${loan.loan_purpose || 'N/A'}</div>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Truck ID / VIN</div>
                <div class="text-sm font-semibold text-gray-800">${loan.truck_id || 'N/A'}</div>
            </div>
        </div>
    </div>`;
    
    // Repayment details (if approved)
    if (loan.status && loan.status.toLowerCase() === 'approved' && loan.payback_amount) {
        html += `<div class="mb-6">
            <h4 class="text-lg font-semibold text-gray-700 mb-4 flex items-center gap-2">
                <i class="fas fa-calendar-check text-purple-500"></i> Approved Terms
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                    <div class="text-xs font-medium text-purple-600 uppercase tracking-wide mb-1">Repayment Amount</div>
                    <div class="text-xl font-bold text-purple-700">$${Number(loan.payback_amount).toFixed(2)}</div>
                </div>
                <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                    <div class="text-xs font-medium text-blue-600 uppercase tracking-wide mb-1">Weekly Payment</div>
                    <div class="text-xl font-bold text-blue-700">$${Number(loan.weekly_payment || 0).toFixed(2)}</div>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                    <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Interest Rate</div>
                    <div class="text-sm font-semibold text-gray-800">${loan.interest_rate || 0}%</div>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                    <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Terms</div>
                    <div class="text-sm font-semibold text-gray-800">${loan.terms || 0} weeks</div>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                    <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">First Payment Date</div>
                    <div class="text-sm font-semibold text-gray-800">${loan.first_payment_date || 'N/A'}</div>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                    <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Repayment Due Date</div>
                    <div class="text-sm font-semibold text-gray-800">${loan.repayment_due_date || 'N/A'}</div>
                </div>
            </div>`;
        
        if (loan.collateral) {
            html += `<div class="mt-4 bg-gray-50 p-4 rounded-lg border border-gray-200">
                <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Collateral</div>
                <div class="text-sm font-semibold text-gray-800">${loan.collateral}</div>
            </div>`;
        }
        
        html += `</div>`;
    } else {
        html += `<div class="mb-6">
            <h4 class="text-lg font-semibold text-gray-700 mb-4 flex items-center gap-2">
                <i class="fas fa-clock text-yellow-500"></i> Repayment Terms
            </h4>
            <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                <div class="flex items-center gap-2">
                    <i class="fas fa-info-circle text-yellow-600"></i>
                    <span class="text-sm font-medium text-yellow-800">Pending approval - Repayment terms will be set during approval process</span>
                </div>
            </div>
        </div>`;
    }
    
    // Signatures section
    html += `<div class="mb-4">
        <h4 class="text-lg font-semibold text-gray-700 mb-4 flex items-center gap-2">
            <i class="fas fa-signature text-indigo-500"></i> Signatures
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            ${signatureBlock(loan.borrower_signature, "Borrower's Signature", `borrower_signature_${loan.id || ''}`)}
            ${signatureBlock(loan.guarantor_signature, "Guarantor's Signature", `guarantor_signature_${loan.id || ''}`)}
        </div>
    </div>`;
    
    document.getElementById('loanDetailsContent').innerHTML = html;
    document.getElementById('loanDetailsModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
document.querySelectorAll('.view-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        const loan = JSON.parse(this.getAttribute('data-loan'));
        openLoanDetailsModal(loan);
    });
});
// Optional: Close modal on overlay click
document.getElementById('loanDetailsModal').addEventListener('click', function(e) {
    if (e.target === this) closeLoanDetailsModal();
});
</script> 