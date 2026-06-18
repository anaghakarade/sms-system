<?php
require_once "../config/db.php";

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user details and balance
$stmt = $conn->prepare("SELECT email, balance FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Fetch recent transactions
$txns_stmt = $conn->prepare("SELECT id, created_at, amount, gst, total, transaction_type FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$txns_stmt->bind_param("i", $user_id);
$txns_stmt->execute();
$txns_result = $txns_stmt->get_result();
$transactions = $txns_result->fetch_all(MYSQLI_ASSOC);
?>

<?php
$page_title  = "Wallet";
// Inject Razorpay checkout SDK only on this page via the header hook
$extra_head  = '<script id="razorpay-checkout-js" src="https://checkout.razorpay.com/v1/checkout.js"></script>';
include "includes/header.php";
?>

<!-- Wallet Balance & Recharge -->
<div class="row g-4 mb-4">
  <div class="col-md-5">
    <div class="data-card h-100 position-relative overflow-hidden" style="background: linear-gradient(135deg, rgba(2,6,23,0.9), rgba(15,23,42,0.8));">
      <div class="position-absolute" style="top:-50px; right:-50px; width:150px; height:150px; background: rgba(99,102,241,0.2); border-radius:50%; filter: blur(30px);"></div>
      <h6 class="text-muted mb-2 font-weight-bold">Current Balance</h6>
      <div id="wallet-balance-display" style="font-size: 2.8rem; font-weight: 800; line-height: 1;" class="gradient-text mb-3">
        ₹<?= number_format($user['balance'], 2); ?>
      </div>
      <p class="text-muted mb-0">Enough for approx. <strong><span class="text-white" id="wallet-sms-estimate"><?= intval($user['balance'] * 10); ?></span> SMS</strong> automatically mapped.</p>
    </div>
  </div>

  <!-- Recharge -->
  <div class="col-md-7">
    <div class="data-card h-100">
      <h5 class="mb-4 font-weight-bold">Recharge Wallet</h5>
      <form id="recharge-form" method="POST">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] ?? '') ?>">
        
        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label">Amount (₹)</label>
            <input type="number" name="amount" id="amount" class="form-control form-control-lg" placeholder="Enter amount" min="1" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Payment Method</label>
            <select class="form-select form-select-lg" name="payment_method">
              <option selected>UPI</option>
              <option>Credit / Debit Card</option>
              <option>Net Banking</option>
            </select>
          </div>
        </div>

        <!-- Breakdown -->
        <div class="p-3 rounded mb-4" style="background: rgba(0,0,0,0.2); border: 1px solid var(--border-color);">
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">GST (18%):</span>
            <span class="font-weight-bold">₹<span id="gst">0.00</span></span>
          </div>
          <div class="d-flex justify-content-between">
            <span class="text-muted">Total Payable:</span>
            <span class="font-weight-bold text-white fs-5">₹<span id="total" class="text-success">0.00</span></span>
          </div>
        </div>

        <button class="btn btn-primary w-100 py-3 d-flex justify-content-center align-items-center gap-2" type="submit" id="payBtn">
          <i class="bi bi-shield-lock-fill" id="payIcon"></i>
          <span class="spinner-border spinner-border-sm d-none" id="paySpinner" role="status"></span>
          <span id="payText">Proceed to Pay</span>
        </button>
        <div id="message" class="mt-3"></div>
      </form>
    </div>
  </div>
</div>

<!-- Transactions -->
<div class="data-card p-0">
  <div class="p-4 border-bottom" style="border-color: var(--border-color) !important;">
    <h5 class="mb-0 font-weight-bold">Recent Transactions</h5>
  </div>
  <div class="table-responsive">
    <table class="table table-borderless mb-0">
      <thead>
        <tr>
          <th>ID</th>
          <th>Date</th>
          <th>Type</th>
          <th>Amount</th>
          <th>GST</th>
          <th>Total</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($transactions as $txn): ?>
          <tr>
            <td class="text-muted">#TXN<?= $txn['id']; ?></td>
            <td><?= date("d M Y H:i", strtotime($txn['created_at'])); ?></td>
            <td><span class="badge" style="background:rgba(255,255,255,0.1); color:var(--text-main);"><?= ucfirst($txn['transaction_type']); ?></span></td>
            <td>₹<?= number_format($txn['amount'], 2); ?></td>
            <td>₹<?= number_format($txn['gst'], 2); ?></td>
            <td class="font-weight-bold">₹<?= number_format($txn['total'], 2); ?></td>
            <td>
              <span class="badge <?= ($txn['transaction_type'] == 'recharge') ? 'badge-success' : 'badge-warning'; ?>">
                <?= ($txn['transaction_type'] == 'recharge') ? 'Success' : 'Pending'; ?>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if(empty($transactions)) echo '<tr><td colspan="7" class="text-center text-muted py-4">No transactions found</td></tr>'; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
(function () {

    /* ── GST preview ─────────────────────────────────────────────────── */
    const amountInput  = document.getElementById('amount');
    const gstDisplay   = document.getElementById('gst');
    const totalDisplay = document.getElementById('total');

    if (amountInput) {
        amountInput.addEventListener('input', function () {
            const amt = parseFloat(this.value) || 0;
            const gst = amt * 0.18;
            gstDisplay.textContent  = gst.toFixed(2);
            totalDisplay.textContent = (amt + gst).toFixed(2);
        });
    }

    /* ── Helper: format currency ─────────────────────────────────────── */
    const fmt = n => '\u20b9' + parseFloat(n).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    /* ── Helper: refresh all wallet UI after a successful payment ─────── */
    function applyWalletSuccess(resp, amountINR) {
        // 1. Topbar balance badge
        const topbarBal = document.getElementById('topbar-balance');
        if (topbarBal && resp.new_balance !== undefined) {
            topbarBal.textContent = parseFloat(resp.new_balance).toFixed(2);
        }

        // 2. Big balance card on this page
        const walletBal = document.getElementById('wallet-balance-display');
        if (walletBal && resp.new_balance !== undefined) {
            walletBal.textContent = fmt(resp.new_balance);
        }

        // 3. SMS-count estimate
        const smsEst = document.getElementById('wallet-sms-estimate');
        if (smsEst && resp.new_balance !== undefined) {
            smsEst.textContent = Math.floor(parseFloat(resp.new_balance) * 10);
        }

        // 4. Prepend new row into Recent Transactions table
        const tbody = document.querySelector('table tbody');
        if (tbody) {
            const gst   = amountINR * 0.18;
            const total = amountINR + gst;
            const now   = new Date().toLocaleDateString('en-IN', {
                day: '2-digit', month: 'short', year: 'numeric',
                hour: '2-digit', minute: '2-digit', hour12: false
            });
            const emptyRow = tbody.querySelector('td[colspan]');
            if (emptyRow) emptyRow.closest('tr').remove();
            tbody.insertAdjacentHTML('afterbegin', `
                <tr>
                    <td class="text-muted">#TXN—</td>
                    <td>${now}</td>
                    <td><span class="badge" style="background:rgba(255,255,255,0.1);color:var(--text-main);">Recharge</span></td>
                    <td>${fmt(amountINR)}</td>
                    <td>${fmt(gst)}</td>
                    <td class="font-weight-bold">${fmt(total)}</td>
                    <td><span class="badge badge-success">Success</span></td>
                </tr>`);
        }

        // 5. Success toast
        const msg = resp.message || resp.msg || 'Wallet recharged successfully!';
        document.getElementById('message').innerHTML = `
            <div class="alert alert-success d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill"></i> ${msg}
            </div>`;
        setTimeout(() => { document.getElementById('message').innerHTML = ''; }, 5000);

        // 6. Reset form
        document.getElementById('recharge-form').reset();
        document.getElementById('gst').textContent   = '0.00';
        document.getElementById('total').textContent = '0.00';
    }

    /* ── Button state helpers ────────────────────────────────────────── */
    function setBtnLoading(label) {
        document.getElementById('payBtn').disabled = true;
        document.getElementById('payIcon').classList.add('d-none');
        document.getElementById('paySpinner').classList.remove('d-none');
        document.getElementById('payText').textContent = label;
    }
    function setBtnReady() {
        document.getElementById('payBtn').disabled = false;
        document.getElementById('payIcon').classList.remove('d-none');
        document.getElementById('paySpinner').classList.add('d-none');
        document.getElementById('payText').textContent = 'Proceed to Pay';
    }
    function showError(msg) {
        document.getElementById('message').innerHTML = `
            <div class="alert alert-danger d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill"></i> ${msg}
            </div>`;
    }

    /* ── Helper: load Razorpay Checkout SDK if the first page load missed it ── */
    let razorpayCheckoutPromise = null;
    function loadRazorpayCheckout() {
        if (window.Razorpay) {
            return Promise.resolve();
        }

        if (razorpayCheckoutPromise) {
            return razorpayCheckoutPromise;
        }

        razorpayCheckoutPromise = new Promise((resolve, reject) => {
            const existingScript = document.getElementById('razorpay-checkout-js');
            if (existingScript && existingScript.parentNode) {
                existingScript.parentNode.removeChild(existingScript);
            }

            const script = document.createElement('script');
            script.id = 'razorpay-checkout-js';
            script.src = 'https://checkout.razorpay.com/v1/checkout.js';
            script.async = true;

            script.onload = () => {
                if (window.Razorpay) {
                    resolve();
                } else {
                    razorpayCheckoutPromise = null;
                    reject(new Error('Razorpay checkout loaded but did not initialize. Please refresh and try again.'));
                }
            };

            script.onerror = () => {
                razorpayCheckoutPromise = null;
                reject(new Error('Razorpay checkout could not load. Check your internet connection or ad blocker, then try again.'));
            };

            document.head.appendChild(script);
        });

        return razorpayCheckoutPromise;
    }

    /* ══════════════════════════════════════════════════════════════════
       PRODUCTION PAYMENT FLOW
       1. create_order.php  → get Razorpay order_id
       2. Razorpay checkout → user pays
       3. verify_payment.php → verify signature + credit wallet
    ══════════════════════════════════════════════════════════════════ */
    const rechargeForm = document.getElementById('recharge-form');
    if (rechargeForm) {
        rechargeForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const amountINR = parseFloat(document.getElementById('amount').value) || 0;
            const csrf = document.querySelector('input[name="csrf"]').value;
            if (amountINR < 1) {
                showError('Amount must be at least \u20b91.');
                return;
            }

            setBtnLoading('Loading checkout\u2026');
            document.getElementById('message').innerHTML = '';

            /* ── STEP 1: Create Razorpay order on backend ───────────── */
            loadRazorpayCheckout()
            .then(() => {
                setBtnLoading('Creating order\u2026');

                return fetch('../api/create_order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    amount: amountINR.toFixed(2),
                    csrf: csrf
                })
                });
            })
            .then(r => r.json())
            .then(orderResp => {

                if (orderResp.status !== 'success') {
                    throw new Error(orderResp.msg || 'Could not create payment order.');
                }

                /* ── STEP 2: Open Razorpay checkout popup ───────────── */
                setBtnReady(); // re-enable button; control moves to Razorpay modal

                const options = {
                    key:         orderResp.key,
                    amount:      orderResp.amount,       // already in paise from API
                    currency:    'INR',
                    name:        'SMS System',
                    description: 'Wallet Recharge',
                    order_id:    orderResp.order_id,
                    prefill: {
                        email: <?= json_encode($user['email'] ?? '') ?>
                    },
                    config: {
                        display: {
                            blocks: {
                                upi_only: {
                                    name: 'Pay via UPI',
                                    instruments: [
                                        { method: 'upi' }
                                    ]
                                }
                            },
                            sequence: ['block.upi_only'],
                            preferences: {
                                show_default_blocks: true
                            }
                        }
                    },
                    theme:       { color: '#6366f1' },

                    /* ── STEP 3: Payment success callback ───────────── */
                    handler: function (paymentResponse) {
                        setBtnLoading('Verifying payment\u2026');

                        fetch('../api/verify_payment.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: new URLSearchParams({
                                payment_id: paymentResponse.razorpay_payment_id,
                                order_id:   paymentResponse.razorpay_order_id,
                                signature:  paymentResponse.razorpay_signature,
                                csrf:       csrf
                            })
                        })
                        .then(r => r.json())
                        .then(resp => {
                            if (resp.success) {
                                applyWalletSuccess(resp, amountINR);
                            } else {
                                showError(resp.msg || resp.message || 'Payment verification failed.');
                            }
                        })
                        .catch(() => showError('Verification request failed. Contact support.'))
                        .finally(() => setBtnReady());
                    },

                    /* User closed Razorpay popup without paying */
                    modal: {
                        ondismiss: function () {
                            setBtnReady();
                            showError('Payment cancelled. No amount was deducted.');
                            setTimeout(() => { document.getElementById('message').innerHTML = ''; }, 4000);
                        }
                    }
                };

                const rzp = new Razorpay(options);

                // Handle Razorpay payment failure (card declined, etc.)
                rzp.on('payment.failed', function (response) {
                    setBtnReady();
                    showError('Payment failed: ' + (response.error.description || 'Unknown error'));
                });

                rzp.open();
            })
            .catch(err => {
                showError(err.message || 'Something went wrong. Please try again.');
                setBtnReady();
            });
        });
    }

})();
</script>

<?php include "includes/footer.php"; ?>
