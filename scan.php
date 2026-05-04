<?php
// scan.php — Public page shown after scanning QR code
require_once __DIR__ . '/config.php';

$token   = trim($_GET['token'] ?? '');
$status  = 'idle';   // idle | success | duplicate | expired | invalid | error
$session = null;
$msg     = '';

// ── Validate token ──────────────────────────────────────────
if ($token === '') {
    $status = 'invalid';
    $msg    = 'No QR token provided. Please scan a valid QR code.';
} else {
    $stmt = db()->prepare('SELECT * FROM sessions WHERE token = ? LIMIT 1');
    $stmt->execute([$token]);
    $session = $stmt->fetch();

    if (!$session) {
        $status = 'invalid';
        $msg    = 'This QR code is not recognised.';
    } else {
        $now   = time();
        $from  = strtotime($session['valid_from']);
        $until = strtotime($session['valid_until']);

        if ($now < $from) {
            $status = 'expired';
            $msg    = 'This session has not started yet. It opens at ' . date('h:i A, M d Y', $from) . '.';
        } elseif ($now > $until) {
            $status = 'expired';
            $msg    = 'This QR code has expired. The session ended at ' . date('h:i A, M d Y', $until) . '.';
        }
    }
}

// ── Process form submission ─────────────────────────────────
if ($status === 'idle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $sid   = (int)$session['id'];
    $ip    = $_SERVER['REMOTE_ADDR'] ?? null;

    if (!$name || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $status = 'error';
        $msg    = 'Please provide a valid name and email address.';
    } else {
        // Check if registered user exists
        $ustmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $ustmt->execute([$email]);
        $user = $ustmt->fetch();
        $user_id = $user ? (int)$user['id'] : null;

        // Duplicate check
        $dup = false;
        if ($user_id !== null) {
            $dstmt = db()->prepare('SELECT id FROM attendance WHERE session_id=? AND user_id=? LIMIT 1');
            $dstmt->execute([$sid, $user_id]);
            $dup = (bool)$dstmt->fetch();
        } else {
            $dstmt = db()->prepare('SELECT id FROM attendance WHERE session_id=? AND guest_email=? LIMIT 1');
            $dstmt->execute([$sid, $email]);
            $dup = (bool)$dstmt->fetch();
        }

        if ($dup) {
            $status = 'duplicate';
            $msg    = 'You have already checked in to this session!';
        } else {
            try {
                if ($user_id !== null) {
                    $ins = db()->prepare('INSERT INTO attendance (session_id, user_id, ip_address) VALUES (?, ?, ?)');
                    $ins->execute([$sid, $user_id, $ip]);
                } else {
                    $ins = db()->prepare('INSERT INTO attendance (session_id, guest_name, guest_email, ip_address) VALUES (?, ?, ?, ?)');
                    $ins->execute([$sid, $name, $email, $ip]);
                }
                $status = 'success';
                $msg    = "You're checked in, {$name}! Your attendance has been recorded.";
            } catch (Exception $e) {
                $status = 'error';
                $msg    = 'Database error. Please try again.';
            }
        }
    }
}

$session_name = $session ? htmlspecialchars($session['title']) : 'Session';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Check In — <?= $session_name ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --bg: #0f172a; --surface: #1e293b; --border: #334155;
    --accent: #38bdf8; --green: #4ade80; --red: #f87171; --yellow: #fbbf24;
    --text: #f1f5f9; --muted: #94a3b8;
    --mono: 'Space Mono', monospace; --sans: 'DM Sans', sans-serif;
  }
  body {
    font-family: var(--sans); background: var(--bg); color: var(--text);
    min-height: 100vh; display: grid; place-items: center; padding: 1.5rem;
    background-image:
      radial-gradient(circle at 15% 30%, rgba(56,189,248,.07) 0%, transparent 50%),
      radial-gradient(circle at 85% 70%, rgba(74,222,128,.06) 0%, transparent 50%);
  }

  .card {
    background: var(--surface); border: 1px solid var(--border); border-radius: 20px;
    padding: 2.5rem 2rem; width: 100%; max-width: 440px;
    box-shadow: 0 30px 80px rgba(0,0,0,.5);
    animation: fadeUp .4s ease;
  }
  @keyframes fadeUp { from { opacity:0; transform:translateY(16px); } to { opacity:1; transform:none; } }

  .session-tag {
    font-family: var(--mono); font-size: .7rem; color: var(--accent);
    text-transform: uppercase; letter-spacing: .12em;
    background: rgba(56,189,248,.1); border: 1px solid rgba(56,189,248,.2);
    display: inline-block; border-radius: 20px; padding: .25rem .75rem;
    margin-bottom: 1.25rem;
  }

  h1 { font-size: 1.6rem; font-weight: 600; line-height: 1.2; margin-bottom: .4rem; }
  .sub { color: var(--muted); font-size: .875rem; margin-bottom: 2rem; }

  label { display: block; font-size: .75rem; font-weight: 500; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; margin-bottom: .4rem; }
  input {
    width: 100%; background: var(--bg); border: 1px solid var(--border); border-radius: 10px;
    padding: .75rem 1rem; color: var(--text); font-family: var(--sans); font-size: .95rem;
    transition: border-color .2s; margin-bottom: 1.1rem;
  }
  input:focus { outline: none; border-color: var(--accent); }

  .btn {
    width: 100%; background: var(--accent); color: #0f172a; border: none; border-radius: 10px;
    padding: .85rem; font-family: var(--sans); font-size: 1rem; font-weight: 700;
    cursor: pointer; transition: opacity .2s, transform .1s; letter-spacing: .01em;
  }
  .btn:hover { opacity: .88; }
  .btn:active { transform: scale(.98); }

  /* Status screens */
  .status-icon {
    width: 80px; height: 80px; border-radius: 50%; display: grid; place-items: center;
    margin: 0 auto 1.5rem; font-size: 2rem;
  }
  .status-success { background: rgba(74,222,128,.15); border: 2px solid rgba(74,222,128,.3); color: var(--green); }
  .status-duplicate { background: rgba(251,191,36,.15); border: 2px solid rgba(251,191,36,.3); color: var(--yellow); }
  .status-error, .status-expired, .status-invalid { background: rgba(248,113,113,.15); border: 2px solid rgba(248,113,113,.3); color: var(--red); }

  .status-title { font-size: 1.4rem; font-weight: 600; text-align: center; margin-bottom: .6rem; }
  .status-msg { color: var(--muted); text-align: center; font-size: .9rem; line-height: 1.6; }

  .timestamp {
    font-family: var(--mono); font-size: .7rem; color: var(--muted);
    text-align: center; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid var(--border);
  }

  .pulse { animation: pulse 2s infinite; }
  @keyframes pulse { 0%,100%{ box-shadow: 0 0 0 0 rgba(74,222,128,.4); } 50%{ box-shadow: 0 0 0 12px rgba(74,222,128,0); } }
</style>
</head>
<body>
<div class="card">

<?php if ($status === 'idle'): ?>
  <!-- Check-in form -->
  <div class="session-tag">Session Check-In</div>
  <h1><?= $session_name ?></h1>
  <p class="sub">Enter your details to mark your attendance</p>

  <?php if ($msg): ?>
    <div style="background:rgba(248,113,113,.1);border:1px solid rgba(248,113,113,.3);color:var(--red);border-radius:8px;padding:.65rem .9rem;margin-bottom:1rem;font-size:.85rem">
      <?= htmlspecialchars($msg) ?>
    </div>
  <?php endif; ?>

  <form method="POST">
    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
    <label>Full Name *</label>
    <input type="text" name="name" placeholder="Juan Dela Cruz" required
           value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
    <label>Email Address *</label>
    <input type="email" name="email" placeholder="juan@example.com" required
           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
    <button type="submit" class="btn">✓ Mark My Attendance</button>
  </form>

  <div class="timestamp">
    Session window: <?= date('M d, H:i', strtotime($session['valid_from'])) ?>
    → <?= date('H:i', strtotime($session['valid_until'])) ?>
  </div>

<?php elseif ($status === 'success'): ?>
  <div class="status-icon status-success pulse">✓</div>
  <div class="status-title">Attendance Recorded!</div>
  <p class="status-msg"><?= htmlspecialchars($msg) ?></p>
  <div class="timestamp"><?= date('l, F d Y — h:i:s A') ?></div>

<?php elseif ($status === 'duplicate'): ?>
  <div class="status-icon status-duplicate">⚠</div>
  <div class="status-title">Already Checked In</div>
  <p class="status-msg"><?= htmlspecialchars($msg) ?></p>
  <div class="timestamp"><?= date('l, F d Y — h:i:s A') ?></div>

<?php elseif ($status === 'expired'): ?>
  <div class="status-icon status-expired">✕</div>
  <div class="status-title">Session <?= $now < strtotime($session['valid_from'] ?? 'now') ? 'Not Started' : 'Expired' ?></div>
  <p class="status-msg"><?= htmlspecialchars($msg) ?></p>

<?php else: ?>
  <div class="status-icon status-error">✕</div>
  <div class="status-title">Invalid QR Code</div>
  <p class="status-msg"><?= htmlspecialchars($msg) ?></p>
<?php endif; ?>

</div>
</body>
</html>
