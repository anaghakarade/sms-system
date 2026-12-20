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
  <title>SMS System | Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
      min-height: 100vh;
      background: linear-gradient(135deg, #0f172a, #1e293b);
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: "Segoe UI", sans-serif;
    }

    .login-card {
      background: rgba(255, 255, 255, 0.08);
      backdrop-filter: blur(14px);
      border-radius: 20px;
      padding: 35px;
      color: white;
      width: 100%;
      max-width: 420px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
      animation: fadeIn .6s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(15px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .brand span { color: #38bdf8; }

    .form-control {
      background: rgba(255, 255, 255, 0.15);
      border: none;
      color: white;
      border-radius: 12px;
    }

    .form-control::placeholder { color: #cbd5f5; }

    .form-control:focus {
      background: rgba(255, 255, 255, 0.2);
      box-shadow: 0 0 0 0.15rem rgba(56, 189, 248, 0.35);
      color: white;
    }

    .btn-primary {
      background: linear-gradient(135deg, #38bdf8, #6366f1);
      border: none;
      border-radius: 12px;
      font-weight: 600;
    }

    .btn-primary:hover { filter: brightness(1.1); }

    .footer-text {
      font-size: 0.85rem;
      color: #cbd5f5;
    }

    .spinner-border {
      width: 1.1rem;
      height: 1.1rem;
      border-width: 0.15em;
    }
  </style>
</head>
<body>

  <div class="login-card">
    <div class="text-center mb-4">
      <h3 class="brand">📩 SMS<span>Flow</span></h3>
      <p class="text-light opacity-75 mb-0">Enterprise Messaging Platform</p>
    </div>

    <div id="alertBox"></div>

    <form id="loginForm">
      <div class="mb-3">
        <label class="form-label">Email address</label>
        <input type="email" id="email" class="form-control" placeholder="you@company.com" required>
      </div>

      <div class="mb-4">
        <label class="form-label">Password</label>
        <input type="password" id="password" class="form-control" placeholder="••••••••" required>
      </div>

      <button id="loginBtn" class="btn btn-primary w-100 py-2 mb-3">
        <span id="btnText">Sign In</span>
        <span id="btnSpinner" class="spinner-border spinner-border-sm ms-2 d-none"></span>
      </button>

      <div class="d-flex justify-content-between small">
        <a href="forgot-password.php" class="text-info text-decoration-none">Forgot Password?</a>
        <a href="register.php" class="text-info text-decoration-none">Create Account</a>
      </div>
    </form>

    <div class="text-center mt-4 footer-text">
      © 2026 SMSFlow. All rights reserved.
    </div>
  </div>


<script>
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
