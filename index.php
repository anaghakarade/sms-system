<?php
session_start();

$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin    = $isLoggedIn && (($_SESSION['role'] ?? '') === 'admin');
$dashHref   = $isAdmin ? 'admin/dashboard.php' : 'public/dashboard.php';
$cssVer     = @filemtime(__DIR__ . '/assets/css/style.css') ?: time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>SMSFlow | Enterprise SMS &amp; Wallet Platform</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css?v=<?= $cssVer ?>" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    .landing-nav {
      background: rgba(7, 9, 13, 0.92);
      border-bottom: 1px solid var(--border-color);
      backdrop-filter: blur(10px);
      position: sticky;
      top: 0;
      z-index: 1030;
    }

    .landing-hero {
      background-color: var(--brand-primary);
      background-image: radial-gradient(70% 90% at 85% 0%, rgba(0, 51, 160, 0.35), rgba(0, 0, 0, 0) 65%);
      border-bottom: 1px solid var(--border-color);
      padding: 88px 0 80px;
    }

    .hero-title {
      font-family: var(--font-display);
      font-size: clamp(2.4rem, 5.2vw, 4.25rem);
      font-weight: 700;
      line-height: 1.02;
      letter-spacing: -0.035em;
      color: #FFFFFF;
      margin-bottom: 20px;
    }

    .hero-subtitle {
      color: var(--text-secondary);
      font-size: 1.08rem;
      line-height: 1.65;
      max-width: 600px;
      margin-bottom: 32px;
    }

    .landing-section {
      padding: 72px 0;
    }

    .landing-footer {
      background: var(--brand-primary);
      border-top: 1px solid var(--border-color);
      padding: 36px 0;
    }
  </style>
</head>
<body>

  <!-- Top Navigation -->
  <header class="landing-nav">
    <div class="container py-3 d-flex justify-content-between align-items-center gap-3">
      <a href="index.php" class="d-inline-flex align-items-center gap-2 text-decoration-none text-white fw-bold" style="font-family: var(--font-display); font-size: 1.35rem; letter-spacing: -0.03em;">
        <span class="sidebar-logo-mark" aria-hidden="true"><i data-lucide="message-circle"></i></span>
        <span>SMSFlow</span>
      </a>

      <nav class="d-none d-md-flex align-items-center gap-4" aria-label="Primary">
        <a href="#features" class="auth-link">Capabilities</a>
        <a href="#architecture" class="auth-link">Architecture</a>
        <a href="api/v1/health.php" class="auth-link">System Health</a>
      </nav>

      <div class="d-flex align-items-center gap-2">
        <?php if ($isLoggedIn): ?>
          <a href="<?= $dashHref ?>" class="btn btn-primary btn-sm">
            <i data-lucide="layout-dashboard" aria-hidden="true"></i>
            <?= $isAdmin ? 'Admin Console' : 'Dashboard' ?>
          </a>
        <?php else: ?>
          <a href="public/login.php" class="btn btn-outline-light btn-sm">Sign In</a>
          <a href="public/register.php" class="btn btn-primary btn-sm">Get Started</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <!-- Hero Section -->
  <section class="landing-hero">
    <div class="container">
      <div class="row align-items-center g-5">
        <div class="col-12 col-lg-7">
          <span class="page-eyebrow">Messaging Infrastructure</span>
          <h1 class="hero-title">Reliable SMS delivery, engineered for precision.</h1>
          <p class="hero-subtitle">
            Dispatch single and multi-recipient SMS, manage Razorpay-backed wallet billing with automated GST, and monitor real-time delivery logs from one unified console.
          </p>
          <div class="d-flex flex-wrap gap-3">
            <?php if ($isLoggedIn): ?>
              <a href="<?= $dashHref ?>" class="btn btn-primary">
                <i data-lucide="layout-dashboard" aria-hidden="true"></i> Open Dashboard
              </a>
              <a href="public/send-sms.php" class="btn btn-outline-light">
                <i data-lucide="send" aria-hidden="true"></i> Send SMS
              </a>
            <?php else: ?>
              <a href="public/register.php" class="btn btn-primary">
                <i data-lucide="send" aria-hidden="true"></i> Create Free Account
              </a>
              <a href="public/login.php" class="btn btn-outline-light">
                Sign In <i data-lucide="arrow-right" aria-hidden="true"></i>
              </a>
            <?php endif; ?>
          </div>
        </div>

        <div class="col-12 col-lg-5">
          <div class="data-card" style="border-top: 2px solid var(--brand-gold);">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="page-eyebrow mb-0">Platform Stack</span>
              <span class="badge badge-success"><i data-lucide="circle-check" aria-hidden="true"></i> Ready</span>
            </div>
            <div class="d-flex flex-column gap-3">
              <div class="p-3" style="background: var(--bg-input); border: 1px solid var(--border-color); border-radius: var(--radius-md);">
                <div class="small text-muted text-uppercase mb-1" style="letter-spacing: 0.12em; font-size: 11px;">Queue &amp; Delivery</div>
                <div class="fw-semibold">Database-backed SMS queue with retry worker</div>
              </div>
              <div class="p-3" style="background: var(--bg-input); border: 1px solid var(--border-color); border-radius: var(--radius-md);">
                <div class="small text-muted text-uppercase mb-1" style="letter-spacing: 0.12em; font-size: 11px;">Wallet &amp; Billing</div>
                <div class="fw-semibold">Razorpay checkout, signature verification &amp; 18% GST</div>
              </div>
              <div class="p-3" style="background: var(--bg-input); border: 1px solid var(--border-color); border-radius: var(--radius-md);">
                <div class="small text-muted text-uppercase mb-1" style="letter-spacing: 0.12em; font-size: 11px;">API Gateway</div>
                <div class="fw-semibold font-monospace" style="font-size: 0.85rem;">GET /api/v1/health.php</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Capabilities -->
  <section id="features" class="landing-section">
    <div class="container">
      <div class="mb-5">
        <span class="page-eyebrow">Capabilities</span>
        <h2 class="page-heading">Everything needed to run SMS operations</h2>
      </div>

      <div class="row g-3">
        <div class="col-12 col-md-6 col-lg-3">
          <div class="stat-card">
            <div class="stat-icon" aria-hidden="true"><i data-lucide="send"></i></div>
            <h3 class="card-title-sm mb-2">Instant Dispatch</h3>
            <p class="text-muted small mb-0">Send single or comma-separated multi-recipient SMS with live character and segment counting.</p>
          </div>
        </div>

        <div class="col-12 col-md-6 col-lg-3">
          <div class="stat-card">
            <div class="stat-icon stat-icon--wallet" aria-hidden="true"><i data-lucide="wallet"></i></div>
            <h3 class="card-title-sm mb-2">Razorpay Wallet</h3>
            <p class="text-muted small mb-0">Secure wallet recharges with automatic GST calculation, signature verification, and instant balance updates.</p>
          </div>
        </div>

        <div class="col-12 col-md-6 col-lg-3">
          <div class="stat-card">
            <div class="stat-icon" aria-hidden="true"><i data-lucide="chart-no-axes-combined"></i></div>
            <h3 class="card-title-sm mb-2">Delivery Reports</h3>
            <p class="text-muted small mb-0">Filter message logs by recipient, date range, and delivery status, and export transactions to CSV.</p>
          </div>
        </div>

        <div class="col-12 col-md-6 col-lg-3">
          <div class="stat-card">
            <div class="stat-icon" aria-hidden="true"><i data-lucide="settings"></i></div>
            <h3 class="card-title-sm mb-2">Admin Controls</h3>
            <p class="text-muted small mb-0">Manage user balances, configure tiered SMS pricing slabs, and audit system logs in one place.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Architecture Strip -->
  <section id="architecture" class="landing-section pt-0">
    <div class="container">
      <div class="data-card d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-4">
        <div>
          <span class="page-eyebrow">Modular Monolith</span>
          <h2 class="card-title-sm mb-2">Pluggable SMS &amp; Payment Drivers</h2>
          <p class="text-muted mb-0">Swap between 2Factor, Fast2SMS, Razorpay, and mock drivers in <code>config/services.php</code> without changing business logic.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
          <a href="api/v1/health.php" class="btn btn-outline-light">
            <i data-lucide="code" aria-hidden="true"></i> Health Endpoint
          </a>
          <a href="public/login.php" class="btn btn-primary">
            Sign In <i data-lucide="arrow-right" aria-hidden="true"></i>
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="landing-footer">
    <div class="container d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 small text-muted">
      <div class="d-flex align-items-center gap-2">
        <span class="gold-rule" style="width: 18px;"></span>
        <span>© 2026 SMSFlow. Enterprise Messaging Platform.</span>
      </div>
      <div class="d-flex gap-4">
        <a href="public/login.php" class="auth-link">Sign In</a>
        <a href="public/register.php" class="auth-link">Register</a>
        <a href="api/v1/health.php" class="auth-link">API Health</a>
      </div>
    </div>
  </footer>

  <script>if (window.lucide) lucide.createIcons();</script>
</body>
</html>
