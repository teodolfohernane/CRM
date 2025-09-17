<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
  <title>Insurance</title>
  <link rel="stylesheet" href="assets/styles.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    .sidebar {
      position: fixed;
      left: 0;
      top: 0;
      height: 100vh;
      width: 220px;
      z-index: 1000;
    }

    .main-content {
      margin-left: 220px;
      padding: 30px 20px 20px 20px;
      min-height: 100vh;
      background: #f8f9fa;
    }

    @media (max-width: 768px) {
      .sidebar {
        position: static;
        width: 100%;
        height: auto;
      }

      .main-content {
        margin-left: 0;
        padding: 15px 5px;
      }
    }
  </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php include_once __DIR__ . '/includes/sidebar.php'; ?>
            <?php include_once __DIR__ . '/includes/quote_of_the_day.php'; ?>
            <div class="col-md-10 main-content">
               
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
        <button class="nav-link active" id="all-tab" data-bs-toggle="tab" data-bs-target="#all" type="button"
          role="tab">
                            All Claims
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
        <button class="nav-link" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending" type="button"
          role="tab">
                            Submitted
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
        <button class="nav-link" id="approved-tab" data-bs-toggle="tab" data-bs-target="#approved" type="button"
          role="tab">
                            Settled
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
        <button class="nav-link" id="rejected-tab" data-bs-toggle="tab" data-bs-target="#rejected" type="button"
          role="tab">
                            Rejected
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
        <button class="nav-link" id="internal-review-tab" data-bs-toggle="tab" data-bs-target="#internal-review"
          type="button" role="tab">
                            Internal Review (SCO)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
        <button class="nav-link" id="claim-filing-tab" data-bs-toggle="tab" data-bs-target="#claim-filing" type="button"
          role="tab">
                            Claim Filing
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
        <button class="nav-link" id="follow-up-tab" data-bs-toggle="tab" data-bs-target="#follow-up" type="button"
          role="tab">
                            Follow-up Tracker
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
        <button class="nav-link" id="post-incident-tab" data-bs-toggle="tab" data-bs-target="#post-incident"
          type="button" role="tab">
                            Post-Incident Checklist
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
        <button class="nav-link" id="final-resolution-tab" data-bs-toggle="tab" data-bs-target="#final-resolution"
          type="button" role="tab">
                            Final Resolution
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
        <button class="nav-link" id="evaluation-tab" data-bs-toggle="tab" data-bs-target="#evaluation" type="button"
          role="tab">
                            Final Claim Evaluation
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="claimsTabContent">
                    <!-- All Claims Tab -->
                    <div class="tab-pane fade show active" id="all" role="tabpanel">
        <div id="allClaimsContainer">
          <div class="text-center text-muted my-4" id="allClaimsLoading">
            <div class="spinner-border" role="status"></div>
            <div>Loading claims...</div>
          </div>
          <div id="allClaimsContentWrapper" class="row" style="display:none;"></div>
          <div id="allClaimsError" class="alert alert-danger d-none"></div>
        </div>
                    </div>

                    <div class="tab-pane fade" id="pending" role="tabpanel">
                        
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
                                                    <!-- Dynamic claims will be loaded here -->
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
                                                <div class="list-group mb-3">
                                                    <!-- Dynamic provider contacts will be loaded here -->
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <h6>File New Claim</h6>
                                                <form id="claimFilingForm">
                                                    <div class="mb-3">
                                                        <label class="form-label">Select Claim to File</label>
                                                        <select class="form-select" name="claim_id" required>
                                                            <option value="">Select Reviewed Claim</option>
                                                            <!-- Dynamic claims will be loaded here -->
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Insurance Provider</label>
                                                        <select class="form-select" name="insurance_provider" required>
                                                            <option value="">Select Provider</option>
                                                            <!-- Dynamic providers will be loaded here -->
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Claims Sent</label>
                        <input type="file" class="form-control" name="claims_sent" accept=".pdf,.doc,.docx" required>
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
                        <input type="text" class="form-control" name="insurance_claim_number"
                                                            placeholder="Insurance company's claim number">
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
                        <textarea class="form-control" name="notes" rows="3"
                          placeholder="Enter follow-up details and actions needed"></textarea>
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
                      <input type="text" id="piChecklistSearch" class="form-control"
                        placeholder="Search by claim, driver, or type...">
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
                        <textarea class="form-control" name="notes" rows="2"
                          placeholder="Enter any additional notes or observations"></textarea>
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
                        <input type="file" class="form-control" name="settlement_docs" accept=".pdf,.doc,.docx"
                          required>
                                                        <small class="form-text text-muted">Upload settlement agreement,
                                                            payment confirmation, etc.</small>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Settlement Amount</label>
                        <input type="number" class="form-control" name="settlement_amount" step="0.01" required>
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
                                                    <!-- Dynamic claims will be loaded here -->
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
                  <input type="text" class="form-control" name="location" placeholder="Street address, city, state"
                    required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Claim Type</label>
                  <select class="form-select" name="claim_type" required>
                    <option value="">Select Type</option>
                    <option value="Accident">Accident</option>
                    <option value="Theft">Theft</option>
                    <option value="Vandalism">Vandalism</option>
                    <option value="Weather">Weather Damage</option>
                    <option value="Mechanical">Mechanical Failure</option>
                    <option value="Other">Other</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label">Claim Amount</label>
                  <input type="number" class="form-control" name="claim_amount" step="0.01" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label class="form-label">Vehicle</label>
                  <select class="form-select" name="vehicle_id" required>
                    <option value="">Select Vehicle</option>
                    <option value="1">Truck #001 - Ford F-150</option>
                    <option value="2">Truck #002 - Chevrolet Silverado</option>
                    <option value="3">Van #001 - Ford Transit</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label">Insurance Provider</label>
                  <select class="form-select" name="insurance_provider" required>
                    <option value="">Select Provider</option>
                    <option value="state_farm">State Farm</option>
                    <option value="allstate">Allstate</option>
                    <option value="geico">GEICO</option>
                    <option value="progressive">Progressive</option>
                  </select>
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
                placeholder="List all parties involved (names, contact info, insurance info)" required></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label">Incident Description</label>
              <textarea class="form-control" name="description" rows="4" placeholder="Describe the incident in detail"
                required></textarea>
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
                    <option value="">Select Driver</option>
                    <option value="1">John Smith</option>
                    <option value="2">Jane Doe</option>
                    <option value="3">Mike Johnson</option>
                    <option value="4">Sarah Wilson</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label">Incident Date</label>
                  <input type="date" class="form-control" name="incident_date" id="editClaimDate" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Incident Time</label>
                  <input type="time" class="form-control" name="incident_time" id="editClaimTime" required>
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
                </div>
                <div class="mb-3">
                  <label class="form-label">Claim Amount</label>
                  <input type="number" class="form-control" name="claim_amount" id="editClaimAmount" step="0.01"
                    required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label class="form-label">Vehicle</label>
                  <select class="form-select" name="vehicle_id" id="editClaimVehicle" required>
                    <option value="">Select Vehicle</option>
                    <option value="1">Truck #001 - Ford F-150</option>
                    <option value="2">Truck #002 - Chevrolet Silverado</option>
                    <option value="3">Van #001 - Ford Transit</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label">Insurance Provider</label>
                  <select class="form-select" name="insurance_provider" id="editClaimInsurance" required>
                    <option value="">Select Provider</option>
                    <option value="state_farm">State Farm</option>
                    <option value="allstate">Allstate</option>
                    <option value="geico">GEICO</option>
                    <option value="progressive">Progressive</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label">Policy Number</label>
                  <input type="text" class="form-control" name="policy_number" id="editClaimPolicy" required>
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
                    placeholder="Insurance claim number">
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
  <!-- Bootstrap JS CDN (if not already included globally) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/insurance.js"></script>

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