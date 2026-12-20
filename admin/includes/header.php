<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' | SMSFlow Admin' : 'SMSFlow Admin' ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <?= isset($extra_head) ? $extra_head : '' ?>

  <style>
    :root {
      --bg-dark: #0f172a;
      --bg-card: rgba(2, 6, 23, 0.7);
      --bg-sidebar: #020617;
      --border-color: #1e293b;
      --text-main: #f8fafc;
      --text-muted: #94a3b8;
      --primary: #6366f1;
      --primary-glow: rgba(99, 102, 241, 0.4);
      --accent: #38bdf8;
      --success: #10b981;
      --danger: #ef4444;
      --warning: #f59e0b;
    }

    *, *::before, *::after { box-sizing: border-box; }

    body {
      background: var(--bg-dark);
      color: var(--text-main);
      font-family: 'Inter', sans-serif;
      -webkit-font-smoothing: antialiased;
      min-height: 100vh;
      overflow-x: hidden;
    }

    /* ── Scrollbar ─────────────────────────────────────────────── */
    ::-webkit-scrollbar { width: 8px; }
    ::-webkit-scrollbar-track { background: var(--bg-dark); }
    ::-webkit-scrollbar-thumb { background: var(--border-color); border-radius: 4px; }

    /* ── Sidebar ───────────────────────────────────────────────── */
    .admin-sidebar {
      background: var(--bg-sidebar);
      min-height: 100vh;
      padding: 24px 20px;
      border-right: 1px solid var(--border-color);
      position: sticky;
      top: 0;
      width: 240px;
      flex-shrink: 0;
    }

    .sidebar-logo {
      font-weight: 700;
      font-size: 1.4rem;
      letter-spacing: -0.5px;
      margin-bottom: 2rem;
      background: linear-gradient(135deg, var(--accent), var(--primary));
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .sidebar-badge {
      font-size: 0.65rem;
      padding: 2px 8px;
      border-radius: 20px;
      background: rgba(99,102,241,0.2);
      color: var(--primary);
      border: 1px solid rgba(99,102,241,0.3);
      font-weight: 600;
      letter-spacing: 0.5px;
      text-transform: uppercase;
      margin-left: 4px;
    }

    .admin-sidebar a {
      color: var(--text-muted);
      text-decoration: none;
      padding: 11px 16px;
      display: flex;
      align-items: center;
      gap: 12px;
      border-radius: 12px;
      margin-bottom: 4px;
      font-weight: 500;
      font-size: 0.9rem;
      transition: all 0.25s ease;
    }

    .admin-sidebar a:hover {
      background: rgba(255,255,255,0.04);
      color: var(--text-main);
      transform: translateX(4px);
    }

    .admin-sidebar a.active {
      background: linear-gradient(135deg, var(--primary), var(--accent));
      color: white;
      box-shadow: 0 4px 15px var(--primary-glow);
    }

    .admin-sidebar .nav-section {
      font-size: 0.7rem;
      font-weight: 700;
      letter-spacing: 1px;
      text-transform: uppercase;
      color: rgba(148,163,184,0.5);
      padding: 16px 16px 6px;
    }

    /* ── Topbar ────────────────────────────────────────────────── */
    .admin-topbar {
      background: rgba(15, 23, 42, 0.85);
      backdrop-filter: blur(12px);
      padding: 14px 32px;
      border-bottom: 1px solid var(--border-color);
      position: sticky;
      top: 0;
      z-index: 10;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .topbar-title {
      font-size: 1.2rem;
      font-weight: 600;
      margin: 0;
    }

    .admin-badge {
      background: rgba(239,68,68,0.12);
      color: var(--danger);
      border: 1px solid rgba(239,68,68,0.25);
      padding: 5px 14px;
      border-radius: 20px;
      font-weight: 600;
      font-size: 0.8rem;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    /* ── Cards ─────────────────────────────────────────────────── */
    .stat-card, .data-card {
      background: var(--bg-card);
      backdrop-filter: blur(10px);
      border-radius: 20px;
      padding: 24px;
      border: 1px solid var(--border-color);
      box-shadow: 0 4px 6px -1px rgba(0,0,0,0.15);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      position: relative;
      overflow: hidden;
    }

    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 12px 28px rgba(0,0,0,0.25);
    }

    .stat-card::before {
      content: "";
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 2px;
      background: linear-gradient(90deg, var(--primary), var(--accent), transparent);
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .stat-card:hover::before { opacity: 1; }

    .stat-label {
      color: var(--text-muted);
      font-size: 0.8rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .stat-value {
      font-size: 2rem;
      font-weight: 700;
      margin-top: 8px;
      color: var(--text-main);
    }

    .stat-icon {
      width: 48px; height: 48px;
      border-radius: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.4rem;
      margin-bottom: 16px;
    }

    .gradient-text {
      background: linear-gradient(135deg, var(--accent), var(--primary));
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
    }

    /* ── Forms ─────────────────────────────────────────────────── */
    .form-control, .form-select {
      background: rgba(0,0,0,0.25);
      border: 1px solid var(--border-color);
      color: var(--text-main);
      border-radius: 10px;
      padding: 10px 14px;
      transition: all 0.3s ease;
    }

    .form-control:focus, .form-select:focus {
      background: rgba(0,0,0,0.35);
      color: white;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(99,102,241,0.2);
    }

    .form-control::placeholder { color: var(--text-muted); }

    .form-label {
      font-weight: 500;
      color: var(--text-muted);
      font-size: 0.85rem;
      margin-bottom: 6px;
    }

    /* ── Buttons ───────────────────────────────────────────────── */
    .btn-primary {
      background: linear-gradient(135deg, var(--primary), var(--accent));
      border: none;
      border-radius: 10px;
      font-weight: 600;
      font-size: 0.875rem;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(99,102,241,0.3);
    }

    .btn-primary:hover, .btn-primary:focus {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(99,102,241,0.4);
      background: linear-gradient(135deg, #4f46e5, #0ea5e9);
    }

    .btn-danger {
      background: rgba(239,68,68,0.15);
      border: 1px solid rgba(239,68,68,0.3);
      color: var(--danger);
      border-radius: 10px;
      font-weight: 600;
      font-size: 0.875rem;
      transition: all 0.25s;
    }

    .btn-danger:hover {
      background: var(--danger);
      color: white;
      border-color: var(--danger);
    }

    .btn-success {
      background: rgba(16,185,129,0.15);
      border: 1px solid rgba(16,185,129,0.3);
      color: var(--success);
      border-radius: 10px;
      font-weight: 600;
      font-size: 0.875rem;
      transition: all 0.25s;
    }

    .btn-success:hover {
      background: var(--success);
      color: white;
      border-color: var(--success);
    }

    /* ── Tables ────────────────────────────────────────────────── */
    .table { margin-bottom: 0; color: var(--text-main); }

    .table thead th {
      background: rgba(0,0,0,0.25);
      border-bottom: 1px solid var(--border-color);
      color: var(--text-muted);
      font-weight: 700;
      padding: 14px 18px;
      text-transform: uppercase;
      font-size: 0.72rem;
      letter-spacing: 0.7px;
    }

    .table tbody td {
      border-bottom: 1px solid rgba(30,41,59,0.5);
      padding: 14px 18px;
      vertical-align: middle;
      font-size: 0.9rem;
    }

    .table tbody tr:last-child td { border-bottom: none; }
    .table tbody tr:hover { background: rgba(255,255,255,0.02); }

    /* ── Badges ────────────────────────────────────────────────── */
    .badge {
      padding: 5px 12px;
      border-radius: 20px;
      font-weight: 600;
      font-size: 0.72rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .badge-success { background: rgba(16,185,129,0.15); color: var(--success); border: 1px solid rgba(16,185,129,0.3); }
    .badge-danger  { background: rgba(239,68,68,0.15);  color: var(--danger);  border: 1px solid rgba(239,68,68,0.3); }
    .badge-warning { background: rgba(245,158,11,0.15); color: var(--warning); border: 1px solid rgba(245,158,11,0.3); }
    .badge-info    { background: rgba(56,189,248,0.15); color: var(--accent);  border: 1px solid rgba(56,189,248,0.3); }
    .badge-admin   { background: rgba(239,68,68,0.12); color: var(--danger);   border: 1px solid rgba(239,68,68,0.25); }

    /* ── Layout ────────────────────────────────────────────────── */
    .admin-layout {
      display: flex;
      min-height: 100vh;
    }

    .admin-main {
      flex: 1;
      display: flex;
      flex-direction: column;
      min-width: 0;
    }

    .admin-content {
      flex: 1;
      padding: 28px 32px;
    }

    /* ── Main content fade ─────────────────────────────────────── */
    #admin-main-content {
      transition: opacity 0.2s ease-in-out;
    }

    /* ── Alerts ────────────────────────────────────────────────── */
    .alert {
      border-radius: 12px;
      border: none;
      font-size: 0.9rem;
      font-weight: 500;
    }

    .alert-success {
      background: rgba(16,185,129,0.12);
      color: #6ee7b7;
      border: 1px solid rgba(16,185,129,0.25);
    }

    .alert-danger {
      background: rgba(239,68,68,0.12);
      color: #fca5a5;
      border: 1px solid rgba(239,68,68,0.25);
    }

    .alert-warning {
      background: rgba(245,158,11,0.12);
      color: #fcd34d;
      border: 1px solid rgba(245,158,11,0.25);
    }

    /* ── Modal overrides ───────────────────────────────────────── */
    .modal-content {
      background: #0f172a;
      border: 1px solid var(--border-color);
      border-radius: 20px;
    }

    .modal-header {
      border-bottom: 1px solid var(--border-color);
    }

    .modal-footer {
      border-top: 1px solid var(--border-color);
    }

    .btn-close {
      filter: invert(1);
    }
  </style>
</head>
<body>
<div class="admin-layout">

  <?php include_once "sidebar.php"; ?>

  <div class="admin-main">
    <?php include_once "topbar.php"; ?>

    <div class="admin-content" id="admin-main-content">
