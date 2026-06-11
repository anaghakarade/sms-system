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
<html>
<head>
  <meta charset="UTF-8">
  <title>Register | SMSFlow</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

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

    .card-box {
      background: rgba(255,255,255,0.08);
      backdrop-filter: blur(14px);
      border-radius: 20px;
      padding: 35px;
      color: white;
      width: 100%;
      max-width: 420px;
      box-shadow: 0 20px 50px rgba(0,0,0,0.4);
    }

    .form-control {
      background: rgba(255,255,255,0.15);
      border: none;
      color: white;
      border-radius: 12px;
    }

    .form-control::placeholder { color: #cbd5f5; }

    .btn-primary {
      background: linear-gradient(135deg, #38bdf8, #6366f1);
      border: none;
      border-radius: 12px;
    }

    .btn-primary:hover { filter: brightness(1.1); }
  </style>
</head>
<body>

<div class="card-box">
    <h3 class="text-center mb-4">📝 Create Account</h3>

    <div id="alertBox"></div>

    <form id="registerForm">
        <div class="mb-3">
            <label>Email</label>
            <input type="email" id="email" class="form-control" placeholder="you@example.com" required>
        </div>

        <div class="mb-4">
            <label>Password</label>
            <input type="password" id="password" class="form-control" placeholder="Create strong password" required>
        </div>

        <button class="btn btn-primary w-100">Register</button>
    </form>

    <div class="text-center mt-3">
        <a href="login.php" class="text-info">Already have account? Login</a>
    </div>
</div>

<script>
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