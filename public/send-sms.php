<?php
require_once "../config/db.php";

// 🔐 Login check
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user
$stmt = $conn->prepare("SELECT email, balance FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>

<?php
$page_title = "Send SMS";
include "includes/header.php";
?>

<div class="row g-4">
  <!-- Composer -->
  <div class="col-lg-7">
    <div class="data-card h-100">
      <h5 class="mb-4 font-weight-bold">Compose Message</h5>

      <form id="smsForm">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'] ?? '') ?>">

        <div class="mb-4">
          <label class="form-label">Recipient Numbers</label>
          <input type="text" name="phone" class="form-control" required placeholder="e.g. 9876543210, 9123456780">
          <small class="text-muted mt-1 d-block">Separate multiple numbers with commas.</small>
        </div>

        <div class="mb-4">
          <label class="form-label">Message Content</label>
          <textarea name="message" id="messageBox" class="form-control" rows="5" required
            placeholder="Type your message here..." oninput="updatePreview()"></textarea>
          <div class="d-flex justify-content-end mt-2">
            <small id="charCount" class="text-muted font-monospace">0 characters</small>
          </div>
        </div>

        <button type="submit" id="sendBtn"
          class="btn btn-primary px-5 py-2 w-100 d-flex justify-content-center align-items-center gap-2">
          <i class="bi bi-send-fill" id="sendIcon"></i>
          <span class="spinner-border spinner-border-sm d-none" id="sendSpinner" role="status"></span>
          <span id="sendText">Send SMS</span>
        </button>
      </form>
    </div>
  </div>

  <!-- Preview -->
  <div class="col-lg-5">
    <div class="data-card h-100 d-flex flex-column">
      <h5 class="mb-4 font-weight-bold">Live Preview</h5>
      <div class="flex-grow-1 p-4 rounded" style="background: rgba(0,0,0,0.3); border: 1px solid var(--border-color);">
        <div id="previewBox" style="white-space: pre-wrap; word-break: break-word; color: var(--text-muted);">Your
          message preview will appear here...</div>
      </div>
    </div>
  </div>
</div>

<script>
  function updatePreview() {
    const msg = document.getElementById("messageBox").value;
    const previewBox = document.getElementById("previewBox");
    if (msg) {
      previewBox.textContent = msg;
      previewBox.style.color = 'var(--text-main)';
    } else {
      previewBox.textContent = "Your message preview will appear here...";
      previewBox.style.color = 'var(--text-muted)';
    }
    document.getElementById("charCount").textContent = msg.length + " characters";
  }

  // Send SMS Logic with Loading State
  document.getElementById("smsForm")?.addEventListener("submit", function (e) {
    e.preventDefault();

    const btn = document.getElementById("sendBtn");
    const icon = document.getElementById("sendIcon");
    const spinner = document.getElementById("sendSpinner");
    const text = document.getElementById("sendText");

    // Loading state
    btn.disabled = true;
    icon.classList.add('d-none');
    spinner.classList.remove('d-none');
    text.textContent = "Sending...";

    const formData = new FormData(this);

    fetch("../api/sms.php", {
      method: "POST",
      body: new URLSearchParams(formData)
    })
      .then(response => response.json())
      .then(res => {
        alert(res.message);
        if (res.status === "success") {
          this.reset();
          updatePreview();
          // Update topbar balance natively without reload
          if (res.new_balance) {
            const balEl = document.getElementById("topbar-balance");
            if (balEl) balEl.textContent = parseFloat(res.new_balance).toFixed(2);
          } else {
            // fallback reload
            window.location.reload();
          }
        }
      })
      .catch(() => {
        alert("Something went wrong!");
      })
      .finally(() => {
        // Reset state
        btn.disabled = false;
        icon.classList.remove('d-none');
        spinner.classList.add('d-none');
        text.textContent = "Send SMS";
      });
  });
</script>

<?php include "includes/footer.php"; ?>