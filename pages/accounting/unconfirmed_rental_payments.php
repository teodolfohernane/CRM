<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Authentication check - must be before any output
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    header("Location: ../sign-in.php");
    exit();
}

include 'includes/header.php';
?>

<!-- Unconfirmed Rental Payments Page Header -->
<div class="mb-8">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold theme-text">Unconfirmed Rental Payments</h1>
            <p class="text-gray-600">Review and manage pending rental payments that require confirmation.</p>
        </div>
        <a href="truck-rentals.php" class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Truck Rentals</span>
        </a>
    </div>
</div>

<!-- Success/Error Message -->
<div id="payment-message" style="display:none;padding:10px;border-radius:6px;margin-bottom:20px;"></div>

<!-- Unconfirmed Payments Table -->
<div class="theme-card rounded-xl shadow-lg p-6">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold theme-text">Pending Payments</h2>
        <button id="refreshPayments" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-sync-alt"></i>
            <span>Refresh</span>
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment ID</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Truck #</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">VIN #</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Date</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Settlement Date</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Notes</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody id="unconfirmedPaymentsTable" class="divide-y divide-gray-200 theme-text">
                <!-- Payments will be loaded here -->
            </tbody>
        </table>
    </div>

    <div id="noUnconfirmedPayments" class="text-center py-12 text-gray-500 hidden">
        <i class="fas fa-check-circle text-4xl mb-4 text-green-500"></i>
        <h3 class="text-lg font-medium mb-2">No Unconfirmed Payments</h3>
        <p class="text-gray-400">All rental payments have been confirmed.</p>
    </div>

    <div id="loadingPayments" class="text-center py-12 text-gray-500">
        <i class="fas fa-spinner fa-spin text-2xl mb-4"></i>
        <p>Loading payments...</p>
    </div>
</div>

<script>
    // Load unconfirmed payments on page load
    document.addEventListener('DOMContentLoaded', function() {
        loadUnconfirmedPayments();
    });

    // Handle refresh button
    document.getElementById('refreshPayments').addEventListener('click', function() {
        loadUnconfirmedPayments();
    });

    // Load unconfirmed payments
    function loadUnconfirmedPayments() {
        const tableBody = document.getElementById('unconfirmedPaymentsTable');
        const noPaymentsDiv = document.getElementById('noUnconfirmedPayments');
        const loadingDiv = document.getElementById('loadingPayments');

        // Show loading
        loadingDiv.classList.remove('hidden');
        tableBody.innerHTML = '';
        noPaymentsDiv.classList.add('hidden');

        fetch('../../ajax/get_unconfirmed_rental_payments.php')
            .then(response => response.json())
            .then(data => {
                loadingDiv.classList.add('hidden');

                if (data.status === 'success') {
                    if (data.payments.length === 0) {
                        noPaymentsDiv.classList.remove('hidden');
                    } else {
                        tableBody.innerHTML = data.payments.map(payment => `
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    PAY-${String(payment.id).padStart(4, '0')}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    ${payment.driver_name}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    ${payment.truck_number}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    ${payment.vin_number}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-green-600">
                                    $${parseFloat(payment.amount).toFixed(2)}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    ${payment.payment_date}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    ${payment.settlement_week}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    ${payment.notes || '-'}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    ${new Date(payment.created_at).toLocaleDateString()}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                    <button onclick="confirmPayment(${payment.id})" class="text-green-600 hover:text-green-900">
                                        <i class="fas fa-check"></i> Confirm
                                    </button>
                                    <button onclick="deletePayment(${payment.id})" class="text-red-600 hover:text-red-900">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>
                        `).join('');
                    }
                } else {
                    tableBody.innerHTML = '<tr><td colspan="10" class="px-6 py-4 text-center text-red-500">Error loading payments: ' + (data.message || 'Unknown error') + '</td></tr>';
                }
            })
            .catch(() => {
                loadingDiv.classList.add('hidden');
                tableBody.innerHTML = '<tr><td colspan="10" class="px-6 py-4 text-center text-red-500">Network error. Please try again.</td></tr>';
            });
    }

    // Confirm payment
    function confirmPayment(paymentId) {
        if (confirm('Are you sure you want to confirm this payment?')) {
            fetch('../../ajax/confirm_rental_payment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        payment_id: paymentId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    const msgDiv = document.getElementById('payment-message');
                    if (data.status === 'success') {
                        msgDiv.textContent = 'Payment confirmed successfully!';
                        msgDiv.style.display = 'block';
                        msgDiv.style.background = '#d1fae5';
                        msgDiv.style.color = '#065f46';
                        loadUnconfirmedPayments(); // Reload the table
                    } else {
                        msgDiv.textContent = 'Error: ' + (data.message || 'Could not confirm payment.');
                        msgDiv.style.display = 'block';
                        msgDiv.style.background = '#fee2e2';
                        msgDiv.style.color = '#991b1b';
                    }
                    setTimeout(() => {
                        msgDiv.style.display = 'none';
                    }, 3500);
                })
                .catch(() => {
                    const msgDiv = document.getElementById('payment-message');
                    msgDiv.textContent = 'Network error. Please try again.';
                    msgDiv.style.display = 'block';
                    msgDiv.style.background = '#fee2e2';
                    msgDiv.style.color = '#991b1b';
                    setTimeout(() => {
                        msgDiv.style.display = 'none';
                    }, 3500);
                });
        }
    }

    // Delete payment
    function deletePayment(paymentId) {
        if (confirm('Are you sure you want to delete this payment? This action cannot be undone.')) {
            fetch('../../ajax/delete_rental_payment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        payment_id: paymentId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    const msgDiv = document.getElementById('payment-message');
                    if (data.status === 'success') {
                        msgDiv.textContent = 'Payment deleted successfully!';
                        msgDiv.style.display = 'block';
                        msgDiv.style.background = '#d1fae5';
                        msgDiv.style.color = '#065f46';
                        loadUnconfirmedPayments(); // Reload the table
                    } else {
                        msgDiv.textContent = 'Error: ' + (data.message || 'Could not delete payment.');
                        msgDiv.style.display = 'block';
                        msgDiv.style.background = '#fee2e2';
                        msgDiv.style.color = '#991b1b';
                    }
                    setTimeout(() => {
                        msgDiv.style.display = 'none';
                    }, 3500);
                })
                .catch(() => {
                    const msgDiv = document.getElementById('payment-message');
                    msgDiv.textContent = 'Network error. Please try again.';
                    msgDiv.style.display = 'block';
                    msgDiv.style.background = '#fee2e2';
                    msgDiv.style.color = '#991b1b';
                    setTimeout(() => {
                        msgDiv.style.display = 'none';
                    }, 3500);
                });
        }
    }
</script>

<?php include 'includes/footer.php'; ?>