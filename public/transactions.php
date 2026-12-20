<?php
session_start();
require_once "../config/db.php";

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
?>

<?php
$page_title = "Transactions";
include "includes/header.php";
?>

<div class="data-card mb-4" style="background: rgba(15,23,42,0.6);">
  <h6 class="mb-3 font-weight-bold">Filter Transactions</h6>
  <form id="filter-form" class="row g-3 align-items-end">
    
    <div class="col-md-2">
      <label class="form-label mb-1" style="font-size: 0.8rem;">Transaction ID</label>
      <input type="text" name="txn_id" class="form-control form-control-sm" placeholder="e.g. 123">
    </div>

    <div class="col-md-2">
      <label class="form-label mb-1" style="font-size: 0.8rem;">From Date</label>
      <input type="date" name="from_date" id="from_date" class="form-control form-control-sm">
    </div>

    <div class="col-md-2">
      <label class="form-label mb-1" style="font-size: 0.8rem;">To Date</label>
      <input type="date" name="to_date" id="to_date" class="form-control form-control-sm">
    </div>

    <div class="col-md-2">
      <label class="form-label mb-1" style="font-size: 0.8rem;">Amount</label>
      <input type="number" name="amount" class="form-control form-control-sm" placeholder="₹">
    </div>

    <div class="col-md-2">
      <label class="form-label mb-1" style="font-size: 0.8rem;">Type</label>
      <select name="txn_type" class="form-select form-select-sm">
        <option value="">All Types</option>
        <option value="recharge">Recharge</option>
        <option value="usage">Usage</option>
      </select>
    </div>

    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-primary btn-sm flex-grow-1 d-flex justify-content-center align-items-center gap-2">
        <i class="bi bi-search"></i> Search
      </button>
      <button type="button" id="exportBtn" class="btn btn-primary btn-sm px-3" style="background: linear-gradient(135deg, var(--success), #059669);" title="Export CSV">
        <i class="bi bi-download"></i>
      </button>
    </div>

  </form>
</div>

<!-- Transactions Table -->
<div class="data-card p-0">
  <div class="table-responsive">
    <table class="table table-borderless mb-0">
      <thead>
        <tr>
          <th>Trans. ID</th>
          <th>Amount</th>
          <th>GST</th>
          <th>Total</th>
          <th>Type</th>
          <th>Date/Time</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody id="txn-table-body">
        <tr>
          <td colspan="7" class="text-center py-4">
            <div class="spinner-border text-primary" role="status"></div>
            <div class="mt-2 text-muted">Loading transactions...</div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
  
  <!-- Pagination Controls -->
  <div id="txn-pagination-container" class="d-flex justify-content-between align-items-center p-3 border-top" style="border-color: var(--border-color) !important;">
    <div class="text-muted small" id="pagination-info">
      Showing 0 to 0 of 0 entries
    </div>
    <nav aria-label="Transaction table navigation">
      <ul class="pagination pagination-sm mb-0 gap-1" id="pagination-links">
        <!-- Links will be generated here -->
      </ul>
    </nav>
  </div>
</div>

<script>
(function() {
    let currentPage = 1;

    function loadTransactions(filters = '') {
        const tbody = document.getElementById("txn-table-body");
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></td></tr>';
        
        fetch('transactions_backend.php?' + filters)
          .then(res => res.json())
          .then(resp => {
             tbody.innerHTML = '';
             const list = resp.data || [];
             
             if(list.length === 0){
                tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No transactions found</td></tr>';
                document.getElementById("pagination-info").textContent = "Showing 0 to 0 of 0 entries";
                document.getElementById("pagination-links").innerHTML = '';
             } else {
                list.forEach(txn => {
                    const badge = (txn.transaction_type === 'recharge') ? 'badge-success' : 'badge-warning';
                    const statusText = 'Success'; 
                    const typeLabel = txn.transaction_type.charAt(0).toUpperCase() + txn.transaction_type.slice(1);
                    
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td class="text-muted">#TXN${txn.id}</td>
                        <td>₹${parseFloat(txn.amount).toFixed(2)}</td>
                        <td>₹${parseFloat(txn.gst).toFixed(2)}</td>
                        <td class="font-weight-bold">₹${parseFloat(txn.total).toFixed(2)}</td>
                        <td><span class="badge" style="background:rgba(255,255,255,0.1); color:var(--text-main);">${typeLabel}</span></td>
                        <td>${txn.created_at}</td>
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
            
            // Custom styling for active page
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
        const form = document.getElementById("filter-form");
        const queryParams = new URLSearchParams(new FormData(form));
        queryParams.set('page', pageNum);
        loadTransactions(queryParams.toString());
    }

    // Initial load
    loadTransactions();

    // Filter submit
    const filterForm = document.getElementById("filter-form");
    if(filterForm) {
      filterForm.addEventListener("submit", function(e){
          e.preventDefault();
          const queryParams = new URLSearchParams(new FormData(this));
          queryParams.set('page', 1); // Reset to page 1 on new search
          loadTransactions(queryParams.toString());
      });
    }

    // Export CSV (always export all with current filter parameters)
    const exportBtn = document.getElementById("exportBtn");
    if(exportBtn) {
      exportBtn.addEventListener("click", function(){
          if(filterForm) {
            const query = new URLSearchParams(new FormData(filterForm)).toString();
            window.location.href = "export_transactions.php?" + query;
          }
      });
    }
})();
</script>

<?php include "includes/footer.php"; ?>
