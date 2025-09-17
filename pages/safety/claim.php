<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once 'config/database.php';
// Allow access if user_type is 'safety' (tbluser) or 'admin' (tbladmin)
if (!isset($_SESSION['user_type']) || (
    $_SESSION['user_type'] !== 'safety' &&
    (
        $_SESSION['user_type'] !== 'admin' || !isset($_SESSION['admin_id'])
    )
)) {
    header("Location: ../sign-in.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Insurance Claims - Fleet Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/styles.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding-top: 20px;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        }

        .sidebar a {
            color: #fff;
            text-decoration: none;
            padding: 12px 20px;
            display: block;
            margin: 5px 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .sidebar a:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateX(5px);
        }

        .sidebar .active {
            background: rgba(255, 255, 255, 0.25);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .main-content {
            padding: 30px;
            background: #f8f9fa;
            min-height: 100vh;
        }

        .claim-card {
            transition: all 0.3s ease;
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .claim-card:hover {
            background: #f8f9fa;
            transform: translateX(5px);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            /* keep subtle shadow, not the large hover shadow */
        }

        .claim-card .card-body {
            padding: 1.5rem;
        }

        .status-pending {
            color: #ffc107;
        }

        .status-approved {
            color: #198754;
        }

        .status-rejected {
            color: #dc3545;
        }

        .status-processing {
            color: #0d6efd;
        }

        .tab-content {
            min-height: 400px;
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            margin-top: 20px;
        }

        .nav-tabs {
            border-bottom: 2px solid #e9ecef;
            margin-bottom: 0;
        }

        .nav-tabs .nav-link {
            border: none;
            border-radius: 8px 8px 0 0;
            padding: 12px 20px;
            font-weight: 500;
            color: #6c757d;
            transition: all 0.3s ease;
        }

        .nav-tabs .nav-link:hover {
            background: #f8f9fa;
            color: #495057;
        }

        .nav-tabs .nav-link.active {
            background: white;
            color: #0d6efd;
            border-bottom: 3px solid #0d6efd;
        }

        .claim-details-modal .modal-dialog {
            max-width: 900px;
        }

        .evidence-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .evidence-item {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 10px;
            text-align: center;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }

        .evidence-item:hover {
            background: #e9ecef;
            transform: scale(1.02);
        }

        .evidence-item img {
            max-width: 100%;
            height: auto;
            border-radius: 5px;
        }

        .timeline {
            position: relative;
            padding-left: 30px;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: linear-gradient(to bottom, #0d6efd, #e9ecef);
        }

        .timeline-item {
            position: relative;
            margin-bottom: 25px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #0d6efd;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -22px;
            top: 20px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #0d6efd;
            border: 3px solid white;
            box-shadow: 0 0 0 3px #0d6efd;
        }

        .evaluation-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 12px;
            padding: 25px;
            margin-top: 20px;
            border: 1px solid #dee2e6;
        }

        .damage-assessment {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .damage-item {
            background: white;
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #dee2e6;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .damage-item:hover {
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }

        .status-tracker {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin-top: 20px;
            padding: 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .status-step {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .status-step:hover {
            background: #f8f9fa;
        }

        .status-circle {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #e9ecef;
            color: #6c757d;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .status-step.completed .status-circle {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .status-step.active .status-circle {
            background: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
        }

        .status-label {
            font-weight: 600;
            color: #495057;
            font-size: 14px;
        }

        .status-step.completed .status-label {
            color: #28a745;
        }

        .status-step.active .status-label {
            color: #0d6efd;
        }

        .followup-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .checklist-item {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border: 1px solid #e9ecef;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .resolution-docs {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
            padding: 20px;
            margin-top: 15px;
            border: 1px solid #dee2e6;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-bottom: 1px solid #dee2e6;
            padding: 1.25rem 1.5rem;
        }

        .card-body {
            padding: 1.5rem;
        }

        .list-group-item {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }

        .list-group-item:hover {
            background: #f8f9fa;
            transform: translateX(5px);
        }

        .btn {
            border-radius: 8px;
            font-weight: 500;
            padding: 8px 16px;
            transition: all 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        .form-control,
        .form-select {
            border-radius: 8px;
            border: 1px solid #dee2e6;
            padding: 10px 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }

        .table {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .table thead th {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: none;
            font-weight: 600;
            color: #495057;
        }

        .badge {
            border-radius: 6px;
            font-weight: 500;
            padding: 6px 10px;
        }

        .modal-content {
            border: none;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .modal-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-bottom: 1px solid #dee2e6;
            border-radius: 12px 12px 0 0;
        }

        .form-check-input:checked {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }

        .form-check-input:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }

        /* Responsive improvements */
        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
            }

            .tab-content {
                padding: 15px;
            }

            .damage-assessment {
                grid-template-columns: 1fr;
            }

            .evidence-gallery {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            }
        }

        /* Gradient backgrounds for cards */
        .bg-gradient-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        }

        .bg-gradient-warning {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%) !important;
        }

        .bg-gradient-success {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%) !important;
        }

        .bg-gradient-danger {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%) !important;
        }

        /* Typography improvements */
        h2 {
            color: #2c3e50;
            font-weight: 700;
        }

        h6 {
            color: #34495e;
            font-weight: 600;
        }

        .text-muted {
            color: #7f8c8d !important;
        }

        /* Enhanced spacing */
        .mb-4 {
            margin-bottom: 2rem !important;
        }

        .mt-3 {
            margin-top: 1.5rem !important;
        }

        .mt-4 {
            margin-top: 2rem !important;
        }

        /* Improved form styling */
        .form-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .form-text {
            color: #7f8c8d;
            font-size: 0.875rem;
        }

        /* Enhanced button styling */
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            font-weight: 600;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
            transform: translateY(-2px);
        }

        /* Improved card shadows */
        .card {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .card:hover {
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
        }

        /* Enhanced modal styling */
        .modal-content {
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        /* Improved table styling */
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }

        /* Enhanced badge styling */
        .badge {
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }

        /* Improved list group styling */
        .list-group-item {
            border-left: 4px solid transparent;
        }

        .list-group-item:hover {
            border-left-color: #667eea;
        }

        /* Enhanced sidebar styling */
        .sidebar h3 {
            color: white;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        /* Improved focus states */
        .form-control:focus,
        .form-select:focus {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.25);
        }

        /* Enhanced animation for status tracker */
        .status-step {
            animation: fadeInUp 0.5s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Improved loading states */
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Enhanced accessibility */
        .btn:focus,
        .form-control:focus,
        .form-select:focus {
            outline: none;
        }

        /* Improved mobile responsiveness */
        @media (max-width: 576px) {
            .sidebar {
                position: fixed;
                z-index: 1000;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }
        }

        /* Avatar styling for driver initials */
        .avatar-sm {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .avatar-initial {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 12px;
            color: white;
        }

        /* Enhanced table styling */
        .table th {
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #e9ecef;
            padding: 12px 8px;
        }

        .table td {
            padding: 12px 8px;
            vertical-align: middle;
        }

        .table tbody tr {
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
            transform: scale(1.01);
        }

        /* Button group styling */
        .btn-group .btn {
            border-radius: 6px;
            margin: 0 1px;
        }

        .btn-group .btn:first-child {
            border-radius: 6px 0 0 6px;
        }

        .btn-group .btn:last-child {
            border-radius: 0 6px 6px 0;
        }

        /* Search and filter styling */
        .input-group-text {
            background: #f8f9fa;
            border-color: #dee2e6;
            color: #6c757d;
        }

        /* Pagination styling */
        .pagination .page-link {
            border-radius: 6px;
            margin: 0 2px;
            border: 1px solid #dee2e6;
            color: #495057;
        }

        .pagination .page-item.active .page-link {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-color: #667eea;
        }

        .pagination .page-link:hover {
            background-color: #f8f9fa;
            border-color: #dee2e6;
        }

        .claims-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 24px;
            margin-top: 24px;
        }

        .square-claim-card {
            width: 100%;
            min-width: 0;
            height: 340px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            transition: box-shadow 0.2s, transform 0.2s;
            overflow: hidden;
            background: #fff;
        }

        .square-claim-card:hover {
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            transform: translateY(-4px) scale(1.02);
        }

        .square-claim-card .card-body {
            flex: 1 1 auto;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
        }

        .square-claim-card .card-footer {
            padding: 1rem 1.5rem;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        @media (max-width: 600px) {
            .claims-grid {
                grid-template-columns: 1fr;
            }

            .square-claim-card {
                height: auto;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-10 main-content">
                <?php include_once __DIR__ . '/includes/quote_of_the_day.php'; ?>
            <?php include_once 'includes/sidebar.php'; ?>

<div class="d-flex justify-content-end mb-3">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newClaimModal">
        <i class="bi bi-plus-circle"></i> New Claim
    </button>
</div>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Insurance Claims Management</h2>
        <p class="text-muted mb-0">Comprehensive claim processing and tracking system</p>
    </div>
    <!-- Removed the New Claim button from here -->
</div>

<!-- Tabs -->
<ul class="nav nav-tabs" id="claimsTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="all-tab" data-bs-toggle="tab" data-bs-target="#all"
            type="button" role="tab">
            All Claims
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending"
            type="button" role="tab">
            Submitted
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="approved-tab" data-bs-toggle="tab" data-bs-target="#approved"
            type="button" role="tab">
            Settled
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="rejected-tab" data-bs-toggle="tab" data-bs-target="#rejected"
            type="button" role="tab">
            Rejected
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="internal-review-tab" data-bs-toggle="tab"
            data-bs-target="#internal-review" type="button" role="tab">
            Internal Review (SCO)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="claim-filing-tab" data-bs-toggle="tab"
            data-bs-target="#claim-filing" type="button" role="tab">
            Claim Filing
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="follow-up-tab" data-bs-toggle="tab" data-bs-target="#follow-up"
            type="button" role="tab">
            Follow-up Tracker
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="post-incident-tab" data-bs-toggle="tab"
            data-bs-target="#post-incident" type="button" role="tab">
            Post-Incident Checklist
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="final-resolution-tab" data-bs-toggle="tab"
            data-bs-target="#final-resolution" type="button" role="tab">
            Final Resolution
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="evaluation-tab" data-bs-toggle="tab" data-bs-target="#evaluation"
            type="button" role="tab">
            Final Claim Evaluation
        </button>
    </li>
</ul>

<div class="tab-content" id="claimsTabContent">
    <!-- All Claims Tab -->
    <div class="tab-pane fade show active" id="all" role="tabpanel">
        <!-- Filter bar removed -->
        <!-- All Claims tab search bar -->
        <div class="mb-3"><div class="input-group input-group-lg shadow-sm"><span class="input-group-text bg-gradient-primary text-white border-0 rounded-start-pill"><i class="bi bi-search"></i></span><input type="text" id="allClaimsSearch" class="form-control border-0 rounded-end-pill" placeholder="Search all claims..." style="background:#f8f9fa;"></div></div>
    </div>

    <div class="tab-pane fade" id="pending" role="tabpanel">
        <!-- Submitted tab search bar -->
        <div class="mb-3"><div class="input-group input-group-lg shadow-sm"><span class="input-group-text bg-gradient-warning text-white border-0 rounded-start-pill"><i class="bi bi-search"></i></span><input type="text" id="submittedClaimsSearch" class="form-control border-0 rounded-end-pill" placeholder="Search submitted claims..." style="background:#f8f9fa;"></div></div>
    </div>

    <div class="tab-pane fade" id="approved" role="tabpanel">
    </div>

    <div class="tab-pane fade" id="rejected" role="tabpanel">
    </div>

    <!-- Internal Review Panel Tab -->
    <div class="tab-pane fade" id="internal-review" role="tabpanel">
        <div class="row mt-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Internal Review Panel (SCO View)</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h6>Claims Pending Internal Review</h6>
                                <div class="list-group">
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Claim #CLM-2024-001 - John Smith</h6>
                                            <span class="badge bg-warning">Under Review</span>
                                        </div>
                                        <p class="mb-1">Accident on Highway 101 - Submitted: 2024-01-15
                                        </p>
                                        <div class="mt-2">
                                            <button class="btn btn-sm btn-primary"
                                                onclick="openReviewModal('CLM-2024-001')">Review
                                                Claim</button>
                                            <button class="btn btn-sm btn-success"
                                                onclick="updateStatus('CLM-2024-001', 'Reviewed')">Mark
                                                Reviewed</button>
                                        </div>
                                    </div>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Claim #CLM-2024-004 - Sarah Wilson</h6>
                                            <span class="badge bg-info">Evidence Requested</span>
                                        </div>
                                        <p class="mb-1">Weather Damage - Submitted: 2024-01-18</p>
                                        <div class="mt-2">
                                            <button class="btn btn-sm btn-primary"
                                                onclick="openReviewModal('CLM-2024-004')">Review
                                                Claim</button>
                                            <button class="btn btn-sm btn-warning"
                                                onclick="requestEvidence('CLM-2024-004')">Request
                                                Evidence</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <h6>Status Tracker</h6>
                                <div class="status-tracker" id="statusTracker"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Claim Filing Section Tab -->
    <div class="tab-pane fade" id="claim-filing" role="tabpanel">
        <div class="row mt-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Claim Filing Section</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Insurance Provider Contacts</h6>
                                <div id="insuranceProviderContacts"></div>
                            </div>
                            <div class="col-md-6">
                                <h6>File New Claim</h6>
                                <form id="claimFilingForm">
                                    <div class="mb-3">
                                        <label class="form-label">Select Claim to File</label>
                                        <select class="form-select" name="claim_id" required>
                                            <option value="">Select Reviewed Claim</option>
                                            <option value="CLM-2024-001">CLM-2024-001 - John Smith
                                                (Accident)</option>
                                            <option value="CLM-2024-004">CLM-2024-004 - Sarah Wilson
                                                (Weather)</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Insurance Provider</label>
                                        <select class="form-select" name="insurance_provider" id="claimFilingProviderSelect" required>
                                            <option value="">Select Provider</option>
                                        </select>
                                        <div id="claimFilingProviderDetails"></div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Claims Sent</label>
                                        <input type="file" class="form-control" name="claims_sent"
                                            accept=".pdf,.doc,.docx" required>
                                        <small class="form-text text-muted">Upload the claim documents
                                            sent to insurance</small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Adjuster Messages</label>
                                        <textarea class="form-control" name="adjuster_messages" rows="3"
                                            placeholder="Log any communication with insurance adjuster"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Claim Number (from insurance)</label>
                                        <input type="text" class="form-control"
                                            name="insurance_claim_number"
                                            placeholder="Insurance company's claim number">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Vehicle</label>
                                        <input type="text" class="form-control" name="vehicle_id" placeholder="Enter vehicle details (e.g., Truck #001 - Ford F-150)" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Notes</label>
                                        <textarea class="form-control" name="notes" rows="3" placeholder="Enter any additional notes or comments" maxlength="50"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">File Claim</button>
                                </form>
                                <div id="lastFilingSummary" class="mt-3"></div>
                            </div>
                        </div>
                        <div class="row mt-4">
                            <div class="col-12">
                                <!-- Claim Filing Log table removed as requested -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Follow-up Tracker Tab -->
    <div class="tab-pane fade" id="follow-up" role="tabpanel">
        <div class="row mt-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Follow-up Tracker</h5>
                        <button class="btn btn-primary btn-sm" onclick="loadFollowups()">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h6>Active Follow-ups</h6>
                                <div id="followupsList" class="list-group">
                                    <!-- Follow-ups will be loaded here dynamically -->
                                </div>
                            </div>
                            <div class="col-md-4">
                                <h6>Add New Follow-up</h6>
                                <form id="followupForm">
                                    <div class="mb-3">
                                        <label class="form-label">Claim ID</label>
                                        <select class="form-select" name="claim_id" required>
                                            <option value="">Select Claim</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Follow-up Type</label>
                                        <select class="form-select" name="followup_type" required>
                                            <option value="">Select Type</option>
                                            <option value="email">Email Reminder</option>
                                            <option value="phone">Phone Call</option>
                                            <option value="evidence">Evidence Request</option>
                                            <option value="status">Status Update</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Due Date</label>
                                        <input type="date" class="form-control" name="due_date" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Notes</label>
                                        <textarea class="form-control" name="notes" rows="3" placeholder="Enter follow-up details and actions needed"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Add Follow-up</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Post-Incident Checklist Tab -->
    <div class="tab-pane fade" id="post-incident" role="tabpanel">
        <div class="row mt-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Post-Incident Checklist</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <div id="piChecklistAlertContainer"></div>
                                <div class="mb-3">
                                    <input type="text" id="piChecklistSearch" class="form-control" placeholder="Search by claim, driver, or type...">
                                </div>
                                <h6>Existing Post-Incident Checklists</h6>
                                <div id="postIncidentChecklistList" class="list-group">
                                    <!-- Dynamic checklist items will be loaded here -->
                                </div>
                            </div>
                            <div class="col-md-4">
                                <h6>Add / Update Checklist</h6>
                                <form id="postIncidentChecklistForm" class="mb-4">
                                    <div class="mb-3">
                                        <label class="form-label">Claim</label>
                                        <select class="form-select" name="claim_id" required>
                                            <option value="">Select Claim</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Checklist Date</label>
                                        <input type="date" class="form-control" name="checklist_date" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Notes</label>
                                        <textarea class="form-control" name="notes" rows="2" placeholder="Enter any additional notes or observations"></textarea>
                                    </div>
                                    <div class="mb-3 text-end">
                                        <button type="submit" class="btn btn-primary">Save Checklist</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Final Resolution Panel Tab -->
    <div class="tab-pane fade" id="final-resolution" role="tabpanel">
        <div class="row mt-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Final Resolution Panel</h5>
                        <button class="btn btn-primary btn-sm" onclick="loadFinalResolutions()">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h6>Claims Ready for Resolution</h6>
                                <div id="finalResolutionsList" class="list-group">
                                    <!-- Dynamic resolution items will be loaded here -->
                                </div>
                            </div>
                            <div class="col-md-4">
                                <h6>Upload Settlement Documents</h6>
                                <form id="settlementForm">
                                    <div class="mb-3">
                                        <label class="form-label">Claim ID</label>
                                        <select class="form-select" name="claim_id" required>
                                            <option value="">Select Claim</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Settlement Documents</label>
                                        <input type="file" class="form-control" name="settlement_docs"
                                            accept=".pdf,.doc,.docx" required>
                                        <small class="form-text text-muted">Upload settlement agreement,
                                            payment confirmation, etc.</small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Settlement Amount</label>
                                        <input type="number" class="form-control"
                                            name="settlement_amount" step="0.01" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Preventability Analysis</label>
                                        <select class="form-select" name="preventability" required>
                                            <option value="">Select Analysis</option>
                                            <option value="preventable">Preventable</option>
                                            <option value="non_preventable">Non-Preventable</option>
                                            <option value="questionable">Questionable</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Future Prevention Notes</label>
                                        <textarea class="form-control" name="prevention_notes" rows="3"
                                            placeholder="Enter recommendations for preventing similar incidents"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Upload &
                                        Process</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Final Claim Evaluation Tab -->
    <div class="tab-pane fade" id="evaluation" role="tabpanel">
        <div class="row mt-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Final Claim Evaluation Dashboard</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Claims Requiring Final Evaluation</h6>
                                <div class="list-group">
                                    <a href="#" class="list-group-item list-group-item-action"
                                        onclick="loadEvaluationDetails('CLM-2024-001')">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Claim #CLM-2024-001</h6>
                                            <small class="text-muted">3 days ago</small>
                                        </div>
                                        <p class="mb-1">John Smith - Accident Claim</p>
                                        <small class="text-muted">Amount: $2,500</small>
                                    </a>
                                    <a href="#" class="list-group-item list-group-item-action"
                                        onclick="loadEvaluationDetails('CLM-2024-004')">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Claim #CLM-2024-004</h6>
                                            <small class="text-muted">1 day ago</small>
                                        </div>
                                        <p class="mb-1">Sarah Wilson - Weather Damage</p>
                                        <small class="text-muted">Amount: $4,200</small>
                                    </a>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div id="evaluationDetails">
                                    <div class="text-center text-muted">
                                        <i class="bi bi-file-earmark-text" style="font-size: 3rem;"></i>
                                        <p class="mt-3">Select a claim to view evaluation details</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
</div>
</div>

<!-- New Claim Modal -->
<div class="modal fade" id="newClaimModal" tabindex="-1">
<div class="modal-dialog modal-xl">
<div class="modal-content">
<div class="modal-header">
    <h5 class="modal-title">New Insurance Claim</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<form>
    <div class="modal-body">
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label class="form-label">Driver</label>
                    <select class="form-select" name="driver_id" id="newClaimDriverSelect" required>
                        <option value="">Select Driver</option>
                        <!-- Options will be loaded dynamically -->
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Incident Date</label>
                    <input type="date" class="form-control" name="incident_date" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Incident Time</label>
                    <input type="time" class="form-control" name="incident_time" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Location</label>
                    <input type="text" class="form-control" name="location"
                        placeholder="Street address, city, state" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Claim Type</label>
                    <select class="form-select" name="claim_type" id="newClaimTypeSelect" required>
                        <option value="">Select Type</option>
                        <option value="Accident">Accident</option>
                        <option value="Theft">Theft</option>
                        <option value="Vandalism">Vandalism</option>
                        <option value="Weather">Weather Damage</option>
                        <option value="Mechanical">Mechanical Failure</option>
                        <option value="Other">Other</option>
                    </select>
                    <input type="text" class="form-control mt-2" name="claim_type_other" id="claimTypeOtherInput" placeholder="Please specify claim type" style="display:none;" />
                </div>
                <div class="mb-3">
                    <label class="form-label">Claim Amount</label>
                    <input type="number" class="form-control" name="claim_amount" step="0.01" required>
                </div>
            </div>
            <div class="col-md-6">
                <div class="mb-3">
                    <label class="form-label">Vehicle</label>
                    <input type="text" class="form-control" name="vehicle_id" placeholder="Enter vehicle details (e.g., Truck #001 - Ford F-150)" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Insurance Provider</label>
                    <select class="form-select" name="insurance_provider" id="newClaimProviderSelect" required>
                        <option value="">Select Provider</option>
                    </select>
                    <div id="providerDetails"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Policy Number</label>
                    <input type="text" class="form-control" name="policy_number" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Deductible</label>
                    <input type="number" class="form-control" name="deductible" step="0.01" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Police Report Number (if applicable)</label>
                    <input type="text" class="form-control" name="police_report">
                </div>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Parties Involved</label>
            <textarea class="form-control" name="parties_involved" rows="3"
                placeholder="List all parties involved (names, contact info, insurance info)"
                required></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Incident Description</label>
            <textarea class="form-control" name="description" rows="4"
                placeholder="Describe the incident in detail" required></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Witnesses (if any)</label>
            <textarea class="form-control" name="witnesses" rows="2"
                placeholder="Names and contact information of witnesses"></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Evidence Files</label>
            <input type="file" class="form-control" name="evidence_files[]" multiple
                accept=".png,.jpg,.jpeg,.pdf,.mp4" required>
            <small class="form-text text-muted">Upload photos (PNG, JPG), documents (PDF), or videos
                (MP4) related to the claim</small>
        </div>
        <div class="mb-3">
            <label class="form-label">Dashcam Footage (if available)</label>
            <input type="file" class="form-control" name="dashcam_footage" accept="video/*">
            <small class="form-text text-muted">Upload dashcam video files if available</small>
        </div>
        <div class="mb-3">
            <label class="form-label">Notes</label>
            <textarea class="form-control" name="notes" rows="3" placeholder="Enter any additional notes or comments"></textarea>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Submit Claim</button>
    </div>
</form>
</div>
</div>
</div>

<!-- Claim Details Modal -->
<div class="modal fade" id="claimDetailsModal" tabindex="-1">
<div class="modal-dialog modal-xl">
<div class="modal-content">
<div class="modal-header">
    <h5 class="modal-title">Claim Details</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
    <div id="claimDetailsContent">
        <!-- Content will be loaded dynamically -->
    </div>
</div>
</div>
</div>
</div>

<!-- Edit Claim Modal -->
<div class="modal fade" id="editClaimModal" tabindex="-1">
<div class="modal-dialog modal-xl">
<div class="modal-content">
<div class="modal-header">
    <h5 class="modal-title">Edit Insurance Claim</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<form id="editClaimForm">
    <input type="hidden" name="id" id="editClaimId">
    <div class="modal-body">
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label class="form-label">Driver</label>
                    <select class="form-select" name="driver_id" id="editClaimDriver" required>
                        <option value="" disabled selected>Select Driver</option>
                        
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Incident Date</label>
                    <input type="date" class="form-control" name="incident_date" id="editClaimDate"
                        required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Incident Time</label>
                    <input type="time" class="form-control" name="incident_time" id="editClaimTime"
                        required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Location</label>
                    <input type="text" class="form-control" name="location" id="editClaimLocation"
                        placeholder="Street address, city, state" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Claim Type</label>
                    <select class="form-select" name="claim_type" id="editClaimType" required>
                        <option value="">Select Type</option>
                        <option value="accident">Accident</option>
                        <option value="theft">Theft</option>
                        <option value="vandalism">Vandalism</option>
                        <option value="weather">Weather Damage</option>
                        <option value="mechanical">Mechanical Failure</option>
                        <option value="other">Other</option>
                    </select>
                    <input type="text" class="form-control mt-2" name="claim_type_other" id="editClaimTypeOtherInput" placeholder="Please specify claim type" style="display:none;" />
                </div>
                <div class="mb-3">
                    <label class="form-label">Claim Amount</label>
                    <input type="number" class="form-control" name="claim_amount" id="editClaimAmount"
                        step="0.01" required>
                </div>
            </div>
            <div class="col-md-6">
                <div class="mb-3">
                    <label class="form-label">Vehicle</label>
                    <input type="text" class="form-control" name="vehicle_id" id="editClaimVehicle" placeholder="Enter vehicle details (e.g., Truck #001 - Ford F-150)" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Insurance Provider</label>
                    <select class="form-select" name="insurance_provider" id="editClaimInsurance" required>
                        <option value="">Select Provider</option>
                    </select>
                    <div id="editClaimProviderDetails"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Policy Number</label>
                    <input type="text" class="form-control" name="policy_number" id="editClaimPolicy"
                        required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Claim Status</label>
                    <select class="form-select" name="status" id="editClaimStatus" required>
                        <option value="submitted">Submitted</option>
                        <option value="reviewed">Reviewed</option>
                        <option value="filed">Filed</option>
                        <option value="in_progress">In Progress</option>
                        <option value="settled">Settled</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Claim Number</label>
                    <input type="text" class="form-control" name="claim_number" id="editClaimNumber"
                        placeholder="Insurance claim number" readonly>
                </div>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea class="form-control" name="description" id="editClaimDescription" rows="4"
                placeholder="Provide detailed description of what happened" required></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Notes</label>
            <textarea class="form-control" name="notes" id="editClaimNotes" rows="3"
                placeholder="Additional notes or comments"></textarea>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Update Claim</button>
    </div>
</form>
</div>
</div>
</div>

<!-- Claim Filing Review Modal -->
<div class="modal fade" id="claimFilingReviewModal" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content">
<div class="modal-header">
    <h5 class="modal-title">Review Claim Filing Details</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body" id="claimFilingReviewBody">
    <!-- Details will be injected here -->
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
    <button type="button" class="btn btn-primary" id="confirmClaimFilingBtn">Submit Claim Filing</button>
</div>
</div>
</div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {

// Fetch and display all claims as cards
function loadClaims() {
// Get filter values
var type = $('#filterClaimType').val();
var status = $('#filterStatus').val();
var from = $('#filterFromDate').val();
var to = $('#filterToDate').val();
var params = {};
if (type) params.claim_type = type;
if (status) params.status = status;
if (from) params.from = from;
if (to) params.to = to;
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: params,
    dataType: 'json',
    success: function(response) {
        var container = $('#all');
        // Remove filter bar from container before emptying
        var filterBar = $('#claimsFilterBar').detach();
        container.empty();
        container.append(filterBar);
        var grid = $('<div class="claims-grid"></div>');
        if (response.success && response.claims && response.claims.length > 0) {
            response.claims.forEach(function(claim) {
                var statusClass = '';
                switch (claim.status) {
                    case 'submitted':
                        statusClass = 'status-pending';
                        break;
                    case 'reviewed':
                        statusClass = 'status-processing';
                        break;
                    case 'filed':
                        statusClass = 'status-approved';
                        break;
                    case 'in_progress':
                        statusClass = 'status-processing';
                        break;
                    case 'settled':
                        statusClass = 'status-approved';
                        break;
                    default:
                        statusClass = 'status-pending';
                }
                var card = $(`
                <div class="square-claim-card">
                    <div class="card-body">
                        <h5 class="card-title">Claim #${claim.claim_number || claim.id}</h5>
                        <p class="card-text">Driver: ${claim.driver_name || ''}</p>
                        <p class="card-text">Insurance Provider: ${claim.insurance_provider_name || ''}</p>
                        <p class="card-text">Vehicle: ${claim.vehicle_id || ''}</p>
                        <p class="card-text">Incident Date: ${claim.incident_date || ''}</p>
                        <p class="card-text">Status: <span class="${statusClass}">${claim.status ? claim.status.charAt(0).toUpperCase() + claim.status.slice(1).replace('_',' ') : ''}</span></p>
                    </div>
                    <div class="card-footer bg-white border-0 d-flex justify-content-end gap-2">
                        <button class="btn btn-sm btn-outline-primary see-more-btn" data-id="${claim.id}"><i class="bi bi-eye"></i> See More</button>
                        <button class="btn btn-sm btn-outline-secondary edit-claim-btn" data-id="${claim.id}"><i class="bi bi-pencil"></i> Edit</button>
                        <button class="btn btn-sm btn-outline-danger delete-claim-btn" data-id="${claim.id}"><i class="bi bi-trash"></i> Delete</button>
                    </div>
                </div>
            `);
                grid.append(card);
            });
            container.prepend('<div class="mb-3"><div class="input-group input-group-lg shadow-sm"><span class="input-group-text bg-gradient-primary text-white border-0 rounded-start-pill"><i class="bi bi-search"></i></span><input type="text" id="allClaimsSearch" class="form-control border-0 rounded-end-pill" placeholder="Search all claims..." style="background:#f8f9fa;"></div></div>');
            container.append(grid);
        } else {
            container.append('<div class="alert alert-info">No claims found.</div>');
        }
    }
});
}
// Load claims on page load
loadClaims();

// Only handle the New Claim modal form
$('#newClaimModal form').on('submit', function(e) {
e.preventDefault();
var form = this;
var formData = new FormData(form);
$.ajax({
    url: 'api/claims.php',
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    success: function(response) {
        alert('Claim submitted successfully!');
        var modalEl = document.getElementById('newClaimModal');
        var modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) {
            modal.hide();
        }
        // Fallback: force remove any lingering modal-backdrop and modal-open class
        setTimeout(function() {
            $('.modal-backdrop').remove();
            $('body').removeClass('modal-open');
            $('body').css('overflow', ''); // Allow scrolling again
            $(modalEl).removeClass('show').attr('aria-modal', null).css('display', 'none');
        }, 500);
        form.reset();
        loadClaims(); // Refresh claims list
    },
    error: function(xhr) {
        alert('Error submitting claim: ' + xhr.responseText);
    }
});
});

// See More, Edit, Delete handlers
$('#all, #pending, #internal-review').off('click', '.see-more-btn').on('click', '.see-more-btn', function() {
var claimId = $(this).data('id');
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        id: claimId
    },
    dataType: 'json',
    success: function(response) {
        if (response.success && response.claim) {
            var claim = response.claim;
            var evidenceHtml = '';
            if (claim.evidence_files) {
                try {
                    var files = JSON.parse(claim.evidence_files);
                    if (Array.isArray(files) && files.length > 0) {
                        evidenceHtml = '<div class="row">';
                        files.forEach(function(file) {
                            var ext = file.split('.').pop().toLowerCase();
                            var fileUrl = 'uploads/claims/' + file;
                            if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                                evidenceHtml += `<div class='col-6 mb-2'><a href='${fileUrl}' target='_blank'><img src='${fileUrl}' alt='evidence' class='img-fluid rounded border' style='max-height:300px;cursor:pointer;'></a></div>`;
                            } else if (["mp4", "webm", "ogg"].includes(ext)) {
                                evidenceHtml += `<div class='col-12 mb-2'><video src='${fileUrl}' controls style='max-width:100%;max-height:180px;'></video></div>`;
                            } else {
                                evidenceHtml += `<div class='col-12 mb-2'><a href='${fileUrl}' target='_blank'>${file}</a></div>`;
                            }
                        });
                        evidenceHtml += '</div>';
                    } else {
                        evidenceHtml = 'None';
                    }
                } catch {
                    evidenceHtml = 'None';
                }
            } else {
                evidenceHtml = 'None';
            }
            var html = `
            <div class="card shadow border-0 mb-3">
                <div class="card-header bg-gradient-primary text-white d-flex align-items-center">
                    <i class="bi bi-file-earmark-text me-2"></i>
                    <span class="fw-bold">Claim Details</span>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                <div class="col-md-6">
                            <h6 class="text-uppercase text-muted mb-2">Claim Information</h6>
                            <p><span class="fw-bold">Claim ID:</span> <span class="badge bg-secondary">#${claim.id}</span></p>
                            <p><span class="fw-bold">Driver:</span> <i class="bi bi-person-circle"></i> ${claim.driver_name || ''}</p>
                            <p><span class="fw-bold">Claim Type:</span> <span class="badge bg-info text-dark">${claim.claim_type || ''}</span></p>
                            <p><span class="fw-bold">Status:</span> <span class="badge bg-warning text-dark">${claim.status ? claim.status.charAt(0).toUpperCase() + claim.status.slice(1).replace('_',' ') : ''}</span></p>
                            <p><span class="fw-bold">Incident Date:</span> <i class="bi bi-calendar-event"></i> ${claim.incident_date || ''} ${claim.incident_time || ''}</p>
                            <p><span class="fw-bold">Vehicle:</span> <span class="badge bg-light text-dark">${claim.vehicle_id || ''}</span></p>
                            <p><span class="fw-bold">Insurance Provider:</span> <span class="badge bg-light text-dark">${claim.insurance_provider || ''}</span></p>
                            <p><span class="fw-bold">Policy Number:</span> <span class="badge bg-light text-dark">${claim.policy_number || ''}</span></p>
                            <p><span class="fw-bold">Deductible:</span> <span class="badge bg-light text-dark">$${parseFloat(claim.deductible || 0).toLocaleString()}</span></p>
                </div>
                <div class="col-md-6">
                            <h6 class="text-uppercase text-muted mb-2">Incident Details</h6>
                            <p><span class="fw-bold">Location:</span> <i class="bi bi-geo-alt"></i> ${claim.location}</p>
                            <p><span class="fw-bold">Amount:</span> <span class="badge bg-warning text-dark">$${parseFloat(claim.claim_amount).toLocaleString()}</span></p>
                            <p><span class="fw-bold">Police Report:</span> ${claim.police_report || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Claim Number:</span> ${claim.claim_number || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Parties Involved:</span> ${claim.parties_involved || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Witnesses:</span> ${claim.witnesses || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Description:</span> ${claim.description || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Notes:</span> ${claim.notes || '<span class="text-muted">None</span>'}</p>
                        </div>
                    </div>
                    <hr>
                    <div>
                        <h6 class="text-uppercase text-muted mb-2"><i class="bi bi-images me-2"></i>Evidence Files</h6>
                    ${evidenceHtml}
                        <h6 class="text-uppercase text-muted mt-3 mb-2"><i class="bi bi-camera-video me-2"></i>Dashcam Footage</h6>
                        <p>${claim.dashcam_footage ? `<a href='uploads/claims/${claim.dashcam_footage}' target='_blank' class='btn btn-sm btn-outline-primary'><i class='bi bi-camera-video'></i> View Dashcam</a>` : 'None'}</p>
                    </div>
                </div>
            </div>
        `;
            $('#claimDetailsContent').html(html);
            $('#claimDetailsModal').modal('show');
        } else {
            alert('Failed to load claim details.');
        }
    },
    error: function(xhr) {
        alert('Error loading claim: ' + xhr.responseText);
    }
});
});
// Edit claim form submit
$('#editClaimForm').on('submit', function(e) {
e.preventDefault();
var formData = $(this).serialize() + '&action=update';
$.ajax({
    url: 'api/claims.php',
    type: 'POST',
    data: formData,
    success: function(response) {
        try {
            var res = typeof response === 'string' ? JSON.parse(response) : response;
        } catch {
            var res = response;
        }
        if (res.success) {
            alert('Claim updated successfully!');
            var modalEl = document.getElementById('editClaimModal');
            var modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) {
                modal.hide();
            }
            setTimeout(function() {
                $('.modal-backdrop').remove();
                $('body').removeClass('modal-open');
                $('body').css('overflow', ''); // Allow scrolling again
                $(modalEl).removeClass('show').attr('aria-modal', null).css('display', 'none');
            }, 500);
            loadClaims();
        } else {
            alert('Failed to update claim: ' + (res.error || res.message));
        }
    },
    error: function(xhr) {
        alert('Error updating claim: ' + xhr.responseText);
    }
});
});
$('#all').on('click', '.delete-claim-btn', function() {
var claimId = $(this).data('id');
if (confirm('Are you sure you want to delete this claim?')) {
    // Fetch claim details to get evidence files and dashcam before deletion
    $.ajax({
        url: 'api/claims.php',
        type: 'GET',
        data: { id: claimId },
        dataType: 'json',
        success: function(response) {
            if (response.success && response.claim) {
                var claim = response.claim;
                // Delete the claim (which will also delete files on the backend)
    $.ajax({
        url: 'api/claims.php',
        type: 'POST',
        data: {
            action: 'delete',
            id: claimId
        },
        success: function(response) {
                        alert('Claim and associated files deleted successfully!');
            loadClaims();
        },
        error: function(xhr) {
            alert('Error deleting claim: ' + xhr.responseText);
                    }
                });
            } else {
                alert('Failed to fetch claim details for deletion.');
            }
        },
        error: function(xhr) {
            alert('Error fetching claim details: ' + xhr.responseText);
        }
    });
}
});

// Filter handlers
$('#applyClaimsFilter').on('click', function() {
loadClaims();
});
$('#resetClaimsFilter').on('click', function() {
$('#filterClaimType').val('');
$('#filterStatus').val('');
$('#filterFromDate').val('');
$('#filterToDate').val('');
loadClaims();
});

// Helper to load drivers for edit modal
function loadEditDrivers(selectedId) {
$.ajax({
    url: 'api/get_drivers.php',
    type: 'GET',
    dataType: 'json',
    success: function(response) {
        var select = $('#editClaimDriver');
        select.empty();
        select.append('<option value="">Select Driver</option>');
        if (response.status === 'success' && response.drivers) {
            response.drivers.forEach(function(driver) {
                var selected = (driver.id == selectedId) ? 'selected' : '';
                select.append('<option value="' + driver.id + '" ' + selected + '>' + driver.name + '</option>');
            });
        }
    }
});
}
// Helper to load vehicles for edit modal
function loadEditVehicles(selectedValue) {
var select = $('#editClaimVehicle');
select.empty();
select.append('<option value="">Select Vehicle</option>');
if (selectedValue) {
    select.append('<option value="' + selectedValue + '" selected>' + selectedValue + '</option>');
}
}
$('#all').on('click', '.edit-claim-btn', function() {
var claimId = $(this).data('id');
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        id: claimId
    },
    dataType: 'json',
    success: function(response) {
        if (response.success && response.claim) {
            var claim = response.claim;
            loadEditDrivers(claim.driver_id);
            // Set vehicle field value directly since it's an input, not a select
            $('#editClaimVehicle').val(claim.vehicle_id || '');
            loadEditClaimProviders(claim.insurance_provider);
            $('#editClaimId').val(claim.id);
            $('#editClaimDate').val(claim.incident_date);
            $('#editClaimTime').val(claim.incident_time);
            $('#editClaimLocation').val(claim.location);
            $('#editClaimType').val(claim.claim_type);
            $('#editClaimAmount').val(claim.claim_amount);
            $('#editClaimInsurance').val(claim.insurance_provider);
            $('#editClaimPolicy').val(claim.policy_number);
            $('#editClaimStatus').val(claim.status);
            $('#editClaimNumber').val(claim.claim_number || '');
            $('#editClaimDescription').val(claim.description);
            $('#editClaimNotes').val(claim.notes);

            // Robustly select the claim type (case-insensitive, trimmed)
            const claimTypeSelect = document.getElementById('editClaimType');
            const claimTypeOtherInput = document.getElementById('editClaimTypeOtherInput');
            let foundType = false;
            if (claim.claim_type) {
                let options = Array.from(claimTypeSelect.options);
                let match = options.find(opt =>
                    opt.value.trim().toLowerCase() === claim.claim_type.trim().toLowerCase()
                );
                if (match) {
                    claimTypeSelect.value = match.value;
                    claimTypeOtherInput.style.display = 'none';
                    foundType = true;
                } else {
                    // If not found, select "Other" and show the input
                    claimTypeSelect.value = 'other';
                    claimTypeOtherInput.style.display = '';
                    claimTypeOtherInput.value = claim.claim_type;
                }
            }
            if (!foundType && claimTypeSelect.value !== 'other') claimTypeSelect.value = '';

            $('#editClaimModal').modal('show');
        } else {
            alert('Failed to load claim data.');
        }
    },
    error: function(xhr) {
        alert('Error loading claim: ' + xhr.responseText);
    }
});
});

// Fetch and display only submitted claims in the Submitted tab
function loadSubmittedClaims() {
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        status: 'submitted'
    },
    dataType: 'json',
    success: function(response) {
        var container = $('#pending');
        container.empty();
        var grid = $('<div class="claims-grid"></div>');
        if (response.success && response.claims && response.claims.length > 0) {
            response.claims.forEach(function(claim) {
                var statusClass = 'status-pending';
                var card = $(`
                <div class="square-claim-card">
                    <div class="card-body">
                        <h5 class="card-title">Claim #${claim.claim_number || claim.id}</h5>
                        <p class="card-text">Driver: ${claim.driver_name || ''}</p>
                        <p class="card-text">Insurance Provider: ${claim.insurance_provider_name || ''}</p>
                        <p class="card-text">Vehicle: ${claim.vehicle_id || ''}</p>
                        <p class="card-text">Incident Date: ${claim.incident_date || ''}</p>
                        <p class="card-text">Status: <span class="${statusClass}">${claim.status ? claim.status.charAt(0).toUpperCase() + claim.status.slice(1).replace('_',' ') : ''}</span></p>
                    </div>
                    <div class="card-footer bg-white border-0 d-flex justify-content-end gap-2">
                        <button class="btn btn-sm btn-outline-primary see-more-btn" data-id="${claim.id}"><i class="bi bi-eye"></i> See More</button>
                        <button class="btn btn-sm btn-outline-secondary edit-claim-btn" data-id="${claim.id}"><i class="bi bi-pencil"></i> Edit</button>
                        <button class="btn btn-sm btn-outline-danger delete-claim-btn" data-id="${claim.id}"><i class="bi bi-trash"></i> Delete</button>
                    </div>
                </div>
            `);
                grid.append(card);
            });
            container.prepend('<div class="mb-3"><div class="input-group input-group-lg shadow-sm"><span class="input-group-text bg-gradient-warning text-white border-0 rounded-start-pill"><i class="bi bi-search"></i></span><input type="text" id="submittedClaimsSearch" class="form-control border-0 rounded-end-pill" placeholder="Search submitted claims..." style="background:#f8f9fa;"></div></div>');
            container.append(grid);
        } else {
            container.append('<div class="alert alert-info">No submitted claims found.</div>');
        }
    }
});
}

// Load submitted claims when the Submitted tab is shown
$('button[data-bs-target="#pending"]').on('shown.bs.tab', function() {
loadSubmittedClaims();
});

// Delegate action buttons for the Submitted tab
$('#pending').on('click', '.see-more-btn', function() {
var claimId = $(this).data('id');
// Use the same AJAX and HTML as the All Claims tab for details
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        id: claimId
    },
    dataType: 'json',
    success: function(response) {
        if (response.success && response.claim) {
            var claim = response.claim;
            var evidenceHtml = '';
            if (claim.evidence_files) {
                try {
                    var files = JSON.parse(claim.evidence_files);
                    if (Array.isArray(files) && files.length > 0) {
                        evidenceHtml = '<div class="row">';
                        files.forEach(function(file) {
                            var ext = file.split('.').pop().toLowerCase();
                            var fileUrl = 'uploads/claims/' + file;
                            if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                                evidenceHtml += `<div class='col-6 mb-2'><a href='${fileUrl}' target='_blank'><img src='${fileUrl}' alt='evidence' class='img-fluid rounded border' style='max-height:300px;cursor:pointer;'></a></div>`;
                            } else if (["mp4", "webm", "ogg"].includes(ext)) {
                                evidenceHtml += `<div class='col-12 mb-2'><video src='${fileUrl}' controls style='max-width:100%;max-height:180px;'></video></div>`;
                            } else {
                                evidenceHtml += `<div class='col-12 mb-2'><a href='${fileUrl}' target='_blank'>${file}</a></div>`;
                            }
                        });
                        evidenceHtml += '</div>';
                    } else {
                        evidenceHtml = 'None';
                    }
                } catch {
                    evidenceHtml = 'None';
                }
            } else {
                evidenceHtml = 'None';
            }
            var html = `
            <div class="card shadow border-0 mb-3">
                <div class="card-header bg-gradient-primary text-white d-flex align-items-center">
                    <i class="bi bi-file-earmark-text me-2"></i>
                    <span class="fw-bold">Claim Details</span>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                <div class="col-md-6">
                            <h6 class="text-uppercase text-muted mb-2">Claim Information</h6>
                            <p><span class="fw-bold">Claim ID:</span> <span class="badge bg-secondary">#${claim.id}</span></p>
                            <p><span class="fw-bold">Driver:</span> <i class="bi bi-person-circle"></i> ${claim.driver_name || ''}</p>
                            <p><span class="fw-bold">Claim Type:</span> <span class="badge bg-info text-dark">${claim.claim_type || ''}</span></p>
                            <p><span class="fw-bold">Status:</span> <span class="badge bg-warning text-dark">${claim.status ? claim.status.charAt(0).toUpperCase() + claim.status.slice(1).replace('_',' ') : ''}</span></p>
                            <p><span class="fw-bold">Incident Date:</span> <i class="bi bi-calendar-event"></i> ${claim.incident_date || ''} ${claim.incident_time || ''}</p>
                            <p><span class="fw-bold">Vehicle:</span> <span class="badge bg-light text-dark">${claim.vehicle_id || ''}</span></p>
                            <p><span class="fw-bold">Insurance Provider:</span> <span class="badge bg-light text-dark">${claim.insurance_provider_name || ''}</span></p>
                            <p><span class="fw-bold">Policy Number:</span> <span class="badge bg-light text-dark">${claim.policy_number || ''}</span></p>
                            <p><span class="fw-bold">Deductible:</span> <span class="badge bg-light text-dark">$${parseFloat(claim.deductible || 0).toLocaleString()}</span></p>
                </div>
                <div class="col-md-6">
                            <h6 class="text-uppercase text-muted mb-2">Incident Details</h6>
                            <p><span class="fw-bold">Location:</span> <i class="bi bi-geo-alt"></i> ${claim.location}</p>
                            <p><span class="fw-bold">Amount:</span> <span class="badge bg-warning text-dark">$${parseFloat(claim.claim_amount).toLocaleString()}</span></p>
                            <p><span class="fw-bold">Police Report:</span> ${claim.police_report || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Claim Number:</span> ${claim.claim_number || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Parties Involved:</span> ${claim.parties_involved || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Witnesses:</span> ${claim.witnesses || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Description:</span> ${claim.description || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Notes:</span> ${claim.notes || '<span class="text-muted">None</span>'}</p>
                        </div>
                    </div>
                    <hr>
                    <div>
                        <h6 class="text-uppercase text-muted mb-2"><i class="bi bi-images me-2"></i>Evidence Files</h6>
                    ${evidenceHtml}
                        <h6 class="text-uppercase text-muted mt-3 mb-2"><i class="bi bi-camera-video me-2"></i>Dashcam Footage</h6>
                        <p>${claim.dashcam_footage ? `<a href='uploads/claims/${claim.dashcam_footage}' target='_blank' class='btn btn-sm btn-outline-primary'><i class='bi bi-camera-video'></i> View Dashcam</a>` : 'None'}</p>
                    </div>
                </div>
            </div>
        `;
            $('#claimDetailsContent').html(html);
            $('#claimDetailsModal').modal('show');
        } else {
            alert('Failed to load claim details.');
        }
    },
    error: function(xhr) {
        alert('Error loading claim details: ' + xhr.responseText);
    }
});
});

$('#pending').on('click', '.edit-claim-btn', function() {
var claimId = $(this).data('id');
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        id: claimId
    },
    dataType: 'json',
    success: function(response) {
        if (response.success && response.claim) {
            var claim = response.claim;
            loadEditDrivers(claim.driver_id);
            loadEditVehicles(claim.vehicle_id);
            loadEditClaimProviders(claim.insurance_provider);
            $('#editClaimId').val(claim.id);
            $('#editClaimDate').val(claim.incident_date);
            $('#editClaimTime').val(claim.incident_time);
            $('#editClaimLocation').val(claim.location);
            $('#editClaimType').val(claim.claim_type);
            $('#editClaimAmount').val(claim.claim_amount);
            $('#editClaimInsurance').val(claim.insurance_provider);
            $('#editClaimPolicy').val(claim.policy_number);
            $('#editClaimStatus').val(claim.status);
            $('#editClaimNumber').val(claim.claim_number || '');
            $('#editClaimDescription').val(claim.description);
            $('#editClaimNotes').val(claim.notes);
            $('#editClaimModal').modal('show');
        } else {
            alert('Failed to load claim data.');
        }
    },
    error: function(xhr) {
        alert('Error loading claim: ' + xhr.responseText);
    }
});
});

$('#pending').on('click', '.delete-claim-btn', function() {
var claimId = $(this).data('id');
if (confirm('Are you sure you want to delete this claim?')) {
    $.ajax({
        url: 'api/claims.php',
        type: 'GET',
        data: { id: claimId },
        dataType: 'json',
        success: function(response) {
            if (response.success && response.claim) {
                var claim = response.claim;
    $.ajax({
        url: 'api/claims.php',
        type: 'POST',
        data: {
            action: 'delete',
            id: claimId
        },
        success: function(response) {
                        alert('Claim and associated files deleted successfully!');
            loadSubmittedClaims();
        },
        error: function(xhr) {
            alert('Error deleting claim: ' + xhr.responseText);
                    }
                });
            } else {
                alert('Failed to fetch claim details for deletion.');
            }
        },
        error: function(xhr) {
            alert('Error fetching claim details: ' + xhr.responseText);
        }
    });
}
});

// Incident Submission Form AJAX handler
$('#incidentSubmissionForm').on('submit', function(e) {
e.preventDefault();
var form = this;
var formData = new FormData(form);
// Map incident_type to claim_type for backend compatibility
var incidentType = formData.get('incident_type');
formData.append('claim_type', incidentType);
formData.delete('incident_type');
// Set a default claim amount (or prompt user for it)
if (!formData.get('claim_amount')) {
    formData.append('claim_amount', 0);
}
// Set a default insurance_provider, policy_number, deductible if not present
if (!formData.get('insurance_provider')) formData.append('insurance_provider', '');
if (!formData.get('policy_number')) formData.append('policy_number', '');
if (!formData.get('deductible')) formData.append('deductible', 0);
// Set police_report and witnesses fields for backend compatibility
if (!formData.get('police_report')) formData.append('police_report', formData.get('police_report_number') || '');
if (!formData.get('witnesses')) formData.append('witnesses', '');
// Remove police_report_number (not used by backend)
formData.delete('police_report_number');
$.ajax({
    url: 'api/claims.php',
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    success: function(response) {
        alert('Incident submitted successfully!');
        form.reset();
    },
    error: function(xhr) {
        alert('Error submitting incident: ' + xhr.responseText);
    }
});
});

// Load Internal Review claims dynamically (fetch only 'submitted' status)
function loadInternalReviewClaims() {
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        status: 'submitted,reviewed,filed,in_progress,settled'
    }, // show all claims until settled
    dataType: 'json',
    success: function(response) {
        var container = $('#internal-review .list-group');
        container.empty();
        // In loadInternalReviewClaims, before injecting the search bar:
        $('#internalReviewSearch').parent().remove();
        $('#internal-review .card-body .row .col-md-8').prepend('<div class="mb-3"><div class="input-group input-group-lg shadow-sm"><span class="input-group-text bg-gradient-info text-white border-0 rounded-start-pill"><i class="bi bi-search"></i></span><input type="text" id="internalReviewSearch" class="form-control border-0 rounded-end-pill" placeholder="Search by claim, driver, or type..." style="background:#f8f9fa;"></div></div>');
        if (response.success && response.claims && response.claims.length > 0) {
            response.claims.forEach(function(claim) {
                let badgeClass = 'bg-warning';
                if (claim.status === 'reviewed') badgeClass = 'bg-info';
                else if (claim.status === 'filed') badgeClass = 'bg-primary';
                else if (claim.status === 'in_progress') badgeClass = 'bg-secondary';
                else if (claim.status === 'settled') badgeClass = 'bg-success';
                var item = $(
                    `<div class="list-group-item">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1">Claim #${claim.id} - ${claim.driver_name || ''} ${claim.last_name || ''}</h6>
                            <span class="badge ${badgeClass}">${claim.status ? claim.status.charAt(0).toUpperCase() + claim.status.slice(1).replace('_',' ') : ''}</span>
                        </div>
                        <p class="mb-1">${claim.claim_type || ''} - Submitted: ${claim.incident_date || ''}</p>
                        <div class="mt-2">
                            <button class="btn btn-sm btn-primary see-more-btn" data-id="${claim.id}">Review Claim</button>
                            <button class="btn btn-sm btn-success mark-reviewed-btn" data-id="${claim.id}">Mark Reviewed</button>
                        </div>
                    </div>`
                );
                container.append(item);
            });
        } else {
            container.append('<div class="alert alert-info">No claims pending internal review.</div>');
        }
        // Add JS to filter list-group-items:
        $(document).off('input', '#internalReviewSearch').on('input', '#internalReviewSearch', function() {
            var q = $(this).val().toLowerCase();
            $('#internal-review .list-group .list-group-item').each(function() {
                var text = $(this).text().toLowerCase();
                $(this).toggle(text.indexOf(q) !== -1);
            });
        });
    }
});
}
// Load internal review claims when the tab is shown
$('button[data-bs-target="#internal-review"]').on('shown.bs.tab', function() {
loadInternalReviewClaims();
});
// See more handler (reuse your existing code)
$('#internal-review').on('click', '.see-more-btn', function() {
var claimId = $(this).data('id');
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        id: claimId
    },
    dataType: 'json',
    success: function(response) {
        if (response.success && response.claim) {
            var claim = response.claim;
            var evidenceHtml = '';
            if (claim.evidence_files) {
                try {
                    var files = JSON.parse(claim.evidence_files);
                    if (Array.isArray(files) && files.length > 0) {
                        evidenceHtml = '<div class="row">';
                        files.forEach(function(file) {
                            var ext = file.split('.').pop().toLowerCase();
                            var fileUrl = 'uploads/claims/' + file;
                            if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                                evidenceHtml += `<div class='col-6 mb-2'><a href='${fileUrl}' target='_blank'><img src='${fileUrl}' alt='evidence' class='img-fluid rounded border' style='max-height:300px;cursor:pointer;'></a></div>`;
                            } else if (["mp4", "webm", "ogg"].includes(ext)) {
                                evidenceHtml += `<div class='col-12 mb-2'><video src='${fileUrl}' controls style='max-width:100%;max-height:180px;'></video></div>`;
                            } else {
                                evidenceHtml += `<div class='col-12 mb-2'><a href='${fileUrl}' target='_blank'>${file}</a></div>`;
                            }
                        });
                        evidenceHtml += '</div>';
                    } else {
                        evidenceHtml = 'None';
                    }
                } catch {
                    evidenceHtml = 'None';
                }
            } else {
                evidenceHtml = 'None';
            }
            var html = `
            <div class="card shadow border-0 mb-3">
                <div class="card-header bg-gradient-primary text-white d-flex align-items-center">
                    <i class="bi bi-file-earmark-text me-2"></i>
                    <span class="fw-bold">Claim Details</span>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                <div class="col-md-6">
                            <h6 class="text-uppercase text-muted mb-2">Claim Information</h6>
                            <p><span class="fw-bold">Claim ID:</span> <span class="badge bg-secondary">#${claim.id}</span></p>
                            <p><span class="fw-bold">Driver:</span> <i class="bi bi-person-circle"></i> ${claim.driver_name || ''}</p>
                            <p><span class="fw-bold">Claim Type:</span> <span class="badge bg-info text-dark">${claim.claim_type || ''}</span></p>
                            <p><span class="fw-bold">Status:</span> <span class="badge bg-warning text-dark">${claim.status ? claim.status.charAt(0).toUpperCase() + claim.status.slice(1).replace('_',' ') : ''}</span></p>
                            <p><span class="fw-bold">Incident Date:</span> <i class="bi bi-calendar-event"></i> ${claim.incident_date || ''} ${claim.incident_time || ''}</p>
                            <p><span class="fw-bold">Vehicle:</span> <span class="badge bg-light text-dark">${claim.vehicle_id || ''}</span></p>
                            <p><span class="fw-bold">Insurance Provider:</span> <span class="badge bg-light text-dark">${claim.insurance_provider || ''}</span></p>
                            <p><span class="fw-bold">Policy Number:</span> <span class="badge bg-light text-dark">${claim.policy_number || ''}</span></p>
                            <p><span class="fw-bold">Deductible:</span> <span class="badge bg-light text-dark">$${parseFloat(claim.deductible || 0).toLocaleString()}</span></p>
                </div>
                <div class="col-md-6">
                            <h6 class="text-uppercase text-muted mb-2">Incident Details</h6>
                            <p><span class="fw-bold">Location:</span> <i class="bi bi-geo-alt"></i> ${claim.location}</p>
                            <p><span class="fw-bold">Amount:</span> <span class="badge bg-warning text-dark">$${parseFloat(claim.claim_amount).toLocaleString()}</span></p>
                            <p><span class="fw-bold">Police Report:</span> ${claim.police_report || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Claim Number:</span> ${claim.claim_number || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Parties Involved:</span> ${claim.parties_involved || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Witnesses:</span> ${claim.witnesses || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Description:</span> ${claim.description || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Notes:</span> ${claim.notes || '<span class="text-muted">None</span>'}</p>
                        </div>
                    </div>
                    <hr>
                    <div>
                        <h6 class="text-uppercase text-muted mb-2"><i class="bi bi-images me-2"></i>Evidence Files</h6>
                    ${evidenceHtml}
                        <h6 class="text-uppercase text-muted mt-3 mb-2"><i class="bi bi-camera-video me-2"></i>Dashcam Footage</h6>
                        <p>${claim.dashcam_footage ? `<a href='uploads/claims/${claim.dashcam_footage}' target='_blank' class='btn btn-sm btn-outline-primary'><i class='bi bi-camera-video'></i> View Dashcam</a>` : 'None'}</p>
                    </div>
                </div>
            </div>
        `;
            $('#claimDetailsContent').html(html);
            $('#claimDetailsModal').modal('show');
            renderStatusTracker(claim.status); // This updates the right column tracker
        } else {
            alert('Failed to load claim details.');
        }
    },
    error: function(xhr) {
        alert('Error loading claim details: ' + xhr.responseText);
    }
});
});
// Mark Reviewed handler
$('#internal-review').on('click', '.mark-reviewed-btn', function() {
var claimId = $(this).data('id');
if (!confirm('Are you sure you want to mark this claim as reviewed?')) {
    return;
}
$.ajax({
    url: 'api/claims.php',
    type: 'POST',
    data: {
        action: 'update_status',
        id: claimId,
        status: 'reviewed'
    },
    success: function(response) {
        alert('Claim marked as reviewed!');
        if ($('#claimDetailsModal').hasClass('show')) {
            renderStatusTracker('reviewed');
            $('#claimDetailsContent').find('p:contains("Status:")').html('<strong>Status:</strong> reviewed');
        }
        loadInternalReviewClaims();
    },
    error: function(xhr) {
        alert('Error updating claim status: ' + xhr.responseText);
    }
});
});

// In the <script> section, add the renderStatusTracker function
function renderStatusTracker(currentStatus, selector = '#statusTracker') {
const statuses = [{
        key: 'submitted',
        label: 'Submitted'
    },
    {
        key: 'reviewed',
        label: 'Reviewed'
    },
    {
        key: 'filed',
        label: 'Filed'
    },
    {
        key: 'in_progress',
        label: 'In Progress'
    },
    {
        key: 'settled',
        label: 'Settled'
    }
];
let found = false;
let html = '';
statuses.forEach((status, idx) => {
    let stepClass = '';
    if (status.key === currentStatus) {
        stepClass = 'status-step active';
        found = true;
    } else if (!found) {
        stepClass = 'status-step completed';
    } else {
        stepClass = 'status-step';
    }
    html += `
    <div class="${stepClass}">
        <div class="status-circle">${stepClass.includes('completed') ? '✓' : (idx + 1)}</div>
        <div class="status-label">${status.label}</div>
    </div>
`;
});
$(selector).html(html);
}

// In the Internal Review tab, update the status tracker when a card is clicked (except on a button)
$('#internal-review').on('click', '.list-group-item', function(e) {
// Prevent if a button inside the card was clicked
if ($(e.target).is('button') || $(e.target).closest('button').length) return;
var claimId = $(this).find('.see-more-btn').data('id');
if (claimId) {
    $.ajax({
        url: 'api/claims.php',
        type: 'GET',
        data: {
            id: claimId
        },
        dataType: 'json',
        success: function(response) {
            if (response.success && response.claim) {
                renderStatusTracker(response.claim.status);
            }
        }
    });
}
});

// Enhanced Claim Filing form: validation, summary, confirmation before submit (now with modal)
let claimFilingFormData = null; // To store form data between modal and submit
$('#claimFilingForm').on('submit', function(e) {
e.preventDefault();
var form = this;
var formData = new FormData(form);
// Client-side validation
var claimId = formData.get('claim_id');
var provider = formData.get('insurance_provider');
var claimNumber = formData.get('insurance_claim_number');
var file = formData.get('claims_sent');
if (!claimId || !provider || !claimNumber || !file) {
    alert('Please fill in all required fields and upload the claim document.');
    return;
}
// Build summary for modal
var adjusterMessages = formData.get('adjuster_messages') || '';
var summaryHtml = `
<p><strong>Claim ID:</strong> ${claimId}</p>
<p><strong>Insurance Provider:</strong> ${provider}</p>
<p><strong>Insurance Claim Number:</strong> ${claimNumber}</p>
${adjusterMessages ? `<p><strong>Adjuster Messages:</strong> ${adjusterMessages}</p>` : ''}
<p><strong>Document:</strong> ${file && file.name ? file.name : '[file attached]'}</p>
<p class="text-danger">Do you want to submit this claim filing?</p>
`;
$('#claimFilingReviewBody').html(summaryHtml);
claimFilingFormData = formData; // Store for use on confirm
var reviewModal = new bootstrap.Modal(document.getElementById('claimFilingReviewModal'));
reviewModal.show();
});
// Handle confirm in modal
$('#confirmClaimFilingBtn').on('click', function() {
if (!claimFilingFormData) return;
claimFilingFormData.append('action', 'file_claim');
$.ajax({
    url: 'api/claims.php',
    type: 'POST',
    data: claimFilingFormData,
    processData: false,
    contentType: false,
    success: function(response) {
        try {
            var res = typeof response === 'string' ? JSON.parse(response) : response;
        } catch {
            var res = response;
        }
        if (res.success) {
            alert('Claim filed successfully!');
            $('#claimFilingForm')[0].reset();
            var reviewModalEl = document.getElementById('claimFilingReviewModal');
            var reviewModal = bootstrap.Modal.getInstance(reviewModalEl);
            if (reviewModal) reviewModal.hide();
            showLastFilingSummary(res.filing);
        } else {
            alert('Failed to file claim.');
        }
    },
    error: function(xhr) {
        alert('Error filing claim: ' + xhr.responseText);
    }
});
claimFilingFormData = null;
});

// Dynamically populate the Claim Filing dropdown with reviewed claims
$('button[data-bs-target="#claim-filing"]').on('shown.bs.tab', function() {
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        status: 'reviewed'
    },
    dataType: 'json',
    success: function(response) {
        var select = $('#claimFilingForm select[name="claim_id"]');
        select.empty();
        select.append('<option value="">Select Reviewed Claim</option>');
        if (response.success && response.claims) {
            response.claims.forEach(function(claim) {
                var label = `#${claim.id} - ${claim.driver_name || ''} ${claim.last_name || ''} (${claim.claim_type || ''})`;
                select.append(`<option value="${claim.id}">${label}</option>`);
            });
        }
    }
});
});

// When a claim is selected in the Claim Filing form, populate the Insurance Provider dropdown
$('#claimFilingForm select[name="claim_id"]').on('change', function() {
var claimId = $(this).val();
if (!claimId) return;
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        id: claimId
    },
    dataType: 'json',
    success: function(response) {
        if (response.success && response.claim) {
            var provider = response.claim.insurance_provider || '';
            var select = $('#claimFilingForm select[name="insurance_provider"]');
            if (provider) {
                var found = false;
                select.find('option').each(function() {
                    if ($(this).val() === provider) {
                        found = true;
                        return false;
                    }
                });
                if (!found) {
                    select.append($('<option>', {
                        value: provider,
                        text: provider
                    }));
                }
                select.val(provider);
            } else {
                select.val('');
            }
            // --- Auto-fill vehicle field ---
            var vehicle = response.claim.vehicle_id || '';
            $('#claimFilingForm input[name="vehicle_id"]').val(vehicle);
        }
    }
});
});

// Follow-up Tracker Functions
function loadFollowups() {
$.ajax({
    url: 'api/followups.php',
    type: 'GET',
    dataType: 'json',
    success: function(response) {
        if (response.success && response.followups) {
            var container = $('#followupsList');
            container.empty();
            // In loadFollowups, before rendering followups, remove any previous #followupsSearch input and only inject one search bar above #followupsList:
            $('#followupsSearch').parent().remove();
            container.before('<div class="mb-3"><div class="input-group input-group-lg shadow-sm"><span class="input-group-text bg-gradient-warning text-white border-0 rounded-start-pill"><i class="bi bi-search"></i></span><input type="text" id="followupsSearch" class="form-control border-0 rounded-end-pill" placeholder="Search by claim, type, or notes..." style="background:#f8f9fa;"></div></div>');
            if (response.followups.length === 0) {
                container.append('<div class="alert alert-info">No follow-ups found.</div>');
                return;
            }
            response.followups.forEach(function(followup) {
                var statusClass = '';
                var statusText = '';
                var dueText = '';
                switch (followup.status) {
                    case 'pending':
                        statusClass = 'bg-warning';
                        statusText = 'Pending';
                        dueText = 'Due: ' + followup.due_date;
                        break;
                    case 'in_progress':
                        statusClass = 'bg-info';
                        statusText = 'In Progress';
                        dueText = 'Due: ' + followup.due_date;
                        break;
                    case 'completed':
                        statusClass = 'bg-success';
                        statusText = 'Completed';
                        dueText = 'Completed';
                        break;
                    case 'overdue':
                        statusClass = 'bg-danger';
                        statusText = 'Overdue';
                        dueText = 'Overdue: ' + followup.due_date;
                        break;
                }
                var typeIcon = '';
                switch (followup.followup_type) {
                    case 'email':
                        typeIcon = '<i class="bi bi-envelope"></i> ';
                        break;
                    case 'phone':
                        typeIcon = '<i class="bi bi-telephone"></i> ';
                        break;
                    case 'evidence':
                        typeIcon = '<i class="bi bi-file-earmark"></i> ';
                        break;
                    case 'status':
                        typeIcon = '<i class="bi bi-info-circle"></i> ';
                        break;
                    case 'other':
                        typeIcon = '<i class="bi bi-three-dots"></i> ';
                        break;
                }
                var item = $(`
                <div class="list-group-item">
                    <div class="d-flex w-100 justify-content-between">
                        <h6 class="mb-1">Claim #${followup.claim_id} - ${followup.driver_name || ''} ${followup.last_name || ''}</h6>
                        <span class="badge ${statusClass}">${dueText}</span>
                    </div>
                    <p class="mb-1"><strong>${typeIcon}${followup.followup_type.charAt(0).toUpperCase() + followup.followup_type.slice(1)}:</strong> ${followup.notes}</p>
                    <small class="text-muted">Created: ${followup.created_at}</small>
                    <div class="mt-2">
                        <button class="btn btn-sm btn-success mark-complete-btn" data-id="${followup.id}" data-status="${followup.status}">
                            <i class="bi bi-check-circle"></i> Mark Complete
                        </button>
                        <button class="btn btn-sm btn-danger delete-followup-btn" data-id="${followup.id}">
                            <i class="bi bi-trash"></i> Delete
                        </button>
                    </div>
                </div>
            `);
                container.append(item);
            });
            // Add JS to filter list-group-items:
            $(document).off('input', '#followupsSearch').on('input', '#followupsSearch', function() {
                var q = $(this).val().toLowerCase();
                $('#followupsList .list-group-item').each(function() {
                    var text = $(this).text().toLowerCase();
                    $(this).toggle(text.indexOf(q) !== -1);
                });
            });
        } else {
            $('#followupsList').html('<div class="alert alert-info">No follow-ups found.</div>');
        }
    },
    error: function(xhr) {
        $('#followupsList').html('<div class="alert alert-danger">Error loading follow-ups: ' + xhr.responseText + '</div>');
    }
});
}

// Load claims for the follow-up form dropdown
function loadClaimsForFollowup() {
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    dataType: 'json',
    success: function(response) {
        var select = $('#followupForm select[name="claim_id"]');
        select.empty();
        select.append('<option value="">Select Claim</option>');

        if (response.success && response.claims) {
            response.claims.forEach(function(claim) {
                var label = `#${claim.id} - ${claim.driver_name || ''} ${claim.last_name || ''} (${claim.claim_type || ''})`;
                select.append(`<option value="${claim.id}">${label}</option>`);
            });
        }
    }
});
}

// Handle follow-up form submission
$('#followupForm').on('submit', function(e) {
e.preventDefault();
var formData = new FormData(this);
formData.append('action', 'create');

$.ajax({
    url: 'api/followups.php',
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    success: function(response) {
        if (response.success) {
            alert('Follow-up created successfully!');
            $('#followupForm')[0].reset();
            loadFollowups();
        } else {
            alert('Failed to create follow-up: ' + (response.error || 'Unknown error'));
        }
    },
    error: function(xhr) {
        alert('Error creating follow-up: ' + xhr.responseText);
    }
});
});

// Handle mark complete button
$(document).on('click', '.mark-complete-btn', function() {
var followupId = $(this).data('id');
var currentStatus = $(this).data('status');

if (currentStatus === 'completed') {
    alert('This follow-up is already completed.');
    return;
}

if (!confirm('Mark this follow-up as completed?')) {
    return;
}

$.ajax({
    url: 'api/followups.php',
    type: 'POST',
    data: {
        action: 'update_status',
        followup_id: followupId,
        status: 'completed'
    },
    success: function(response) {
        if (response.success) {
            alert('Follow-up marked as completed!');
            loadFollowups();
        } else {
            alert('Failed to update follow-up: ' + (response.error || 'Unknown error'));
        }
    },
    error: function(xhr) {
        alert('Error updating follow-up: ' + xhr.responseText);
    }
});
});

// Handle delete follow-up button
$(document).on('click', '.delete-followup-btn', function() {
var followupId = $(this).data('id');

if (!confirm('Are you sure you want to delete this follow-up?')) {
    return;
}

$.ajax({
    url: 'api/followups.php',
    type: 'POST',
    data: {
        action: 'delete',
        followup_id: followupId
    },
    success: function(response) {
        if (response.success) {
            alert('Follow-up deleted successfully!');
            loadFollowups();
        } else {
            alert('Failed to delete follow-up: ' + (response.error || 'Unknown error'));
        }
    },
    error: function(xhr) {
        alert('Error deleting follow-up: ' + xhr.responseText);
    }
});
});

// Load follow-ups when the tab is shown
$('button[data-bs-target="#follow-up"]').on('shown.bs.tab', function() {
loadFollowups();
loadClaimsForFollowup();
});

// --- Post-Incident Checklist Dynamic Logic ---
function loadClaimsForPostIncident() {
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        status: 'filed,in_progress,settled'
    },
    dataType: 'json',
    success: function(response) {
        var select = $('#postIncidentChecklistForm select[name="claim_id"]');
        select.empty();
        select.append('<option value="">Select Claim</option>');
        if (response.success && response.claims) {
            response.claims.forEach(function(claim) {
                var label = `#${claim.id} - ${claim.driver_name || ''} ${claim.last_name || ''} (${claim.claim_type || ''})`;
                select.append(`<option value="${claim.id}">${label}</option>`);
            });
        }
    }
});
}

function loadPostIncidentChecklists() {
$.ajax({
    url: 'api/post_incident.php',
    type: 'GET',
    dataType: 'json',
    success: function(response) {
        var $list = $('#postIncidentChecklistList');
        $list.empty();
        if (response.success && response.checklists && response.checklists.length > 0) {
            response.checklists.forEach(function(item) {
                var total = 4;
                var completed = 0;
                if (item.drug_test_completed == 1) completed++;
                if (item.vehicle_inspection_completed == 1) completed++;
                if (item.driver_interview_completed == 1) completed++;
                if (item.safety_training_scheduled == 1) completed++;
                var percent = Math.round((completed / total) * 100);
                var progressBarClass = percent === 100 ? 'bg-success' : (percent >= 50 ? 'bg-info' : 'bg-warning');
                var statusClass = '';
                var statusText = '';
                switch (item.status) {
                    case 'pending':
                        statusClass = 'bg-warning';
                        statusText = 'Pending';
                        break;
                    case 'in_progress':
                        statusClass = 'bg-info';
                        statusText = 'In Progress';
                        break;
                    case 'completed':
                        statusClass = 'bg-success';
                        statusText = 'Completed';
                        break;
                    default:
                        statusClass = 'bg-secondary';
                        statusText = item.status;
                }
                var checklistHtml = `
                <div class=\"list-group-item pi-checklist-card\" data-claim-id=\"${item.claim_id}\">
                    <div class=\"d-flex w-100 justify-content-between\">
                        <h6 class=\"mb-1\">Claim #${item.claim_id} - ${item.driver_name || ''} ${item.last_name || ''} (${item.claim_type || ''})</h6>
                        <span class=\"text-muted\">${item.created_at}</span>
                    </div>
                    <div class=\"mb-2\">
                        <strong>Checklist:</strong>
                        <div class=\"row\">
                            <div class=\"col-6\">
                                <div class=\"form-check mb-2\">
                                    <input class=\"form-check-input pi-check\" type=\"checkbox\" data-field=\"drug_test_completed\" ${item.drug_test_completed == 1 ? 'checked' : ''}>
                                    <label class=\"form-check-label\">Drug Test Completed</label>
                                </div>
                                <div class=\"form-check mb-2\">
                                    <input class=\"form-check-input pi-check\" type=\"checkbox\" data-field=\"vehicle_inspection_completed\" ${item.vehicle_inspection_completed == 1 ? 'checked' : ''}>
                                    <label class=\"form-check-label\">Vehicle Inspection Completed</label>
                                </div>
                            </div>
                            <div class=\"col-6\">
                                <div class=\"form-check mb-2\">
                                    <input class=\"form-check-input pi-check\" type=\"checkbox\" data-field=\"driver_interview_completed\" ${item.driver_interview_completed == 1 ? 'checked' : ''}>
                                    <label class=\"form-check-label\">Driver Interview Completed</label>
                                </div>
                                <div class=\"form-check mb-2\">
                                    <input class=\"form-check-input pi-check\" type=\"checkbox\" data-field=\"safety_training_scheduled\" ${item.safety_training_scheduled == 1 ? 'checked' : ''}>
                                    <label class=\"form-check-label\">Safety Training Scheduled</label>
                                </div>
                            </div>
                        </div>
                        <div class=\"progress mt-2\">
                            <div class=\"progress-bar ${progressBarClass}\" role=\"progressbar\" style=\"width: ${percent}%;\" aria-valuenow=\"${percent}\" aria-valuemin=\"0\" aria-valuemax=\"100\">${percent}%</div>
                        </div>
                        <div class=\"mt-2\">
                            <span class=\"badge ${statusClass}\">${statusText}</span>
                        </div>
                    </div>
                    <div class=\"mb-2\">
                        <strong>Notes:</strong>
                        <textarea class=\"form-control pi-notes\" rows=\"2\">${item.notes ? item.notes.replace(/"/g, '&quot;') : ''}</textarea>
                        <button class=\"btn btn-sm btn-primary mt-2 pi-save-notes\">Save Checklist</button>
                    </div>
                </div>
            `;
                $list.append(checklistHtml);
            });
        } else {
            $list.append('<div class="alert alert-info">No checklists found.</div>');
        }
    },
    error: function() {
        $('#postIncidentChecklistList').html('<div class="alert alert-danger">Error loading checklists.</div>');
    }
});
}
// Handle form submission
$('#postIncidentChecklistForm').on('submit', function(e) {
e.preventDefault();
var formData = $(this).serialize();
$.ajax({
    url: 'api/post_incident.php',
    type: 'POST',
    data: formData,
    success: function(response) {
        if (response.success) {
            alert('Checklist saved!');
            $('#postIncidentChecklistForm')[0].reset();
            loadPostIncidentChecklists();
        } else {
            alert('Failed to save checklist.');
        }
    },
    error: function(xhr) {
        alert('Error saving checklist: ' + xhr.responseText);
    }
});
});
// Load claims and checklists when the tab is shown
$('button[data-bs-target="#post-incident"]').on('shown.bs.tab', function() {
loadClaimsForPostIncident();
loadPostIncidentChecklists();
});

// --- Final Resolution Dynamic Logic ---
function loadFinalResolutions() {
$.ajax({
    url: 'api/final_resolutions.php?action=list',
    type: 'GET',
    dataType: 'json',
    success: function(response) {
        if (response.success && response.resolutions) {
            var container = $('#finalResolutionsList');
            container.empty();
            // In loadFinalResolutions, before injecting the search bar:
            $('#finalResolutionSearch').parent().remove();
            $('#finalResolutionsList').before('<div class="mb-3"><div class="input-group input-group-lg shadow-sm"><span class="input-group-text bg-gradient-success text-white border-0 rounded-start-pill"><i class="bi bi-search"></i></span><input type="text" id="finalResolutionSearch" class="form-control border-0 rounded-end-pill" placeholder="Search by claim, driver, or type..." style="background:#f8f9fa;"></div></div>');
            if (response.resolutions.length === 0) {
                container.append('<div class="alert alert-info">No resolutions found.</div>');
                return;
            }
            response.resolutions.forEach(function(resolution) {
                // Only show if claim_status is not 'rejected'
                if (resolution.claim_status && resolution.claim_status.toLowerCase() === 'rejected') return;
                var preventabilityClass = '';
                switch (resolution.preventability) {
                    case 'preventable':
                        preventabilityClass = 'bg-danger';
                        break;
                    case 'non_preventable':
                        preventabilityClass = 'bg-success';
                        break;
                    case 'questionable':
                        preventabilityClass = 'bg-warning';
                        break;
                }
                var item = $(`
                <div class="list-group-item">
                    <div class="d-flex w-100 justify-content-between">
                        <h6 class="mb-1">Claim #${resolution.claim_id} - ${resolution.driver_name || ''} ${resolution.last_name || ''}</h6>
                        <span class="badge bg-success">Settlement: $${parseFloat(resolution.settlement_amount).toLocaleString()}</span>
                    </div>
                    <p class="mb-1">${resolution.claim_type || ''} - Original Amount: $${parseFloat(resolution.original_amount || 0).toLocaleString()}</p>
                    <p class="mb-1">Preventability: <span class="badge ${preventabilityClass}">${resolution.preventability.charAt(0).toUpperCase() + resolution.preventability.slice(1).replace('_', ' ')}</span></p>
                    <small class="text-muted">Resolved: ${resolution.resolution_date}</small>
                    <div class="mt-2">
                        <button class="btn btn-sm btn-primary view-resolution-btn" data-id="${resolution.id}">
                            <i class="bi bi-eye"></i> View Details
                        </button>
                        <button class="btn btn-sm btn-info view-docs-btn" data-id="${resolution.id}" data-docs="${resolution.settlement_docs || ''}">
                            <i class="bi bi-file-earmark"></i> View Documents
                        </button>
                        <button class="btn btn-sm btn-danger delete-resolution-btn" data-id="${resolution.id}">
                            <i class="bi bi-trash"></i> Delete
                        </button>
                        <button class="btn btn-sm btn-warning reject-claim-btn" data-claim-id="${resolution.claim_id}">
                            <i class="bi bi-x-circle"></i> Reject
                        </button>
                    </div>
                </div>
            `);
                container.append(item);
            });
            // Add JS to filter list-group-items:
            $(document).off('input', '#finalResolutionSearch').on('input', '#finalResolutionSearch', function() {
                var q = $(this).val().toLowerCase();
                $('#finalResolutionsList .list-group-item').each(function() {
                    var text = $(this).text().toLowerCase();
                    $(this).toggle(text.indexOf(q) !== -1);
                });
            });
        } else {
            $('#finalResolutionsList').html('<div class="alert alert-info">No resolutions found.</div>');
        }
    },
    error: function(xhr) {
        $('#finalResolutionsList').html('<div class="alert alert-danger">Error loading resolutions: ' + xhr.responseText + '</div>');
    }
});
}

// Load claims for the settlement form dropdown
function loadClaimsForSettlement() {
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        status: 'in_progress'
    }, // Only show claims that are in progress
    dataType: 'json',
    success: function(response) {
        var select = $('#settlementForm select[name="claim_id"]');
        select.empty();
        select.append('<option value="">Select Claim</option>');

        if (response.success && response.claims) {
            response.claims.forEach(function(claim) {
                var label = `#${claim.id} - ${claim.driver_name || ''} ${claim.last_name || ''} (${claim.claim_type || ''}) - $${parseFloat(claim.claim_amount || 0).toLocaleString()}`;
                select.append(`<option value="${claim.id}">${label}</option>`);
            });
        }
    }
});
}

// Handle settlement form submission
$('#settlementForm').on('submit', function(e) {
e.preventDefault();
var formData = new FormData(this);
formData.append('action', 'create');

$.ajax({
    url: 'api/final_resolutions.php',
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    success: function(response) {
        if (response.success) {
            alert('Resolution created successfully!');
            $('#settlementForm')[0].reset();
            loadFinalResolutions();
            loadClaimsForSettlement();
        } else {
            alert('Failed to create resolution: ' + (response.error || 'Unknown error'));
        }
    },
    error: function(xhr) {
        alert('Error creating resolution: ' + xhr.responseText);
    }
});
});

// Handle view resolution details
$(document).on('click', '.view-resolution-btn', function() {
var resolutionId = $(this).data('id');
$.ajax({
    url: 'api/final_resolutions.php?action=get&id=' + resolutionId,
    type: 'GET',
    dataType: 'json',
    success: function(response) {
        if (response.success && response.resolution) {
            var resolution = response.resolution;
            var preventabilityClass = '';
            switch (resolution.preventability) {
                case 'preventable':
                    preventabilityClass = 'bg-danger';
                    break;
                case 'non_preventable':
                    preventabilityClass = 'bg-success';
                    break;
                case 'questionable':
                    preventabilityClass = 'bg-warning';
                    break;
            }
            var html = `
            <div class="card shadow border-0 mb-3">
                <div class="card-header bg-gradient-primary text-white d-flex align-items-center">
                    <i class="bi bi-file-earmark-text me-2"></i>
                    <span class="fw-bold">Final Resolution Details</span>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="text-uppercase text-muted mb-2">Claim Information</h6>
                            <p><span class="fw-bold">Claim ID:</span> <span class="badge bg-secondary">#${resolution.claim_id}</span></p>
                            <p><span class="fw-bold">Driver:</span> <i class="bi bi-person-circle"></i> ${resolution.driver_name || ''} ${resolution.last_name || ''}</p>
                            <p><span class="fw-bold">Claim Type:</span> <span class="badge bg-info text-dark">${resolution.claim_type || ''}</span></p>
                            <p><span class="fw-bold">Incident Date:</span> <i class="bi bi-calendar-event"></i> ${resolution.incident_date || ''}</p>
                            <p><span class="fw-bold">Original Amount:</span> <span class="badge bg-warning text-dark">$${parseFloat(resolution.original_amount || 0).toLocaleString()}</span></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-uppercase text-muted mb-2">Settlement Details</h6>
                            <p><span class="fw-bold">Settlement Amount:</span> <span class="badge bg-success">$${parseFloat(resolution.settlement_amount).toLocaleString()}</span></p>
                            <p><span class="fw-bold">Preventability:</span> <span class="badge ${preventabilityClass}">${resolution.preventability.charAt(0).toUpperCase() + resolution.preventability.slice(1).replace('_', ' ')}</span></p>
                            <p><span class="fw-bold">Resolution Date:</span> <i class="bi bi-calendar-check"></i> ${resolution.resolution_date}</p>
                            <p><span class="fw-bold">Documents:</span> ${resolution.settlement_docs ? '<a href="uploads/resolutions/' + resolution.settlement_docs + '" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-arrow-down"></i> View Document</a>' : '<span class="text-muted">None</span>'}</p>
                        </div>
                    </div>
                    <hr>
                    <div>
                        <h6 class="text-uppercase text-muted mb-2"><i class="bi bi-lightbulb me-2"></i>Prevention Notes</h6>
                        <p class="mb-0">${resolution.prevention_notes ? resolution.prevention_notes : '<span class="text-muted">No notes provided</span>'}</p>
                    </div>
                </div>
            </div>
        `;
            $('#claimDetailsContent').html(html);
            $('#claimDetailsModal').modal('show');
        } else {
            alert('Failed to load resolution details.');
        }
    },
    error: function(xhr) {
        alert('Error loading resolution details: ' + xhr.responseText);
    }
});
});

// Handle view documents
$(document).on('click', '.view-docs-btn', function() {
var docs = $(this).data('docs');
if (docs) {
    window.open('uploads/resolutions/' + docs, '_blank');
} else {
    alert('No documents available for this resolution.');
}
});

// Handle delete resolution
$(document).on('click', '.delete-resolution-btn', function() {
var resolutionId = $(this).data('id');

if (!confirm('Are you sure you want to delete this resolution? This will also revert the claim status to "In Progress".')) {
    return;
}

$.ajax({
    url: 'api/final_resolutions.php',
    type: 'POST',
    data: {
        action: 'delete',
        id: resolutionId
    },
    success: function(response) {
        if (response.success) {
            alert('Resolution deleted successfully!');
            loadFinalResolutions();
            loadClaimsForSettlement();
        } else {
            alert('Failed to delete resolution: ' + (response.error || 'Unknown error'));
        }
    },
    error: function(xhr) {
        alert('Error deleting resolution: ' + xhr.responseText);
    }
});
});

// Load resolutions when the tab is shown
$('button[data-bs-target="#final-resolution"]').on('shown.bs.tab', function() {
loadFinalResolutions();
loadClaimsForSettlement();
});

// --- Dynamic Claim Filing Log ---
function showLastFilingSummary(filing) {
if (!filing) {
    $('#lastFilingSummary').html('');
    return;
}
var statusBadge = filing.status === 'Filed' ? '<span class="badge bg-success">Filed</span>' : '<span class="badge bg-danger">Failed</span>';
var notes = '';
if (filing.insurance_claim_number) notes += `<br><strong>Claim number:</strong> ${filing.insurance_claim_number}`;
if (filing.adjuster_messages) notes += `<br><strong>Adjuster:</strong> ${filing.adjuster_messages}`;
if (filing.claims_sent) notes += `<br><a href='uploads/claims/${filing.claims_sent}' target='_blank'>View Document</a>`;
var html = `
<div class="alert alert-success">
    <strong>Claim Filing Successful!</strong><br>
    <strong>Date/Time:</strong> ${filing.filed_at || ''}<br>
    <strong>Claim ID:</strong> #${filing.claim_id}<br>
    <strong>Insurance Provider:</strong> ${filing.insurance_provider || ''}<br>
    <strong>Status:</strong> ${statusBadge}
    ${notes}
</div>
`;
$('#lastFilingSummary').html(html);
}

function fetchAndShowLastFiling(claimId) {
if (!claimId) return;
$.ajax({
    url: 'api/claim_filings.php?claim_id=' + claimId,
    type: 'GET',
    dataType: 'json',
    success: function(response) {
        if (response.success && response.filings && response.filings.length > 0) {
            showLastFilingSummary(response.filings[0]);
        } else {
            showLastFilingSummary(null);
        }
    },
    error: function() {
        showLastFilingSummary(null);
    }
});
}
// After successful claim filing, show the summary
$('#claimFilingForm').on('submit', function(e) {
var form = this;
setTimeout(function() {
    var claimId = $(form).find('[name="claim_id"]').val();
    fetchAndShowLastFiling(claimId);
}, 1000);
});

// Add event delegation for checkbox and notes save
$(document).on('change', '.pi-check', function() {
var $card = $(this).closest('.pi-checklist-card');
var claimId = $card.data('claim-id');
var field = $(this).data('field');
var value = $(this).is(':checked') ? 1 : 0;
var data = {
    claim_id: claimId
};
var total = 4,
    completed = 0;
$card.find('.pi-check').each(function() {
    var f = $(this).data('field');
    var checked = $(this).is(':checked') ? 1 : 0;
    data[f] = checked;
    if (checked) completed++;
});
data['notes'] = $card.find('.pi-notes').val();
if (completed === total) {
    data['status'] = 'in_progress';
}
$.ajax({
    url: 'api/post_incident.php',
    type: 'POST',
    data: data,
    success: function(response) {
        try {
            var res = typeof response === 'string' ? JSON.parse(response) : response;
            if (res.success) {
                showPIChecklistAlert('success', 'Checklist saved!');
            } else {
                showPIChecklistAlert('danger', res.error || 'Failed to save checklist.');
            }
        } catch (e) {
            showPIChecklistAlert('danger', 'Unexpected error saving checklist.');
        }
        loadPostIncidentChecklists();
    },
    error: function(xhr) {
        showPIChecklistAlert('danger', 'Error saving checklist: ' + xhr.responseText);
    }
});
});
$(document).on('click', '.pi-save-notes', function(e) {
e.preventDefault();
var $card = $(this).closest('.pi-checklist-card');
var claimId = $card.data('claim-id');
var data = {
    claim_id: claimId
};
var total = 4,
    completed = 0;
$card.find('.pi-check').each(function() {
    var f = $(this).data('field');
    var checked = $(this).is(':checked') ? 1 : 0;
    data[f] = checked;
    if (checked) completed++;
});
data['notes'] = $card.find('.pi-notes').val();
if (completed === total) {
    data['status'] = 'in_progress';
}
$.ajax({
    url: 'api/post_incident.php',
    type: 'POST',
    data: data,
    success: function(response) {
        try {
            var res = typeof response === 'string' ? JSON.parse(response) : response;
            if (res.success) {
                showPIChecklistAlert('success', 'Checklist saved!');
            } else {
                showPIChecklistAlert('danger', res.error || 'Failed to save checklist.');
            }
        } catch (e) {
            showPIChecklistAlert('danger', 'Unexpected error saving checklist.');
        }
        loadPostIncidentChecklists();
    },
    error: function(xhr) {
        showPIChecklistAlert('danger', 'Error saving checklist: ' + xhr.responseText);
    }
});
});

// Add alert logic to checklist save handlers
function showPIChecklistAlert(type, message) {
var $container = $('#piChecklistAlertContainer');
$container.empty();
var $alert = $(`<div class=\"alert alert-${type} alert-dismissible fade show\" role=\"alert\">${message}<button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button></div>`);
$container.append($alert);
setTimeout(function() {
    $alert.alert('close');
}, 2500);
}
$(document).on('change', '.pi-check', function() {
var $card = $(this).closest('.pi-checklist-card');
var claimId = $card.data('claim-id');
var field = $(this).data('field');
var value = $(this).is(':checked') ? 1 : 0;
var data = {
    claim_id: claimId
};
var total = 4,
    completed = 0;
$card.find('.pi-check').each(function() {
    var f = $(this).data('field');
    var checked = $(this).is(':checked') ? 1 : 0;
    data[f] = checked;
    if (checked) completed++;
});
data['notes'] = $card.find('.pi-notes').val();
if (completed === total) {
    data['status'] = 'in_progress';
}
$.ajax({
    url: 'api/post_incident.php',
    type: 'POST',
    data: data,
    success: function(response) {
        try {
            var res = typeof response === 'string' ? JSON.parse(response) : response;
            if (res.success) {
                showPIChecklistAlert('success', 'Checklist saved!');
            } else {
                showPIChecklistAlert('danger', res.error || 'Failed to save checklist.');
            }
        } catch (e) {
            showPIChecklistAlert('danger', 'Unexpected error saving checklist.');
        }
        loadPostIncidentChecklists();
    },
    error: function(xhr) {
        showPIChecklistAlert('danger', 'Error saving checklist: ' + xhr.responseText);
    }
});
});
$(document).on('click', '.pi-save-notes', function(e) {
e.preventDefault();
var $card = $(this).closest('.pi-checklist-card');
var claimId = $card.data('claim-id');
var data = {
    claim_id: claimId
};
var total = 4,
    completed = 0;
$card.find('.pi-check').each(function() {
    var f = $(this).data('field');
    var checked = $(this).is(':checked') ? 1 : 0;
    data[f] = checked;
    if (checked) completed++;
});
data['notes'] = $card.find('.pi-notes').val();
if (completed === total) {
    data['status'] = 'in_progress';
}
$.ajax({
    url: 'api/post_incident.php',
    type: 'POST',
    data: data,
    success: function(response) {
        try {
            var res = typeof response === 'string' ? JSON.parse(response) : response;
            if (res.success) {
                showPIChecklistAlert('success', 'Checklist saved!');
            } else {
                showPIChecklistAlert('danger', res.error || 'Failed to save checklist.');
            }
        } catch (e) {
            showPIChecklistAlert('danger', 'Unexpected error saving checklist.');
        }
        loadPostIncidentChecklists();
    },
    error: function(xhr) {
        showPIChecklistAlert('danger', 'Error saving checklist: ' + xhr.responseText);
    }
});
});

// Add JS to filter checklist cards as user types
$(document).on('input', '#piChecklistSearch', function() {
var q = $(this).val().toLowerCase();
$('#postIncidentChecklistList .list-group-item').each(function() {
    var text = $(this).text().toLowerCase();
    $(this).toggle(text.indexOf(q) !== -1);
});
});

// 1. Replace the static list in the Final Claim Evaluation tab with a dynamic list
$('button[data-bs-target="#evaluation"]').on('shown.bs.tab', function() {
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        status: 'settled'
    },
    dataType: 'json',
    success: function(response) {
        var $list = $('#evaluation .list-group');
        $list.empty();
        if (response.success && response.claims && response.claims.length > 0) {
            response.claims.forEach(function(claim) {
                var label = `Claim #${claim.id}`;
                var driver = `${claim.driver_name || ''} ${claim.last_name || ''}`;
                var type = claim.claim_type || '';
                var amount = claim.claim_amount ? `$${parseFloat(claim.claim_amount).toLocaleString()}` : '';
                var date = claim.incident_date || '';
                var item = $(
                    `<a href="#" class="list-group-item list-group-item-action" data-claim-id="${claim.id}">
                    <div class="d-flex w-100 justify-content-between">
                        <h6 class="mb-1">${label}</h6>
                        <small class="text-muted">${date}</small>
                    </div>
                    <p class="mb-1">${driver} - ${type}</p>
                    <small class="text-muted">Amount: ${amount}</small>
                </a>`
                );
                $list.append(item);
            });
        } else {
            $list.append('<div class="alert alert-info">No claims found for final evaluation.</div>');
        }
    }
});
});
// 2. Add click handler for dynamic claim list
$(document).on('click', '#evaluation .list-group-item', function(e) {
e.preventDefault();
var claimId = $(this).data('claim-id');
loadEvaluationDetails(claimId);
});
// 3. Implement loadEvaluationDetails function
function loadEvaluationDetails(claimId) {
if (!claimId) return;
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        id: claimId
    },
    dataType: 'json',
    success: function(response) {
        if (response.success && response.claim) {
            var claim = response.claim;
            var evidenceHtml = '';
            if (claim.evidence_files) {
                try {
                    var files = JSON.parse(claim.evidence_files);
                    if (Array.isArray(files) && files.length > 0) {
                        evidenceHtml = '<div class="row">';
                        files.forEach(function(file) {
                            var ext = file.split('.').pop().toLowerCase();
                            var fileUrl = 'uploads/claims/' + file;
                            if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                                evidenceHtml += `<div class='col-6 mb-2'><a href='${fileUrl}' target='_blank'><img src='${fileUrl}' alt='evidence' class='img-fluid rounded border' style='max-height:300px;cursor:pointer;'></a></div>`;
                            } else if (["mp4", "webm", "ogg"].includes(ext)) {
                                evidenceHtml += `<div class='col-12 mb-2'><video src='${fileUrl}' controls style='max-width:100%;max-height:180px;'></video></div>`;
                            } else {
                                evidenceHtml += `<div class='col-12 mb-2'><a href='${fileUrl}' target='_blank'>${file}</a></div>`;
                            }
                        });
                        evidenceHtml += '</div>';
                    } else {
                        evidenceHtml = 'None';
                    }
                } catch {
                    evidenceHtml = 'None';
                }
            } else {
                evidenceHtml = 'None';
            }
            var html = `
            <div class=\"card shadow border-0 mb-3\">
                <div class=\"card-header bg-gradient-primary text-white d-flex align-items-center\">
                    <i class=\"bi bi-file-earmark-text me-2\"></i>
                    <span class=\"fw-bold\">Final Claim Evaluation</span>
                </div>
                <div class=\"card-body\">
                    <div class=\"row g-4\">
                        <div class=\"col-md-6\">
                            <h6 class=\"text-uppercase text-muted mb-2\">Claim Information</h6>
                            <p><span class=\"fw-bold\">Claim ID:</span> <span class=\"badge bg-secondary\">#${claim.id}</span></p>
                            <p><span class="fw-bold">Internal Claim Number:</span> ${claim.claim_number || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Insurance Claim Number:</span> ${claim.insurance_claim_number || '<span class="text-muted">None</span>'}</p>
                            <p><span class=\"fw-bold\">Driver:</span> <i class=\"bi bi-person-circle\"></i> ${claim.driver_name || ''} ${claim.last_name || ''}</p>
                            <p><span class=\"fw-bold\">Claim Type:</span> <span class=\"badge bg-info text-dark\">${claim.claim_type || ''}</span></p>
                            <p><span class=\"fw-bold\">Status:</span> <span class=\"badge bg-warning text-dark\">${claim.status ? claim.status.charAt(0).toUpperCase() + claim.status.slice(1).replace('_',' ') : ''}</span></p>
                            <p><span class=\"fw-bold\">Incident Date:</span> <i class=\"bi bi-calendar-event\"></i> ${claim.incident_date || ''} ${claim.incident_time || ''}</p>
                            <p><span class=\"fw-bold\">Vehicle:</span> <span class=\"badge bg-light text-dark\">${claim.vehicle_id || ''}</span></p>
                            <p><span class=\"fw-bold\">Insurance Provider:</span> <span class=\"badge bg-light text-dark\">${claim.insurance_provider || ''}</span></p>
                            <p><span class=\"fw-bold\">Policy Number:</span> <span class=\"badge bg-light text-dark\">${claim.policy_number || ''}</span></p>
                            <p><span class=\"fw-bold\">Deductible:</span> <span class=\"badge bg-light text-dark\">$${parseFloat(claim.deductible || 0).toLocaleString()}</span></p>
                        </div>
                        <div class=\"col-md-6\">
                            <h6 class=\"text-uppercase text-muted mb-2\">Incident Details</h6>
                            <p><span class=\"fw-bold\">Location:</span> <i class=\"bi bi-geo-alt\"></i> ${claim.location}</p>
                            <p><span class=\"fw-bold\">Amount:</span> <span class=\"badge bg-warning text-dark\">$${parseFloat(claim.claim_amount).toLocaleString()}</span></p>
                            <p><span class=\"fw-bold\">Police Report:</span> ${claim.police_report || '<span class=\"text-muted\">None</span>'}</p>
                            <p><span class=\"fw-bold\">Claim Number:</span> ${claim.claim_number || '<span class=\"text-muted">None</span>'}</p>
                            <p><span class=\"fw-bold\">Parties Involved:</span> ${claim.parties_involved || '<span class=\"text-muted">None</span>'}</p>
                            <p><span class=\"fw-bold\">Witnesses:</span> ${claim.witnesses || '<span class=\"text-muted">None</span>'}</p>
                            <p><span class=\"fw-bold\">Description:</span> ${claim.description || '<span class=\"text-muted">None</span>'}</p>
                            <p><span class=\"fw-bold\">Notes:</span> ${claim.notes || '<span class=\"text-muted">None</span>'}</p>
                        </div>
                    </div>
                    <hr>
                    <div>
                        <h6 class=\"text-uppercase text-muted mb-2\"><i class=\"bi bi-images me-2\"></i>Evidence Files</h6>
                        ${evidenceHtml}
                        <h6 class=\"text-uppercase text-muted mt-3 mb-2\"><i class=\"bi bi-camera-video me-2\"></i>Dashcam Footage</h6>
                        <p>${claim.dashcam_footage ? `<a href='uploads/claims/${claim.dashcam_footage}' target='_blank' class='btn btn-sm btn-outline-primary'><i class='bi bi-camera-video'></i> View Dashcam</a>` : 'None'}</p>
                    </div>
                </div>
            </div>
        `;
            $('#evaluationDetails').html(html);
        } else {
            $('#evaluationDetails').html('<div class="alert alert-danger">Failed to load claim details.</div>');
        }
    },
    error: function(xhr) {
        $('#evaluationDetails').html('<div class="alert alert-danger">Error loading claim: ' + xhr.responseText + '</div>');
    }
});
}

// 1. Add search bar to the Final Claim Evaluation tab (HTML)
$('#evaluation .card-body .row .col-md-6').first().prepend(`
<div class="mb-3">
<input type="text" id="evaluationSearch" class="form-control" placeholder="Search by claim, driver, or type...">
</div>
`);
// 2. Add JS to filter the claims list in real time
$(document).on('input', '#evaluationSearch', function() {
var q = $(this).val().toLowerCase();
$('#evaluation .list-group .list-group-item').each(function() {
    var text = $(this).text().toLowerCase();
    $(this).toggle(text.indexOf(q) !== -1);
});
});

// Fetch and display only settled claims in the Approved tab
function loadApprovedClaims() {
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        status: 'settled'
    },
    dataType: 'json',
    success: function(response) {
        var container = $('#approved');
        container.empty();
        if (response.success && response.claims && response.claims.length > 0) {
            var table = $('<table class="table table-striped table-bordered"><thead><tr>' +
                '<th>Claim ID</th>' +
                '<th>Driver</th>' +
                '<th>ClaimType</th>' +
                '<th>Amount</th>' +
                '<th>Date</th>' +
                '<th>Vehicle</th>' +
                '<th>Insurance Provider</th>' +
                '<th>Actions</th>' +
                '</tr></thead><tbody></tbody></table>');
            response.claims.forEach(function(claim) {
                var row = $('<tr></tr>');
                row.append('<td>#' + claim.id + '</td>');
                row.append('<td>' + (claim.driver_name || '') + ' ' + (claim.last_name || '') + '</td>');
                row.append('<td>' + (claim.claim_type || '') + '</td>');
                row.append('<td>$' + (claim.claim_amount ? parseFloat(claim.claim_amount).toLocaleString() : '0') + '</td>');
                row.append('<td>' + (claim.incident_date || '') + '</td>');
                row.append('<td>' + (claim.vehicle_id || '') + '</td>');
                row.append('<td>' + (claim.insurance_provider_name || '') + '</td>');
                row.append('<td><button class="btn btn-sm btn-outline-primary see-more-btn" data-id="' + claim.id + '"><i class="bi bi-eye"></i> See More</button></td>');
                table.find('tbody').append(row);
            });
            container.append('<div class="mb-3"><input type="text" id="approvedClaimsSearch" class="form-control" placeholder="Search by claim, driver, provider, or type..."></div>');
            container.append(table);
        } else {
            container.append('<div class="alert alert-info">No settled claims found.</div>');
        }
    }
});
// After appending the table, add JS to filter rows:
$(document).off('input', '#approvedClaimsSearch').on('input', '#approvedClaimsSearch', function() {
    var q = $(this).val().toLowerCase();
    $('#approved table tbody tr').each(function() {
        var text = $(this).text().toLowerCase();
        $(this).toggle(text.indexOf(q) !== -1);
    });
});
}
// Load approved claims when the Approved tab is shown
$('button[data-bs-target="#approved"]').on('shown.bs.tab', function() {
loadApprovedClaims();
});

// Delegate See More button in the Approved tab to show claim details
$('#approved').on('click', '.see-more-btn', function() {
var claimId = $(this).data('id');
$.ajax({
    url: 'api/claims.php',
    type: 'GET',
    data: {
        id: claimId
    },
    dataType: 'json',
    success: function(response) {
        if (response.success && response.claim) {
            var claim = response.claim;
            var evidenceHtml = '';
            if (claim.evidence_files) {
                try {
                    var files = JSON.parse(claim.evidence_files);
                    if (Array.isArray(files) && files.length > 0) {
                        evidenceHtml = '<div class="row">';
                        files.forEach(function(file) {
                            var ext = file.split('.').pop().toLowerCase();
                            var fileUrl = 'uploads/claims/' + file;
                            if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                                evidenceHtml += `<div class='col-6 mb-2'><a href='${fileUrl}' target='_blank'><img src='${fileUrl}' alt='evidence' class='img-fluid rounded border' style='max-height:300px;cursor:pointer;'></a></div>`;
                            } else if (["mp4", "webm", "ogg"].includes(ext)) {
                                evidenceHtml += `<div class='col-12 mb-2'><video src='${fileUrl}' controls style='max-width:100%;max-height:180px;'></video></div>`;
                            } else {
                                evidenceHtml += `<div class='col-12 mb-2'><a href='${fileUrl}' target='_blank'>${file}</a></div>`;
                            }
                        });
                        evidenceHtml += '</div>';
                    } else {
                        evidenceHtml = 'None';
                    }
                } catch {
                    evidenceHtml = 'None';
                }
            } else {
                evidenceHtml = 'None';
            }
            var html = `
            <div class="card shadow border-0 mb-3">
                <div class="card-header bg-gradient-primary text-white d-flex align-items-center">
                    <i class="bi bi-file-earmark-text me-2"></i>
                    <span class="fw-bold">Claim Details</span>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                <div class="col-md-6">
                            <h6 class="text-uppercase text-muted mb-2">Claim Information</h6>
                            <p><span class="fw-bold">Claim ID:</span> <span class="badge bg-secondary">#${claim.id}</span></p>
                            <p><span class="fw-bold">Driver:</span> <i class="bi bi-person-circle"></i> ${claim.driver_name || ''} ${claim.last_name || ''}</p>
                            <p><span class="fw-bold">Claim Type:</span> <span class="badge bg-info text-dark">${claim.claim_type || ''}</span></p>
                            <p><span class="fw-bold">Status:</span> <span class="badge bg-warning text-dark">${claim.status ? claim.status.charAt(0).toUpperCase() + claim.status.slice(1).replace('_',' ') : ''}</span></p>
                            <p><span class="fw-bold">Incident Date:</span> <i class="bi bi-calendar-event"></i> ${claim.incident_date || ''} ${claim.incident_time || ''}</p>
                            <p><span class="fw-bold">Vehicle:</span> <span class="badge bg-light text-dark">${claim.vehicle_id || ''}</span></p>
                            <p><span class="fw-bold">Insurance Provider:</span> <span class="badge bg-light text-dark">${claim.insurance_provider || ''}</span></p>
                            <p><span class="fw-bold">Policy Number:</span> <span class="badge bg-light text-dark">${claim.policy_number || ''}</span></p>
                            <p><span class="fw-bold">Deductible:</span> <span class="badge bg-light text-dark">$${parseFloat(claim.deductible || 0).toLocaleString()}</span></p>
                </div>
                <div class="col-md-6">
                            <h6 class="text-uppercase text-muted mb-2">Incident Details</h6>
                            <p><span class="fw-bold">Location:</span> <i class="bi bi-geo-alt"></i> ${claim.location}</p>
                            <p><span class="fw-bold">Amount:</span> <span class="badge bg-warning text-dark">$${parseFloat(claim.claim_amount).toLocaleString()}</span></p>
                            <p><span class="fw-bold">Police Report:</span> ${claim.police_report || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Claim Number:</span> ${claim.claim_number || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Parties Involved:</span> ${claim.parties_involved || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Witnesses:</span> ${claim.witnesses || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Description:</span> ${claim.description || '<span class="text-muted">None</span>'}</p>
                            <p><span class="fw-bold">Notes:</span> ${claim.notes || '<span class="text-muted">None</span>'}</p>
                </div>
            </div>
            <hr>
            <div>
                <h6 class="text-uppercase text-muted mb-2"><i class="bi bi-images me-2"></i>Evidence Files</h6>
            ${evidenceHtml}
                <h6 class="text-uppercase text-muted mt-3 mb-2"><i class="bi bi-camera-video me-2"></i>Dashcam Footage</h6>
                <p>${claim.dashcam_footage ? `<a href='uploads/claims/${claim.dashcam_footage}' target='_blank' class='btn btn-sm btn-outline-primary'><i class='bi bi-camera-video'></i> View Dashcam</a>` : 'None'}</p>
            </div>
        </div>
    </div>
`;
            $('#claimDetailsContent').html(html);
            $('#claimDetailsModal').modal('show');
        } else {
            alert('Failed to load claim details.');
        }
    },
    error: function(xhr) {
        alert('Error loading claim: ' + xhr.responseText);
    }
});
});

// Show/hide 'Other' claim type input in New Claim modal
$('#newClaimTypeSelect').on('change', function() {
if ($(this).val() === 'Other') {
    $('#claimTypeOtherInput').show().attr('required', true);
} else {
    $('#claimTypeOtherInput').hide().val('').removeAttr('required');
}
});
// On form submit, if 'Other' is selected, use the value from the input
$('#newClaimModal form').on('submit', function(e) {
var claimType = $('#newClaimTypeSelect').val();
if (claimType === 'Other') {
    var otherVal = $('#claimTypeOtherInput').val();
    if (otherVal) {
        // Replace the claim_type value with the custom one
        $(this).find('[name="claim_type"]').val(otherVal);
    }
}
});

// Show/hide 'Other' claim type input in Edit Claim modal
$('#editClaimType').on('change', function() {
if ($(this).val().toLowerCase() === 'other') {
    $('#editClaimTypeOtherInput').show().attr('required', true);
} else {
    $('#editClaimTypeOtherInput').hide().val('').removeAttr('required');
}
});
// On edit form submit, if 'Other' is selected, use the value from the input
$('#editClaimForm').on('submit', function(e) {
var claimType = $('#editClaimType').val();
if (claimType.toLowerCase() === 'other') {
    var otherVal = $('#editClaimTypeOtherInput').val();
    if (otherVal) {
        $(this).find('[name="claim_type"]').val(otherVal);
    }
}
});
// When opening the edit modal, show the input if needed
$('#editClaimModal').on('show.bs.modal', function() {
var val = $('#editClaimType').val();
if (val && val.toLowerCase() === 'other') {
    $('#editClaimTypeOtherInput').show().attr('required', true);
} else {
    $('#editClaimTypeOtherInput').hide().val('').removeAttr('required');
}
});
});

// Add handler for Reject button
$(document).on('click', '.reject-claim-btn', function() {
var claimId = $(this).data('claim-id');
if (!claimId) return;
if (!confirm('Are you sure you want to reject this claim? This action cannot be undone.')) return;
$.ajax({
url: 'api/claims.php',
type: 'POST',
data: {
    action: 'update_status',
    id: claimId,
    status: 'rejected'
},
success: function(response) {
    try {
        var res = typeof response === 'string' ? JSON.parse(response) : response;
    } catch {
        var res = response;
    }
    if (res.success) {
        alert('Claim rejected successfully!');
        loadFinalResolutions();
    } else {
        alert('Failed to reject claim: ' + (res.error || 'Unknown error'));
    }
},
error: function(xhr) {
    alert('Error rejecting claim: ' + xhr.responseText);
}
});
});

// Fetch and display only rejected claims in the Rejected tab
function loadRejectedClaims() {
$.ajax({
url: 'api/claims.php',
type: 'GET',
data: {
    status: 'rejected'
},
dataType: 'json',
success: function(response) {
    var container = $('#rejected');
    container.empty();
    // In loadRejectedClaims, before injecting the search bar:
    $('#rejectedClaimsSearch').parent().remove();
    container.prepend('<div class="mb-3"><div class="input-group input-group-lg shadow-sm"><span class="input-group-text bg-gradient-danger text-white border-0 rounded-start-pill"><i class="bi bi-search"></i></span><input type="text" id="rejectedClaimsSearch" class="form-control border-0 rounded-end-pill" placeholder="Search by claim, driver, provider, or type..." style="background:#f8f9fa;"></div></div>');
    if (response.success && response.claims && response.claims.length > 0) {
        var table = $('<table class="table table-striped table-bordered"><thead><tr>' +
            '<th>Claim ID</th>' +
            '<th>Driver</th>' +
            '<th>Type</th>' +
            '<th>Amount</th>' +
            '<th>Date</th>' +
            '<th>Vehicle</th>' +
            '<th>Insurance Provider</th>' +
            '<th>Actions</th>' +
            '</tr></thead><tbody></tbody></table>');
        response.claims.forEach(function(claim) {
            var row = $('<tr></tr>');
            row.append('<td>#' + claim.id + '</td>');
            row.append('<td>' + (claim.driver_name || '') + ' ' + (claim.last_name || '') + '</td>');
            row.append('<td>' + (claim.claim_type || '') + '</td>');
            row.append('<td>$' + (claim.claim_amount ? parseFloat(claim.claim_amount).toLocaleString() : '0') + '</td>');
            row.append('<td>' + (claim.incident_date || '') + '</td>');
            row.append('<td>' + (claim.vehicle_id || '') + '</td>');
            row.append('<td>' + (claim.insurance_provider_name || '') + '</td>');
            row.append('<td><button class="btn btn-sm btn-outline-primary see-more-btn" data-id="' + claim.id + '"><i class="bi bi-eye"></i> See More</button></td>');
            table.find('tbody').append(row);
        });
        container.append(table);
    } else {
        container.append('<div class="alert alert-info">No rejected claims found.</div>');
    }
    // Add JS to filter rows:
    $(document).off('input', '#rejectedClaimsSearch').on('input', '#rejectedClaimsSearch', function() {
        var q = $(this).val().toLowerCase();
        $('#rejected table tbody tr').each(function() {
            var text = $(this).text().toLowerCase();
            $(this).toggle(text.indexOf(q) !== -1);
        });
    });
}
});
}
// Load rejected claims when the Rejected tab is shown
$('button[data-bs-target="#rejected"]').on('shown.bs.tab', function() {
loadRejectedClaims();
});
// Delegate See More button in the Rejected tab to show claim details
$('#rejected').on('click', '.see-more-btn', function() {
var claimId = $(this).data('id');
$.ajax({
url: 'api/claims.php',
type: 'GET',
data: {
    id: claimId
},
dataType: 'json',
success: function(response) {
    if (response.success && response.claim) {
        var claim = response.claim;
        var evidenceHtml = '';
        if (claim.evidence_files) {
            try {
                var files = JSON.parse(claim.evidence_files);
                if (Array.isArray(files) && files.length > 0) {
                    evidenceHtml = '<div class="row">';
                    files.forEach(function(file) {
                        var ext = file.split('.').pop().toLowerCase();
                        var fileUrl = 'uploads/claims/' + file;
                        if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                            evidenceHtml += `<div class='col-6 mb-2'><a href='${fileUrl}' target='_blank'><img src='${fileUrl}' alt='evidence' class='img-fluid rounded border' style='max-height:300px;cursor:pointer;'></a></div>`;
                        } else if (["mp4", "webm", "ogg"].includes(ext)) {
                            evidenceHtml += `<div class='col-12 mb-2'><video src='${fileUrl}' controls style='max-width:100%;max-height:180px;'></video></div>`;
                        } else {
                            evidenceHtml += `<div class='col-12 mb-2'><a href='${fileUrl}' target='_blank'>${file}</a></div>`;
                        }
                    });
                    evidenceHtml += '</div>';
                } else {
                    evidenceHtml = 'None';
                }
            } catch {
                evidenceHtml = 'None';
            }
        } else {
            evidenceHtml = 'None';
        }
        var html = `
        <div class="card shadow border-0 mb-3">
            <div class="card-header bg-gradient-primary text-white d-flex align-items-center">
                <i class="bi bi-file-earmark-text me-2"></i>
                <span class="fw-bold">Claim Details</span>
            </div>
            <div class="card-body">
                <div class="row g-4">
            <div class="col-md-6">
                        <h6 class="text-uppercase text-muted mb-2">Claim Information</h6>
                        <p><span class="fw-bold">Claim ID:</span> <span class="badge bg-secondary">#${claim.id}</span></p>
                        <p><span class="fw-bold">Driver:</span> <i class="bi bi-person-circle"></i> ${claim.driver_name || ''} ${claim.last_name || ''}</p>
                        <p><span class="fw-bold">Claim Type:</span> <span class="badge bg-info text-dark">${claim.claim_type || ''}</span></p>
                        <p><span class="fw-bold">Status:</span> <span class="badge bg-danger text-dark">${claim.status ? claim.status.charAt(0).toUpperCase() + claim.status.slice(1).replace('_',' ') : ''}</span></p>
                        <p><span class="fw-bold">Incident Date:</span> <i class="bi bi-calendar-event"></i> ${claim.incident_date || ''} ${claim.incident_time || ''}</p>
                        <p><span class="fw-bold">Vehicle:</span> <span class="badge bg-light text-dark">${claim.vehicle_id || ''}</span></p>
                        <p><span class="fw-bold">Insurance Provider:</span> <span class="badge bg-light text-dark">${claim.insurance_provider || ''}</span></p>
                        <p><span class="fw-bold">Policy Number:</span> <span class="badge bg-light text-dark">${claim.policy_number || ''}</span></p>
                        <p><span class="fw-bold">Deductible:</span> <span class="badge bg-light text-dark">$${parseFloat(claim.deductible || 0).toLocaleString()}</span></p>
            </div>
            <div class="col-md-6">
                        <h6 class="text-uppercase text-muted mb-2">Incident Details</h6>
                        <p><span class="fw-bold">Location:</span> <i class="bi bi-geo-alt"></i> ${claim.location}</p>
                        <p><span class="fw-bold">Amount:</span> <span class="badge bg-warning text-dark">$${parseFloat(claim.claim_amount).toLocaleString()}</span></p>
                        <p><span class="fw-bold">Police Report:</span> ${claim.police_report || '<span class="text-muted">None</span>'}</p>
                        <p><span class="fw-bold">Claim Number:</span> ${claim.claim_number || '<span class="text-muted">None</span>'}</p>
                        <p><span class="fw-bold">Parties Involved:</span> ${claim.parties_involved || '<span class="text-muted">None</span>'}</p>
                        <p><span class="fw-bold">Witnesses:</span> ${claim.witnesses || '<span class="text-muted">None</span>'}</p>
                        <p><span class="fw-bold">Description:</span> ${claim.description || '<span class="text-muted">None</span>'}</p>
                        <p><span class="fw-bold">Notes:</span> ${claim.notes || '<span class="text-muted">None</span>'}</p>
            </div>
        </div>
        <hr>
        <div>
            <h6 class="text-uppercase text-muted mb-2"><i class="bi bi-images me-2"></i>Evidence Files</h6>
        ${evidenceHtml}
            <h6 class="text-uppercase text-muted mt-3 mb-2"><i class="bi bi-camera-video me-2"></i>Dashcam Footage</h6>
            <p>${claim.dashcam_footage ? `<a href='uploads/claims/${claim.dashcam_footage}' target='_blank' class='btn btn-sm btn-outline-primary'><i class='bi bi-camera-video'></i> View Dashcam</a>` : 'None'}</p>
        </div>
    </div>
</div>
    `;
        $('#claimDetailsContent').html(html);
        $('#claimDetailsModal').modal('show');
    } else {
        alert('Failed to load claim details.');
    }
},
error: function(xhr) {
    alert('Error loading claim: ' + xhr.responseText);
}
});
});

// Real-time filtering for All Claims
$(document).off('input', '#allClaimsSearch').on('input', '#allClaimsSearch', function() {
var q = $(this).val().toLowerCase();
$('#all .claims-grid .square-claim-card').each(function() {
var text = $(this).text().toLowerCase();
$(this).toggle(text.indexOf(q) !== -1);
});
});
// Real-time filtering for Submitted tab
$(document).off('input', '#submittedClaimsSearch').on('input', '#submittedClaimsSearch', function() {
var q = $(this).val().toLowerCase();
$('#pending .claims-grid .square-claim-card').each(function() {
var text = $(this).text().toLowerCase();
$(this).toggle(text.indexOf(q) !== -1);
});
});

// Real-time status updates
let currentClaimStatuses = {}; // Store current statuses
let pollingInterval = null;

// Function to start real-time polling
function startStatusPolling() {
    if (pollingInterval) {
        clearInterval(pollingInterval);
    }
    
    pollingInterval = setInterval(function() {
        updateClaimStatuses();
    }, 30000); // Poll every 30 seconds
}

// Function to stop polling
function stopStatusPolling() {
    if (pollingInterval) {
        clearInterval(pollingInterval);
        pollingInterval = null;
    }
}

// Function to update claim statuses
function updateClaimStatuses() {
    // Get all visible claim IDs
    let claimIds = [];
    
    // Get IDs from All Claims tab
    $('#all .square-claim-card').each(function() {
        let claimId = $(this).find('.see-more-btn').data('id');
        if (claimId) claimIds.push(claimId);
    });
    
    // Get IDs from Submitted tab
    $('#pending .square-claim-card').each(function() {
        let claimId = $(this).find('.see-more-btn').data('id');
        if (claimId) claimIds.push(claimId);
    });
    
    // Get IDs from Internal Review tab
    $('#internal-review .list-group-item').each(function() {
        let claimId = $(this).find('.see-more-btn').data('id');
        if (claimId) claimIds.push(claimId);
    });
    
    if (claimIds.length === 0) return;
    
    // Fetch updated statuses
    $.ajax({
        url: 'api/claims.php',
        type: 'GET',
        data: { ids: claimIds.join(',') },
        dataType: 'json',
        success: function(response) {
            if (response.success && response.claims) {
                response.claims.forEach(function(claim) {
                    updateClaimStatus(claim);
                });
            }
        },
        error: function(xhr) {
            console.log('Error updating claim statuses:', xhr.responseText);
        }
    });
}

// Function to update individual claim status
function updateClaimStatus(claim) {
    const claimId = claim.id;
    const newStatus = claim.status;
    const oldStatus = currentClaimStatuses[claimId];
    
    // If status hasn't changed, skip update
    if (oldStatus === newStatus) return;
    
    // Update stored status
    currentClaimStatuses[claimId] = newStatus;
    
    // Update status in All Claims tab
    updateClaimCardStatus('#all', claimId, newStatus);
    
    // Update status in Submitted tab
    updateClaimCardStatus('#pending', claimId, newStatus);
    
    // Update status in Internal Review tab
    updateInternalReviewStatus(claimId, newStatus);
    
    // Show notification if status changed
    if (oldStatus && oldStatus !== newStatus) {
        showStatusChangeNotification(claimId, oldStatus, newStatus);
    }
}

// Function to update claim card status
function updateClaimCardStatus(container, claimId, newStatus) {
    const card = $(container).find(`[data-id="${claimId}"]`).closest('.square-claim-card');
    if (card.length === 0) return;
    
    // Update status badge
    const statusBadge = card.find('.status-badge');
    if (statusBadge.length > 0) {
        let statusClass = '';
        let statusText = '';
        
        switch (newStatus) {
            case 'submitted':
                statusClass = 'status-pending';
                statusText = 'Submitted';
                break;
            case 'reviewed':
                statusClass = 'status-processing';
                statusText = 'Reviewed';
                break;
            case 'filed':
                statusClass = 'status-approved';
                statusText = 'Filed';
                break;
            case 'in_progress':
                statusClass = 'status-processing';
                statusText = 'In Progress';
                break;
            case 'settled':
                statusClass = 'status-approved';
                statusText = 'Settled';
                break;
            case 'rejected':
                statusClass = 'status-rejected';
                statusText = 'Rejected';
                break;
            default:
                statusClass = 'status-pending';
                statusText = newStatus.charAt(0).toUpperCase() + newStatus.slice(1).replace('_', ' ');
        }
        
        statusBadge.removeClass().addClass(`status-badge ${statusClass}`).text(statusText);
    }
}

// Function to update Internal Review status
function updateInternalReviewStatus(claimId, newStatus) {
    const listItem = $(`#internal-review .list-group-item:has([data-id="${claimId}"])`);
    if (listItem.length === 0) return;
    
    let badgeClass = 'bg-warning';
    if (newStatus === 'reviewed') badgeClass = 'bg-info';
    else if (newStatus === 'filed') badgeClass = 'bg-primary';
    else if (newStatus === 'in_progress') badgeClass = 'bg-secondary';
    else if (newStatus === 'settled') badgeClass = 'bg-success';
    else if (newStatus === 'rejected') badgeClass = 'bg-danger';
    
    const statusText = newStatus.charAt(0).toUpperCase() + newStatus.slice(1).replace('_', ' ');
    listItem.find('.badge').removeClass().addClass(`badge ${badgeClass}`).text(statusText);
}

// Function to show status change notification
function showStatusChangeNotification(claimId, oldStatus, newStatus) {
    const oldStatusText = oldStatus.charAt(0).toUpperCase() + oldStatus.slice(1).replace('_', ' ');
    const newStatusText = newStatus.charAt(0).toUpperCase() + newStatus.slice(1).replace('_', ' ');
    
    // Create notification element
    const notification = $(`
        <div class="alert alert-info alert-dismissible fade show position-fixed" 
             style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;" role="alert">
            <strong>Status Update:</strong> Claim #${claimId} status changed from 
            <span class="badge bg-secondary">${oldStatusText}</span> to 
            <span class="badge bg-primary">${newStatusText}</span>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `);
    
    // Add to page
    $('body').append(notification);
    
    // Auto-remove after 5 seconds
    setTimeout(function() {
        notification.alert('close');
    }, 5000);
}

// Initialize status tracking when page loads
function initializeStatusTracking() {
    // Store current statuses
    $('#all .square-claim-card').each(function() {
        const claimId = $(this).find('.see-more-btn').data('id');
        const statusText = $(this).find('.status-badge').text().toLowerCase().replace(' ', '_');
        if (claimId) {
            currentClaimStatuses[claimId] = statusText;
        }
    });
    
    $('#pending .square-claim-card').each(function() {
        const claimId = $(this).find('.see-more-btn').data('id');
        const statusText = $(this).find('.status-badge').text().toLowerCase().replace(' ', '_');
        if (claimId) {
            currentClaimStatuses[claimId] = statusText;
        }
    });
    
    $('#internal-review .list-group-item').each(function() {
        const claimId = $(this).find('.see-more-btn').data('id');
        const statusText = $(this).find('.badge').text().toLowerCase().replace(' ', '_');
        if (claimId) {
            currentClaimStatuses[claimId] = statusText;
        }
    });
    
    // Start polling
    startStatusPolling();
}

// Start status tracking when document is ready
$(document).ready(function() {
    // Initialize after initial load
    setTimeout(initializeStatusTracking, 2000);
    
    // Re-initialize when tabs are shown
    $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function() {
        setTimeout(initializeStatusTracking, 1000);
    });
});

// Stop polling when page is hidden (to save resources)
$(window).on('blur', function() {
    stopStatusPolling();
});

// Resume polling when page is visible again
$(window).on('focus', function() {
    startStatusPolling();
});
</script>
<script>
// Fetch notes count and update badge
function updateNotesCountBadge() {
fetch('../../config/get_notes.php')
.then(res => res.json())
.then(data => {
    const badge = document.getElementById('notesCountBadge');
    if (data.status === 'success' && data.total_count > 0) {
        badge.textContent = data.total_count;
        badge.style.display = 'inline-block';
    } else {
        badge.style.display = 'none';
    }
});
}
updateNotesCountBadge();
</script>
<script>
// Load drivers for New Insurance Claim modal
function loadClaimDrivers() {
fetch('api/get_drivers.php')
.then(res => res.json())
.then(data => {
const driverSelect = document.getElementById('newClaimDriverSelect');
driverSelect.innerHTML = '<option value="">Select Driver</option>';
if (data.status === 'success' && data.drivers.length > 0) {
data.drivers.forEach(driver => {
    driverSelect.innerHTML += `<option value="${driver.id}">${driver.name}</option>`;
});
} else {
driverSelect.innerHTML = '<option value="">No drivers found</option>';
}
});
}
document.getElementById('newClaimModal').addEventListener('show.bs.modal', loadClaimDrivers);

// Auto-fill insurance provider and policy number when driver is selected
document.addEventListener('DOMContentLoaded', function() {
var driverSelect = document.getElementById('newClaimDriverSelect');
var providerSelect = document.getElementById('newClaimProviderSelect');
var policyInput = document.querySelector('input[name="policy_number"]');
// REMOVE vehicle auto-fill: do not set vehicle field here
if (driverSelect && providerSelect && policyInput) {
driverSelect.addEventListener('change', function() {
    var driverId = this.value;
    if (!driverId) {
        providerSelect.value = '';
        policyInput.value = '';
        return;
    }
    fetch('api/get_insurance_by_driver.php?driver_id=' + driverId)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Set provider select value if it exists in the options, otherwise add it
                let found = false;
                for (let i = 0; i < providerSelect.options.length; i++) {
                    if (providerSelect.options[i].value === data.insurance_provider) {
                        providerSelect.selectedIndex = i;
                        found = true;
                        break;
                    }
                }
                if (!found && data.insurance_provider) {
                    let opt = document.createElement('option');
                    opt.value = data.insurance_provider;
                    opt.text = data.insurance_provider;
                    providerSelect.appendChild(opt);
                    providerSelect.value = data.insurance_provider;
                }
                policyInput.value = data.policy_number || '';
                // DO NOT set vehicle field here
            } else {
                providerSelect.value = '';
                policyInput.value = '';
            }
        });
});
}
});
</script>
<script>
// Load insurance provider contacts and display as cards (2 per row)
function loadInsuranceProviderContacts() {
fetch('../../config/get_insurance_policies.php')
.then(res => res.json())
.then(data => {
    const container = document.getElementById('insuranceProviderContacts');
    if (!container) return;
    if (data.status === 'success' && data.policies.length > 0) {
        let html = '<div class="row">';
        data.policies.forEach((policy, i) => {
            if (i > 0 && i % 2 === 0) html += '</div><div class="row">';
            html += `<div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title mb-2">${policy.provider}</h5>
                    <div class="mb-1"><strong>Policy #:</strong> ${policy.policy_number}</div>
                    <div class="mb-1"><strong>Insured Party:</strong> ${policy.insured_party}</div>
                    <div class="mb-1"><strong>Coverage:</strong> $${parseFloat(policy.coverage_amount).toLocaleString()}</div>
                    <div class="mb-1"><strong>Premium:</strong> $${parseFloat(policy.premium).toLocaleString()}</div>
                    <div class="mb-1"><strong>Start:</strong> ${policy.start_date} <strong>End:</strong> ${policy.end_date}</div>
                    <div class="mb-1"><strong>Notes:</strong> ${policy.notes ? policy.notes : '-'}</div>
                </div>
            </div>
        </div>`;
        });
        html += '</div>';
        container.innerHTML = html;
    } else {
        container.innerHTML = '<div class="text-center text-muted">No insurance providers found.</div>';
    }
});
}
// Call this after DOMContentLoaded or when the section is visible
document.addEventListener('DOMContentLoaded', loadInsuranceProviderContacts);
</script>

<script>
// Load insurance providers for New Insurance Claim modal
function loadClaimProviders() {
fetch('api/get_insurance_providers.php')
.then(res => res.json())
.then(data => {
    const providerSelect = document.getElementById('newClaimProviderSelect');
    providerSelect.innerHTML = '<option value="">Select Provider</option>';
    if (data.status === 'success' && data.providers.length > 0) {
        data.providers.forEach(provider => {
            providerSelect.innerHTML += `<option value="${provider}">${provider}</option>`;
        });
    } else {
        providerSelect.innerHTML = '<option value="">No providers found</option>';
    }
});
}
document.getElementById('newClaimModal').addEventListener('show.bs.modal', loadClaimProviders);
</script>

<script>
// Add function to load insurance providers for Edit modal
function loadEditClaimProviders(selectedProviderId) {
fetch('api/get_insurance_providers.php')
.then(res => res.json())
.then(data => {
const providerSelect = document.getElementById('editClaimInsurance');
providerSelect.innerHTML = '<option value="">Select Provider</option>';
let found = false;
if (data.status === 'success' && data.providers.length > 0) {
data.providers.forEach(provider => {
    providerSelect.innerHTML += `<option value="${provider}">${provider}</option>`;
});
// Try to select the correct value (case-insensitive, trimmed)
if (selectedProviderId) {
    let options = Array.from(providerSelect.options);
    let match = options.find(opt =>
        opt.value.trim().toLowerCase() === selectedProviderId.trim().toLowerCase()
    );
    if (match) {
        providerSelect.value = match.value;
        found = true;
    }
}
} else {
providerSelect.innerHTML = '<option value="">No providers found</option>';
}
// If not found, select empty
if (!found) providerSelect.value = '';
});
}
// When opening the Edit Claim modal, load providers and set the selected value
$('#all, #pending, #internal-review').off('click', '.edit-claim-btn').on('click', '.edit-claim-btn', function() {
var claimId = $(this).data('id');
$.ajax({
url: 'api/claims.php',
type: 'GET',
data: {
    id: claimId
},
dataType: 'json',
success: function(response) {
    if (response.success && response.claim) {
        var claim = response.claim;
        loadEditDrivers(claim.driver_id);
        loadEditVehicles(claim.vehicle_id);
        loadEditClaimProviders(claim.insurance_provider);
        $('#editClaimId').val(claim.id);
        $('#editClaimDate').val(claim.incident_date);
        $('#editClaimTime').val(claim.incident_time);
        $('#editClaimLocation').val(claim.location);
        $('#editClaimType').val(claim.claim_type);
        $('#editClaimAmount').val(claim.claim_amount);
        $('#editClaimInsurance').val(claim.insurance_provider);
        $('#editClaimPolicy').val(claim.policy_number);
        $('#editClaimStatus').val(claim.status);
        $('#editClaimNumber').val(claim.claim_number || '');
        $('#editClaimDescription').val(claim.description);
        $('#editClaimNotes').val(claim.notes);
        $('#editClaimModal').modal('show');
    } else {
        alert('Failed to load claim data.');
    }
},
error: function(xhr) {
    alert('Error loading claim: ' + xhr.responseText);
}
});
});
</script>

>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Message Notification System -->
    <audio id="notificationSound" preload="auto">
        <source src="tone/messenger.mp3" type="audio/mpeg">
    </audio>

    <script>
        // Audio context for Web Audio API
        let audioContext = null;
        let audioPermissionGranted = false;
        let lastMessageCount = 0;
        let messageNotificationInterval;

        // Request audio permission on user interaction
        function requestAudioPermission() {
            if (!audioContext) {
                audioContext = new (window.AudioContext || window.webkitAudioContext)();
            }
            
            if (audioContext.state === 'suspended') {
                audioContext.resume();
            }
            
            audioPermissionGranted = true;
            console.log('✅ Audio permission granted');
        }

        // Add event listeners for audio permission
        document.addEventListener('click', requestAudioPermission, { once: true });
        document.addEventListener('keydown', requestAudioPermission, { once: true });
        document.addEventListener('touchstart', requestAudioPermission, { once: true });

        // Function to play notification sound
        function playNotificationSound() {
            console.log('Attempting to play notification sound...');
            
            // Try HTML5 audio first (messenger.mp3)
            try {
                const notificationSound = document.getElementById('notificationSound');
                if (notificationSound) {
                    notificationSound.currentTime = 0;
                    notificationSound.volume = 0.5;
                    const playPromise = notificationSound.play();

                    if (playPromise !== undefined) {
                        playPromise.then(() => {
                            console.log('✅ HTML5 audio notification played successfully');
                        }).catch(e => {
                            console.log('❌ HTML5 audio failed:', e);
                            // Fallback to Web Audio API
                            playWebAudioFallback();
                        });
                    }
                } else {
                    console.log('⚠️ No notification sound element found, using Web Audio fallback');
                    playWebAudioFallback();
                }
            } catch (e) {
                console.log('❌ Audio error, using Web Audio fallback:', e);
                playWebAudioFallback();
            }
        }

        // Web Audio API fallback
        function playWebAudioFallback() {
            if (audioContext && audioPermissionGranted) {
                try {
                    const oscillator = audioContext.createOscillator();
                    const gainNode = audioContext.createGain();

                    oscillator.connect(gainNode);
                    gainNode.connect(audioContext.destination);

                    oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
                    oscillator.frequency.setValueAtTime(600, audioContext.currentTime + 0.1);
                    oscillator.frequency.setValueAtTime(800, audioContext.currentTime + 0.2);

                    gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);

                    oscillator.start(audioContext.currentTime);
                    oscillator.stop(audioContext.currentTime + 0.3);

                    console.log('✅ Web Audio fallback played successfully');
                } catch (e) {
                    console.log('❌ Web Audio fallback failed:', e);
                    // Final fallback - create simple beep
                    createSimpleBeep();
                }
            } else {
                console.log('⚠️ Web Audio not available, using simple beep');
                createSimpleBeep();
            }
        }

        // Simple beep fallback
        function createSimpleBeep() {
            try {
                const tempAudio = new Audio('tone/messenger.mp3');
                tempAudio.volume = 0.5;
                tempAudio.play().then(() => {
                    console.log('✅ Simple beep fallback played successfully');
                }).catch(e => {
                    console.log('❌ Simple beep fallback failed:', e);
                    // Final fallback - browser notification
                    if ('Notification' in window && Notification.permission === 'granted') {
                        new Notification('New Message', { body: 'You have a new message' });
                        console.log('✅ Browser notification sent');
                    }
                });
            } catch (e) {
                console.log('❌ All audio methods failed:', e);
            }
        }

        // Function to check for new messages
        function checkForNewMessages() {
            const currentUserId = <?php echo json_encode($_SESSION['user_id'] ?? null); ?>;
            const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'safety'); ?>;

            if (!currentUserId) {
                console.log('⚠️ No current user ID found');
                return;
            }
            
            console.log(`🔍 Checking for new messages for user ${currentUserId} (${currentUserType})...`);

            // Fetch both direct and group unread message counts
            Promise.all([
                    // Direct messages
                    fetch('../../ajax/messages_handler.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            action: 'get_unread_counts',
                            user_id: currentUserId,
                            user_type: currentUserType
                        })
                    }).then(res => res.json()),
                    // Group messages
                    fetch('../../ajax/messages_handler.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            action: 'get_group_unread_counts',
                            user_id: currentUserId
                        })
                    }).then(res => res.json())
                ])
                .then(([directData, groupData]) => {
                    let totalUnreadCount = 0;

                    console.log('📨 Direct messages response:', directData);
                    console.log('👥 Group messages response:', groupData);

                    // Calculate direct message count
                    if (directData.success && directData.counts) {
                        const directCount = Object.values(directData.counts).reduce((sum, count) => sum + count, 0);
                        totalUnreadCount += directCount;
                        console.log(`📨 Direct unread count: ${directCount}`);
                    }

                    // Calculate group message count
                    if (groupData.success && groupData.counts) {
                        const groupCount = Object.values(groupData.counts).reduce((sum, count) => sum + count, 0);
                        totalUnreadCount += groupCount;
                        console.log(`👥 Group unread count: ${groupCount}`);
                    }

                    console.log(`📊 Total unread count: ${totalUnreadCount}, Last count: ${lastMessageCount}`);

                    if (totalUnreadCount > lastMessageCount && lastMessageCount > 0) {
                        // New messages received
                        const newMessagesCount = totalUnreadCount - lastMessageCount;
                        console.log(`🎉 New messages detected: ${newMessagesCount}`);

                        // Play notification sound
                        playNotificationSound();

                        // Show notification toast if function exists
                        if (typeof showToast === 'function') {
                            showToast(`You have ${newMessagesCount} new message${newMessagesCount > 1 ? 's' : ''}`, 'info');
                        }

                        lastMessageCount = totalUnreadCount;
                    } else if (directData.success || groupData.success) {
                        lastMessageCount = totalUnreadCount;
                    }
                })
                .catch(error => {
                    console.log('❌ Error checking for new messages:', error);
                });
        }

        // Start checking for new messages every 5 seconds
        messageNotificationInterval = setInterval(checkForNewMessages, 5000);

        // Also check once on page load
        setTimeout(checkForNewMessages, 1000);

        // Test buttons (invisible, development only)
        const isDevelopment = window.location.hostname === 'localhost' || 
                            window.location.hostname === '127.0.0.1' || 
                            window.location.hostname.includes('test');
        
        if (isDevelopment) {
            // Add test sound button
            const testSoundBtn = document.createElement('button');
            testSoundBtn.innerHTML = '🔊';
            testSoundBtn.title = 'Test Sound (Ctrl+Shift+S)';
            testSoundBtn.style.cssText = `
                position: fixed; top: 10px; right: 10px; z-index: 9999;
                opacity: 0.1; color: transparent; background: transparent;
                border: none; font-size: 12px; cursor: pointer;
                transition: opacity 0.3s;
            `;
            testSoundBtn.onmouseenter = () => testSoundBtn.style.opacity = '0.8';
            testSoundBtn.onmouseleave = () => testSoundBtn.style.opacity = '0.1';
            testSoundBtn.onclick = playNotificationSound;
            document.body.appendChild(testSoundBtn);

            // Add test message check button
            const testMsgBtn = document.createElement('button');
            testMsgBtn.innerHTML = '📨';
            testMsgBtn.title = 'Test Message Check (Ctrl+Shift+M)';
            testMsgBtn.style.cssText = `
                position: fixed; top: 30px; right: 10px; z-index: 9999;
                opacity: 0.1; color: transparent; background: transparent;
                border: none; font-size: 12px; cursor: pointer;
                transition: opacity 0.3s;
            `;
            testMsgBtn.onmouseenter = () => testMsgBtn.style.opacity = '0.8';
            testMsgBtn.onmouseleave = () => testMsgBtn.style.opacity = '0.1';
            testMsgBtn.onclick = checkForNewMessages;
            document.body.appendChild(testMsgBtn);

            // Keyboard shortcuts
            document.addEventListener('keydown', (e) => {
                if (e.ctrlKey && e.shiftKey && e.key === 'S') {
                    e.preventDefault();
                    playNotificationSound();
                }
                if (e.ctrlKey && e.shiftKey && e.key === 'M') {
                    e.preventDefault();
                    checkForNewMessages();
                }
            });
        }
    </script>
</body>
</html> 