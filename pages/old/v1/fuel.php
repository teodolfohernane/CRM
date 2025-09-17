<?php
session_start();
require_once '../config/db_connect.php';
// Optionally, add authentication check here if needed
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Fuel Management</title>
  <?php include '../includes/header_includes.php'; ?>
</head>
<body class="g-sidenav-show bg-gray-100">
  <?php include '../includes/sidenav.php'; ?>
  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
    <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
      <div class="container-fluid py-1 px-3">
        <nav aria-label="breadcrumb">
          <h6 class="font-weight-bolder mb-0">Fuel Management</h6>
        </nav>
      </div>
    </nav>
    <div class="container-fluid py-4">
      <!-- Fuel Management Page Header -->
      <div class="mb-4">
        <h1 class="text-3xl font-bold theme-text">Fuel Management</h1>
        <p class="text-gray-600">Efficiently track and manage fuel consumption.</p>
      </div>
      <!-- Fuel Report Upload Section -->
      <div class="card rounded-xl shadow-lg p-4 mb-4">
        <h2 class="h5 font-semibold mb-3">Fuel Report Upload</h2>
        <p class="text-muted mb-3">Upload your fuel reports here.</p>
        <form class="d-flex align-items-center gap-3 flex-wrap" id="fuelReportUploadForm" enctype="multipart/form-data">
          <input type="file" id="fuel_report_file" name="fuel_report_file" class="form-control" />
          <button type="submit" class="btn btn-primary d-flex align-items-center gap-2">
            <i class="fas fa-upload"></i>
            <span>Upload</span>
          </button>
        </form>
        <div id="fuel-report-upload-msg" class="mt-2 text-center" style="display:none;"></div>
      </div>
      <!-- Fuel Data Input Form Section -->
      <div class="card rounded-xl shadow-lg p-4 mb-4">
        <h2 class="h5 font-semibold mb-3">Manual Fuel Entry</h2>
        <form class="row g-3" id="manualFuelForm" enctype="multipart/form-data">
          <div class="col-md-4">
            <label for="driver_id" class="form-label">Driver Name</label>
            <select id="driver_id" name="driver_id" class="form-select" required>
              <option value="">Select Driver</option>
            </select>
          </div>
          <div class="col-md-4">
            <label for="truck_id_fuel" class="form-label">Truck ID</label>
            <input type="text" id="truck_id_fuel" name="truck_id_fuel" class="form-control">
          </div>
          <div class="col-md-4">
            <label for="fuel_date" class="form-label">Date</label>
            <input type="date" id="fuel_date" name="fuel_date" class="form-control">
          </div>
          <div class="col-md-4">
            <label for="gallons" class="form-label">Gallons</label>
            <input type="number" id="gallons" name="gallons" step="0.01" class="form-control">
          </div>
          <div class="col-md-4">
            <label for="cost_per_gallon" class="form-label">Cost Per Gallon</label>
            <input type="number" id="cost_per_gallon" name="cost_per_gallon" step="0.01" class="form-control">
          </div>
          <div class="col-md-4">
            <label for="odometer" class="form-label">Odometer Reading</label>
            <input type="number" id="odometer" name="odometer" class="form-control">
          </div>
          <div class="col-12">
            <label for="fuel_notes" class="form-label">Notes</label>
            <textarea id="fuel_notes" name="fuel_notes" rows="2" class="form-control"></textarea>
          </div>
          <div class="col-12">
            <label for="fuel_receipt" class="form-label">Fuel Receipt (Max 50MB)</label>
            <input type="file" id="fuel_receipt" name="fuel_receipt" accept="image/*,application/pdf" class="form-control">
          </div>
          <div class="col-12 text-end">
            <button type="submit" class="btn btn-success d-flex align-items-center gap-2">
              <i class="fas fa-save"></i>
              <span>Save Fuel Data</span>
            </button>
          </div>
        </form>
        <div id="fuel-success-message" style="display:none;" class="mt-2 text-center"></div>
      </div>
      <!-- Driver Fuel Logs Section -->
      <div class="card rounded-xl shadow-lg p-4 mb-4">
        <h2 class="h5 font-semibold mb-3">Driver Fuel Logs</h2>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead class="bg-light">
              <tr>
                <th>Driver</th>
                <th>Truck ID</th>
                <th>Date</th>
                <th>Gallons</th>
                <th>Total Cost</th>
                <th>File</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="fuelLogsTbody">
              <!-- JS will populate rows here -->
            </tbody>
          </table>
        </div>
        <div class="text-end mt-3">
          <a href="all_fuel_logs.php" class="btn btn-secondary d-inline-flex align-items-center gap-2">
            <i class="fas fa-list"></i>
            <span>View All Fuel Logs</span>
          </a>
        </div>
      </div>
      <!-- Monthly Fuel Summary Section -->
      <div class="card rounded-xl shadow-lg p-4 mb-4">
        <h2 class="h5 font-semibold mb-3">Monthly Fuel Summary</h2>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead class="bg-light">
              <tr>
                <th>Month</th>
                <th>Total Gallons</th>
                <th>Total Cost</th>
                <th>Avg. Cost/Gallon</th>
              </tr>
            </thead>
            <tbody>
              <!-- Dummy Data for Monthly Summary -->
              <tr>
                <td>March 2024</td>
                <td>1200.00</td>
                <td>$4,200.00</td>
                <td>$3.50</td>
              </tr>
              <tr>
                <td>February 2024</td>
                <td>1100.00</td>
                <td>$3,740.00</td>
                <td>$3.40</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
      <!-- Uploaded Documents Section -->
      <div class="card rounded-xl shadow-lg p-4 mb-4">
        <h2 class="h5 font-semibold mb-3">Uploaded Fuel Documents</h2>
        <p class="text-muted mb-3">View all uploaded fuel receipts, invoices, and related documents.</p>
        <div id="fuelReportsList">
          <div class="text-muted">Loading...</div>
        </div>
        <div class="text-end mt-3">
          <a href="all_fuel_reports.php" class="btn btn-secondary d-inline-flex align-items-center gap-2">
            <i class="fas fa-list"></i>
            <span>View All Documents</span>
          </a>
        </div>
      </div>
    </div>
  </main>
  <script>
    // JS logic from previous version, update fetch paths as needed
    fetch('../config/get_users.php')
      .then(response => response.json())
      .then(data => {
        if (data.status === 'success') {
          const driverSelect = document.getElementById('driver_id');
          data.users.filter(u => u.display.includes('(driver')).forEach(user => {
            const option = document.createElement('option');
            option.value = user.id;
            option.textContent = user.display.split(' (driver')[0];
            driverSelect.appendChild(option);
          });
        }
      });
    document.getElementById('manualFuelForm').addEventListener('submit', function(e) {
      e.preventDefault();
      const form = e.target;
      const formData = new FormData(form);
      const msgDiv = document.getElementById('fuel-success-message');
      fetch('../ajax/add_fuel_log.php', {
        method: 'POST',
        body: formData
      })
        .then(response => response.json())
        .then(data => {
          msgDiv.textContent = data.message;
          msgDiv.style.display = 'block';
          msgDiv.style.background = data.status === 'success' ? '#d1fae5' : '#fee2e2';
          msgDiv.style.color = data.status === 'success' ? '#065f46' : '#991b1b';
          if (data.status === 'success') {
            form.reset();
            loadFuelLogs();
          }
          setTimeout(() => {
            msgDiv.style.display = 'none';
          }, 3500);
        })
        .catch(() => {
          msgDiv.textContent = 'Network error. Please try again.';
          msgDiv.style.display = 'block';
          msgDiv.style.background = '#fee2e2';
          msgDiv.style.color = '#991b1b';
          setTimeout(() => {
            msgDiv.style.display = 'none';
          }, 3500);
        });
    });
    function loadFuelLogs() {
      fetch('../ajax/get_fuel_logs.php')
        .then(response => response.json())
        .then(data => {
          const tbody = document.getElementById('fuelLogsTbody');
          tbody.innerHTML = '';
          if (data.status === 'success' && data.logs.length > 0) {
            data.logs.slice(0, 5).forEach(log => {
              const totalCost = (parseFloat(log.gallons) * parseFloat(log.cost_per_gallon)).toFixed(2);
              tbody.innerHTML += `
                <tr>
                  <td>${log.driver_name}</td>
                  <td>${log.truck_id || ''}</td>
                  <td>${log.fuel_date}</td>
                  <td>${log.gallons}</td>
                  <td>$${totalCost}</td>
                  <td>${log.receipt_path ? `<a href="../${log.receipt_path}" target="_blank" class="text-blue-600 hover:text-blue-900">File</a>` : ''}</td>
                  <td>
                    <button class="btn btn-link text-primary p-0 me-2" onclick="window.location.href='view_fuel_log.php?id=${log.id}'">View</button>
                    <button class="btn btn-link text-warning p-0 me-2" onclick="editFuelLog(${log.id})">Edit</button>
                    <button class="btn btn-link text-danger p-0" onclick="deleteFuelLog(${log.id})">Delete</button>
                  </td>
                </tr>
              `;
            });
          } else {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center text-muted">No fuel logs found.</td></tr>`;
          }
        });
    }
    loadFuelLogs();
    const fuelReportForm = document.getElementById('fuelReportUploadForm');
    fuelReportForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(fuelReportForm);
      const msgDiv = document.getElementById('fuel-report-upload-msg');
      const fileInput = document.getElementById('fuel_report_file');
      if (fileInput.files[0] && fileInput.files[0].size > 50 * 1024 * 1024) {
        msgDiv.textContent = 'File size exceeds 50MB limit.';
        msgDiv.style.display = 'block';
        msgDiv.style.background = '#fee2e2';
        msgDiv.style.color = '#991b1b';
        return;
      }
      fetch('../ajax/upload_fuel_report.php', {
        method: 'POST',
        body: formData
      })
        .then(response => response.json())
        .then(data => {
          msgDiv.textContent = data.message;
          msgDiv.style.display = 'block';
          msgDiv.style.background = data.status === 'success' ? '#d1fae5' : '#fee2e2';
          msgDiv.style.color = data.status === 'success' ? '#065f46' : '#991b1b';
          if (data.status === 'success') {
            fuelReportForm.reset();
            loadFuelReports();
          }
          setTimeout(() => {
            msgDiv.style.display = 'none';
          }, 3500);
        })
        .catch(() => {
          msgDiv.textContent = 'Network error. Please try again.';
          msgDiv.style.display = 'block';
          msgDiv.style.background = '#fee2e2';
          msgDiv.style.color = '#991b1b';
          setTimeout(() => {
            msgDiv.style.display = 'none';
          }, 3500);
        });
    });
    function loadFuelReports() {
      fetch('../ajax/get_fuel_reports.php')
        .then(response => response.json())
        .then(data => {
          const listDiv = document.getElementById('fuelReportsList');
          if (data.status === 'success' && data.reports.length > 0) {
            let html = '<ul class="list-unstyled">';
            data.reports.slice(0, 5).forEach(report => {
              html += `<li class="py-2 d-flex align-items-center justify-content-between">
                <div class="truncate">
                  <i class="fas fa-file-alt text-primary me-2"></i>
                  <a href="../${report.file_path}" target="_blank" class="text-primary text-decoration-underline">${report.file_name}</a>
                </div>
                <span class="text-xs text-muted ms-2">${report.uploaded_at}</span>
              </li>`;
            });
            html += '</ul>';
            listDiv.innerHTML = html;
          } else {
            listDiv.innerHTML = '<div class="text-muted">No fuel documents uploaded yet.</div>';
          }
        });
    }
    loadFuelReports();
  </script>
</body>
</html>
