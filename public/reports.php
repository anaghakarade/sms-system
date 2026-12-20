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
  
  <!-- Pagination Controls -->
  <div id="reports-pagination-container" class="d-flex justify-content-between align-items-center p-3 border-top" style="border-color: var(--border-color) !important;">
    <div class="text-muted small" id="pagination-info">
      Showing 0 to 0 of 0 entries
    </div>
    <nav aria-label="Reports table navigation">
      <ul class="pagination pagination-sm mb-0 gap-1" id="pagination-links">
        <!-- Links will be generated here -->
      </ul>
    </nav>
  </div>
</div>

<script>
(function() {
    let currentPage = 1;

    function loadReports(filters = '') {
        const tbody = document.getElementById("reports-table-body");
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></td></tr>';
        
        fetch('reports_backend.php?' + filters)
          .then(res => res.json())
          .then(resp => {
             tbody.innerHTML = '';
             const list = resp.data || [];
             
             if(list.length === 0){
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">No records found</td></tr>';
                document.getElementById("pagination-info").textContent = "Showing 0 to 0 of 0 entries";
                document.getElementById("pagination-links").innerHTML = '';
             } else {
                list.forEach(log => {
                    const badge = (log.status === 'delivered') ? 'badge-success' : 'badge-danger';
                    const statusText = log.status.charAt(0).toUpperCase() + log.status.slice(1);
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

                // Update pagination info
                const pag = resp.pagination;
                currentPage = pag.current_page;
                const startRange = (pag.current_page - 1) * pag.per_page + 1;
                const endRange = Math.min(pag.current_page * pag.per_page, pag.total_records);
                document.getElementById("pagination-info").textContent = `Showing ${startRange} to ${endRange} of ${pag.total_records} entries`;

                // Render pagination controls
                renderPaginationLinks(pag);
             }
          })
          .catch(() => {
              tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-4">Failed to load data.</td></tr>';
          });
    }

    function renderPaginationLinks(pag) {
        const container = document.getElementById("pagination-links");
        container.innerHTML = '';

        // Previous button
        const prevLi = document.createElement('li');
        prevLi.className = `page-item ${pag.current_page === 1 ? 'disabled' : ''}`;
        prevLi.innerHTML = `<button type="button" class="page-link" style="background: rgba(0,0,0,0.2); border-color: var(--border-color); color: var(--text-main);" ${pag.current_page === 1 ? 'disabled' : ''}>Previous</button>`;
        if (pag.current_page > 1) {
            prevLi.querySelector('button').addEventListener('click', () => {
                goToPage(pag.current_page - 1);
            });
        }
        container.appendChild(prevLi);

        // Page buttons
        for (let i = 1; i <= pag.total_pages; i++) {
            const pageLi = document.createElement('li');
            const isActive = i === pag.current_page;
            pageLi.className = `page-item ${isActive ? 'active' : ''}`;
            
            const btnStyle = isActive 
                ? `background: var(--primary); border-color: var(--primary); color: #fff;` 
                : `background: rgba(0,0,0,0.2); border-color: var(--border-color); color: var(--text-main);`;

            pageLi.innerHTML = `<button type="button" class="page-link" style="${btnStyle}">${i}</button>`;
            
            if (!isActive) {
                pageLi.querySelector('button').addEventListener('click', () => {
                    goToPage(i);
                });
            }
            container.appendChild(pageLi);
        }

        // Next button
        const nextLi = document.createElement('li');
        nextLi.className = `page-item ${pag.current_page === pag.total_pages ? 'disabled' : ''}`;
        nextLi.innerHTML = `<button type="button" class="page-link" style="background: rgba(0,0,0,0.2); border-color: var(--border-color); color: var(--text-main);" ${pag.current_page === pag.total_pages ? 'disabled' : ''}>Next</button>`;
        if (pag.current_page < pag.total_pages) {
            nextLi.querySelector('button').addEventListener('click', () => {
                goToPage(pag.current_page + 1);
            });
        }
        container.appendChild(nextLi);
    }

    function goToPage(pageNum) {
        const form = document.getElementById("reports-filter-form");
        const queryParams = new URLSearchParams(new FormData(form));
        queryParams.set('page', pageNum);
        loadReports(queryParams.toString());
    }

    // Initial load
    loadReports();

    // Filter submit
    const filterForm = document.getElementById("reports-filter-form");
    if(filterForm) {
      filterForm.addEventListener("submit", function(e){
          e.preventDefault();
          const queryParams = new URLSearchParams(new FormData(this));
          queryParams.set('page', 1); // Reset to page 1 on new search
          loadReports(queryParams.toString());
      });
    }
})();
</script>

<?php include "includes/footer.php"; ?>
