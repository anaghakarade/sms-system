<?php
session_start();
require_once __DIR__ . "/../config/db.php";

$message = "";
$message_type = "";
$valid_token = false;
$user_id = null;

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');

if (!$token) {
    $message = "Invalid or missing recovery token.";
    $message_type = "danger";
} else {
    // Verify token exists and is not expired
    $stmt = $conn->prepare("SELECT id, email FROM users WHERE reset_token = ? AND reset_expires > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $user = $res->fetch_assoc();
        $user_id = $user['id'];
        $valid_token = true;

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $password = trim($_POST['password'] ?? '');
            $confirm_password = trim($_POST['confirm_password'] ?? '');

            if (strlen($password) < 6) {
                $message = "Password must be at least 6 characters long.";
                $message_type = "danger";
            } elseif ($password !== $confirm_password) {
                $message = "Passwords do not match.";
                $message_type = "danger";
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt_update = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
                $stmt_update->bind_param("si", $hashed, $user_id);
                if ($stmt_update->execute()) {
                    $message = "Password updated successfully! Redirecting to login...";
                    $message_type = "success";
                    $valid_token = false; // Hide form on success

                    // Log system action
                    $log_msg = "Password reset successfully for " . $user['email'];
                    $stmt_log = $conn->prepare("INSERT INTO system_logs (type, message) VALUES ('auth_success', ?)");
                    $stmt_log->bind_param("s", $log_msg);
                    $stmt_log->execute();
                    
                    header("refresh:2;url=login.php");
                } else {
                    $message = "Could not update password. Try again.";
                    $message_type = "danger";
                }
            }
        }
    } else {
        $message = "The password recovery token is invalid or has expired.";
        $message_type = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Change Password | SMSFlow</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    body {
      min-height: 100vh;
      background: linear-gradient(135deg, #0f172a, #1e293b);
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: "Segoe UI", sans-serif;
    }

    .reset-card {
      background: rgba(255, 255, 255, 0.08);
      backdrop-filter: blur(14px);
      border-radius: 20px;
      padding: 35px;
      color: white;
      width: 100%;
      max-width: 450px;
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
      padding: 12px;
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
      padding: 12px;
    }

    .btn-primary:hover { filter: brightness(1.1); }

    .footer-text {
      font-size: 0.85rem;
      color: #cbd5f5;
    }
  </style>
</head>
<body>

  <div class="reset-card">
    <div class="text-center mb-4">
      <h3 class="brand">📩 SMS<span>Flow</span></h3>
      <p class="text-light opacity-75 mb-0">Set New Account Password</p>
    </div>

    <?php if ($message): ?>
      <div class="alert alert-<?= $message_type ?> py-2 text-center small">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <?php if ($valid_token): ?>
      <form method="POST">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        
        <div class="mb-3">
          <label class="form-label">New Password</label>
          <input type="password" name="password" class="form-control" placeholder="At least 6 characters" required>
        </div>

        <div class="mb-4">
          <label class="form-label">Confirm New Password</label>
          <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
          Update Password
        </button>
      </form>
    <?php endif; ?>

    <div class="text-center mt-4 footer-text">
      <a href="login.php" class="text-info text-decoration-none"><i class="bi bi-arrow-left"></i> Back to Login</a>
    </div>
  </div>

</body>
</html>
