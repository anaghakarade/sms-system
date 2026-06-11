<?php
session_start();
require_once "../config/db.php";

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = "Delivery Reports";
include "includes/header.php";
?>

<div class="data-card mb-4" style="background: rgba(15,23,42,0.6);">
  <h6 class="mb-3 font-weight-bold">Filter Sent Messages</h6>
  <form id="reports-filter-form" class="row g-3 align-items-end">
    
    <div class="col-md-3">
      <label class="form-label mb-1" style="font-size: 0.8rem;">Phone Number</label>
      <input type="text" name="phone" class="form-control form-control-sm" placeholder="e.g. 9876543210">
    </div>

    <div class="col-md-2">
      <label class="form-label mb-1" style="font-size: 0.8rem;">From Date</label>
      <input type="date" name="from_date" class="form-control form-control-sm">
    </div>

    <div class="col-md-2">
      <label class="form-label mb-1" style="font-size: 0.8rem;">To Date</label>
      <input type="date" name="to_date" class="form-control form-control-sm">
    </div>

    <div class="col-md-3">
      <label class="form-label mb-1" style="font-size: 0.8rem;">Status</label>
      <select name="status" class="form-select form-select-sm">
        <option value="">All Statuses</option>
        <option value="delivered">Delivered</option>
        <option value="failed">Failed</option>
      </select>
    </div>

    <div class="col-md-2">
      <button type="submit" class="btn btn-primary btn-sm w-100 d-flex justify-content-center align-items-center gap-2">
        <i class="bi bi-search"></i> Filter
      </button>
    </div>

  </form>
</div>

<!-- Reports Table -->
<div class="data-card p-0">
  <div class="table-responsive">
    <table class="table table-borderless mb-0">
      <thead>
        <tr>
          <th>Message ID</th>
          <th>Recipient</th>
          <th>Message Preview</th>
          <th>Date/Time</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody id="reports-table-body">
        <tr>
          <td colspan="5" class="text-center py-4">
            <div class="spinner-border text-primary" role="status"></div>
            <div class="mt-2 text-muted">Loading reports...</div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<script>
(function() {
    function loadReports(filters = '') {
        const tbody = document.getElementById("reports-table-body");
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></td></tr>';
        
        fetch('reports_backend.php?' + filters)
          .then(res => res.json())
          .then(resp => {
             tbody.innerHTML = '';
             if(resp.length === 0){
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">No records found</td></tr>';
             } else {
                resp.forEach(log => {
                    const badge = (log.status === 'delivered') ? 'badge-success' : 'badge-danger';
                    const statusText = log.status.charAt(0).toUpperCase() + log.status.slice(1);
                    // truncating message
                    const msgPreview = log.message.length > 50 ? log.message.substring(0, 50) + "..." : log.message;

                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td class="text-muted">#MSG${log.id}</td>
                        <td class="font-weight-bold">${log.phone}</td>
                        <td class="text-muted" style="max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="${log.message}">${msgPreview}</td>
                        <td>${log.created_at}</td>
                        <td><span class="badge ${badge}">${statusText}</span></td>
                    `;
                    tbody.appendChild(row);
                });
             }
          })
          .catch(() => {
              tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-4">Failed to load data.</td></tr>';
          });
    }

    // Initial load
    loadReports();

    // Filter submit
    const filterForm = document.getElementById("reports-filter-form");
    if(filterForm) {
      filterForm.addEventListener("submit", function(e){
          e.preventDefault();
          const query = new URLSearchParams(new FormData(this)).toString();
          loadReports(query);
      });
    }
})();
</script>

<?php include "includes/footer.php"; ?>
