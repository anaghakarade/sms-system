<?php
session_start();
require_once __DIR__ . "/../config/db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

  header("Content-Type: application/json");

  $data = json_decode(file_get_contents("php://input"), true);

  $email = trim($data['email'] ?? '');
  $password = trim($data['password'] ?? '');

  if (!$email || !$password) {
    echo json_encode([
      "success" => false,
      "message" => "All fields required"
    ]);
    exit;
  }

  // Check if email already exists
  $check = $conn->prepare("SELECT id FROM users WHERE email=?");
  $check->bind_param("s", $email);
  $check->execute();
  $result = $check->get_result();

  if ($result->num_rows > 0) {
    echo json_encode([
      "success" => false,
      "message" => "Email already registered"
    ]);
    exit;
  }

  // Hash password
  $hashed = password_hash($password, PASSWORD_DEFAULT);

  $stmt = $conn->prepare("INSERT INTO users (email, password) VALUES (?, ?)");
  $stmt->bind_param("ss", $email, $hashed);
  $stmt->execute();

  echo json_encode([
    "success" => true
  ]);
  exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Create Account | SMSFlow</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
      <h1 class="auth-title">Create account</h1>
      <p class="auth-subtitle">Start sending SMS with your SMSFlow workspace</p>
    </div>

    <div id="alertBox" role="alert" aria-live="polite"></div>

    <form id="registerForm">
        <div class="mb-3">
            <label for="email" class="form-label">Email address</label>
            <input type="email" id="email" class="form-control" placeholder="you@example.com" autocomplete="email" required>
        </div>

        <div class="mb-4">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" class="form-control" placeholder="Create a strong password" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">Create Account</button>
    </form>

    <div class="text-center mt-4 pt-3 border-top" style="border-color: var(--border-color) !important;">
        <a href="login.php" class="auth-link"><i data-lucide="arrow-left" style="width:15px;height:15px;" aria-hidden="true"></i> Already have an account? Sign in</a>
    </div>
</main>

<script>
if (window.lucide) lucide.createIcons();
const form = document.getElementById("registerForm");
const alertBox = document.getElementById("alertBox");

    form.addEventListener("submit", async (e) => {
      e.preventDefault();

      alertBox.innerHTML = "";

      const email = document.getElementById("email").value.trim();
      const password = document.getElementById("password").value.trim();

      const res = await fetch("register.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ email, password })
      });

      const data = await res.json();

      if (data.success) {
        alertBox.innerHTML = `<div class="alert alert-success">Account created! Redirecting...</div>`;
        setTimeout(() => {
          window.location.href = "login.php";
        }, 1200);
      } else {
        alertBox.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
      }
    });
  </script>

</body>

</html>