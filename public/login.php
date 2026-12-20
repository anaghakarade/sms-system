<?php
session_start();
require_once __DIR__ . "/../config/db.php";

/*
|--------------------------------------------------------------------------
| HANDLE AJAX LOGIN REQUEST
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] === "POST") {

  header("Content-Type: application/json");

  $data = json_decode(file_get_contents("php://input"), true);

  $email = trim($data['email'] ?? '');
  $password = trim($data['password'] ?? '');

  if (!$email || !$password) {
    echo json_encode([
      "success" => false,
      "message" => "Email and password required"
    ]);
    exit;
  }

  // Fetch user with role
  $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows !== 1) {
    echo json_encode([
      "success" => false,
      "message" => "Invalid email or password"
    ]);
    exit;
  }

  $user = $result->fetch_assoc();

  if (!password_verify($password, $user['password'])) {
    echo json_encode([
      "success" => false,
      "message" => "Invalid email or password"
    ]);
    exit;
  }

  // Store session
  $_SESSION['user_id'] = $user['id'];
  $_SESSION['role'] = $user['role'];

  // Decide redirect
  if ($user['role'] === 'admin') {
    $redirect = "../admin/dashboard.php";
  } else {
    $redirect = "dashboard.php";
  }

  echo json_encode([
    "success" => true,
    "redirect" => $redirect
  ]);
  exit;
}



?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Sign In | SMSFlow</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: time() ?>" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="auth-body">

  <main class="auth-card">
    <div class="mb-4">
      <div class="auth-brand">
        <span class="sidebar-logo-mark" aria-hidden="true"><i data-lucide="message-circle"></i></span>
        <span>SMSFlow</span>
      </div>
      <span class="gold-rule mb-3"></span>
      <h1 class="auth-title">Sign in to your account</h1>
      <p class="auth-subtitle">Enterprise SMS &amp; Wallet Infrastructure</p>
    </div>

    <div id="alertBox" role="alert" aria-live="polite"></div>

    <form id="loginForm">
      <div class="mb-3">
        <label for="email" class="form-label">Email address</label>
        <input type="email" id="email" class="form-control" placeholder="you@company.com" autocomplete="email" required>
      </div>

      <div class="mb-4">
        <label for="password" class="form-label">Password</label>
        <input type="password" id="password" class="form-control" placeholder="••••••••" autocomplete="current-password" required>
      </div>

      <button type="submit" id="loginBtn" class="btn btn-primary w-100 py-2 mb-3">
        <span id="btnText">Sign In</span>
        <span id="btnSpinner" class="spinner-border spinner-border-sm ms-2 d-none" aria-hidden="true"></span>
      </button>

      <div class="d-flex justify-content-between align-items-center pt-2">
        <a href="forgot-password.php" class="auth-link">Forgot password?</a>
        <a href="register.php" class="auth-link">Create account <i data-lucide="arrow-right" style="width:15px;height:15px;" aria-hidden="true"></i></a>
      </div>
    </form>

    <div class="mt-4 pt-3 border-top text-center" style="border-color: var(--border-color) !important; font-size: 0.78rem; color: var(--text-muted);">
      © 2026 SMSFlow. All rights reserved.
    </div>
  </main>

  <script>
    if (window.lucide) lucide.createIcons();
    const form = document.getElementById("loginForm");
    const alertBox = document.getElementById("alertBox");
    const btn = document.getElementById("loginBtn");
    const btnText = document.getElementById("btnText");
    const btnSpinner = document.getElementById("btnSpinner");

    form.addEventListener("submit", async (e) => {
      e.preventDefault();

      alertBox.innerHTML = "";
      btn.disabled = true;
      btnText.textContent = "Signing in...";
      btnSpinner.classList.remove("d-none");

      const email = document.getElementById("email").value.trim();
      const password = document.getElementById("password").value.trim();

      try {
        const res = await fetch("login.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ email, password })
        });

        const data = await res.json();

        if (data.success) {
          btnText.textContent = "Success!";
          setTimeout(() => {
            window.location.href = data.redirect;
          }, 600);
        } else {
          showError(data.message || "Invalid credentials");
        }
      } catch (err) {
        showError("Server not reachable. Try again.");
      }

      btn.disabled = false;
      btnText.textContent = "Sign In";
      btnSpinner.classList.add("d-none");
    });

    function showError(msg) {
      alertBox.innerHTML = `
    <div class="alert alert-danger py-2 text-center">
      ${msg}
    </div>
  `;
    }
  </script>

</body>

</html>