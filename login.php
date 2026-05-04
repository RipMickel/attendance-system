<?php
require_once __DIR__ . '/includes/auth.php';
session_start_safe();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    if (admin_login($u, $p)) {
        header('Location: admin.php');
        exit;
    }
    $error = 'Invalid username or password.';
}

if (is_logged_in()) {
    header('Location: admin.php');
    exit;
   
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login — QR Attendance</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --bg: #0f172a;
    --surface: #1e293b;
    --border: #334155;
    --accent: #38bdf8;
    --accent2: #818cf8;
    --text: #f1f5f9;
    --muted: #94a3b8;
    --danger: #f87171;
    --mono: 'Space Mono', monospace;
    --sans: 'DM Sans', sans-serif;
  }

  body {
    font-family: var(--sans);
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    display: grid;
    place-items: center;
    padding: 1rem;
    background-image:
      radial-gradient(circle at 20% 20%, rgba(56,189,248,.08) 0%, transparent 50%),
      radial-gradient(circle at 80% 80%, rgba(129,140,248,.08) 0%, transparent 50%);
  }

  .card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 2.5rem 2rem;
    width: 100%;
    max-width: 400px;
    box-shadow: 0 25px 60px rgba(0,0,0,.5);
  }

  .logo {
    font-family: var(--mono);
    font-size: .75rem;
    letter-spacing: .15em;
    color: var(--accent);
    text-transform: uppercase;
    margin-bottom: 1.75rem;
    display: flex;
    align-items: center;
    gap: .5rem;
  }
  .logo svg { width: 20px; height: 20px; }

  h1 {
    font-size: 1.6rem;
    font-weight: 600;
    line-height: 1.2;
    margin-bottom: .5rem;
  }
  .subtitle {
    color: var(--muted);
    font-size: .9rem;
    margin-bottom: 2rem;
  }

  label {
    display: block;
    font-size: .8rem;
    font-weight: 500;
    letter-spacing: .04em;
    color: var(--muted);
    text-transform: uppercase;
    margin-bottom: .4rem;
  }
  input {
    width: 100%;
    background: var(--bg);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: .7rem 1rem;
    color: var(--text);
    font-family: var(--sans);
    font-size: .95rem;
    transition: border-color .2s;
    margin-bottom: 1.2rem;
  }
  input:focus { outline: none; border-color: var(--accent); }

  .btn {
    width: 100%;
    background: var(--accent);
    color: #0f172a;
    border: none;
    border-radius: 8px;
    padding: .8rem;
    font-family: var(--sans);
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: opacity .2s, transform .1s;
    margin-top: .5rem;
  }
  .btn:hover { opacity: .9; }
  .btn:active { transform: scale(.98); }

  .error {
    background: rgba(248,113,113,.1);
    border: 1px solid rgba(248,113,113,.3);
    color: var(--danger);
    border-radius: 8px;
    padding: .7rem 1rem;
    font-size: .875rem;
    margin-bottom: 1.2rem;
  }

  .hint {
    text-align: center;
    color: var(--muted);
    font-size: .78rem;
    margin-top: 1.5rem;
    font-family: var(--mono);
  }
</style>
</head>
<body>
<div class="card">
  <div class="logo">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
      <rect x="3" y="14" width="7" height="7" rx="1"/>
      <path d="M14 14h2v2h-2zM18 14h3v3h-3zM14 18h3v3h-3zM19 19h2v2h-2z"/>
    </svg>
    QR Attendance
  </div>

  <h1>Admin Login</h1>
  <p class="subtitle">Sign in to manage sessions &amp; records</p>

  <?php if ($error): ?>
    <div class="error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <label for="username">Username</label>
    <input type="text" id="username" name="username" required autocomplete="username"
           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">

    <label for="password">Password</label>
    <input type="password" id="password" name="password" required autocomplete="current-password">

    <button type="submit" class="btn">Sign In →</button>
  </form>

  <p class="hint">Default: admin / Admin@1234 — change after first login</p>
</div>
</body>
</html>
