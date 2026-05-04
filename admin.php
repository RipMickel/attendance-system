<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/qr_helper.php';
require_login();

$message = '';
$msg_type = 'success';

// ── Create session ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create_session') {
        $title  = trim($_POST['title'] ?? '');
        $desc   = trim($_POST['description'] ?? '');
        $from   = $_POST['valid_from'] ?? '';
        $until  = $_POST['valid_until'] ?? '';
        $admin  = $_SESSION['admin_user'] ?? 'Admin';

        if ($title && $from && $until) {
            try {
                $sess = create_session($title, $desc, $from, $until, $admin);
                $message  = "Session <strong>" . htmlspecialchars($title) . "</strong> created successfully!";
            } catch (Exception $e) {
                $message  = "Error: " . $e->getMessage();
                $msg_type = 'danger';
            }
        } else {
            $message  = "Please fill in all required fields.";
            $msg_type = 'danger';
        }
    }

    if ($_POST['action'] === 'delete_session') {
        $sid = (int)($_POST['session_id'] ?? 0);
        if ($sid > 0) {
            db()->prepare('DELETE FROM sessions WHERE id = ?')->execute([$sid]);
            $message = "Session deleted.";
        }
    }
}

// ── Load data ───────────────────────────────────────────────
$sessions = db()->query('
    SELECT s.*, COUNT(a.id) AS total_attendance
    FROM sessions s
    LEFT JOIN attendance a ON a.session_id = s.id
    GROUP BY s.id
    ORDER BY s.created_at DESC
')->fetchAll();

$total_users    = db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$total_sessions = count($sessions);
$total_records  = db()->query('SELECT COUNT(*) FROM attendance')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard — QR Attendance</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --bg: #0f172a; --surface: #1e293b; --surface2: #243044;
    --border: #334155; --accent: #38bdf8; --accent2: #818cf8;
    --green: #4ade80; --red: #f87171; --yellow: #fbbf24;
    --text: #f1f5f9; --muted: #94a3b8;
    --mono: 'Space Mono', monospace; --sans: 'DM Sans', sans-serif;
  }

  body { font-family: var(--sans); background: var(--bg); color: var(--text); min-height: 100vh; }

  /* ── Nav ── */
  nav {
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; justify-content: space-between;
    padding: .9rem 2rem;
    position: sticky; top: 0; z-index: 100;
  }
  .nav-brand { font-family: var(--mono); font-size: .85rem; color: var(--accent); letter-spacing: .1em; display: flex; align-items: center; gap: .6rem; }
  .nav-brand svg { width: 22px; height: 22px; }
  .nav-links { display: flex; gap: 1rem; align-items: center; }
  .nav-links a { color: var(--muted); text-decoration: none; font-size: .875rem; font-weight: 500; transition: color .2s; }
  .nav-links a:hover, .nav-links a.active { color: var(--text); }
  .btn-sm {
    background: rgba(56,189,248,.12); color: var(--accent);
    border: 1px solid rgba(56,189,248,.3); border-radius: 6px;
    padding: .35rem .85rem; font-size: .8rem; font-family: var(--sans); font-weight: 600;
    cursor: pointer; text-decoration: none; transition: background .2s;
  }
  .btn-sm:hover { background: rgba(56,189,248,.22); }
  .btn-danger { background: rgba(248,113,113,.12); color: var(--red); border-color: rgba(248,113,113,.3); }
  .btn-danger:hover { background: rgba(248,113,113,.22); }

  /* ── Main layout ── */
  main { max-width: 1100px; margin: 0 auto; padding: 2rem 1.5rem; }

  /* ── Stats ── */
  .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px,1fr)); gap: 1rem; margin-bottom: 2rem; }
  .stat-card {
    background: var(--surface); border: 1px solid var(--border); border-radius: 12px;
    padding: 1.25rem 1.5rem;
  }
  .stat-label { font-size: .75rem; color: var(--muted); text-transform: uppercase; letter-spacing: .08em; font-weight: 500; }
  .stat-value { font-family: var(--mono); font-size: 2rem; font-weight: 700; margin-top: .25rem; }
  .stat-card:nth-child(1) .stat-value { color: var(--accent); }
  .stat-card:nth-child(2) .stat-value { color: var(--accent2); }
  .stat-card:nth-child(3) .stat-value { color: var(--green); }

  /* ── Section ── */
  .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
  .section-title { font-size: 1.1rem; font-weight: 600; }

  /* ── Create form ── */
  .form-card {
    background: var(--surface); border: 1px solid var(--border); border-radius: 12px;
    padding: 1.5rem; margin-bottom: 2rem;
  }
  .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
  .form-group { display: flex; flex-direction: column; gap: .4rem; }
  .form-group.full { grid-column: 1 / -1; }
  .form-group label { font-size: .75rem; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; font-weight: 500; }
  .form-group input, .form-group textarea {
    background: var(--bg); border: 1px solid var(--border); border-radius: 8px;
    padding: .65rem .9rem; color: var(--text); font-family: var(--sans); font-size: .9rem;
    transition: border-color .2s; resize: vertical;
  }
  .form-group input:focus, .form-group textarea:focus { outline: none; border-color: var(--accent); }

  .btn-primary {
    background: var(--accent); color: #0f172a; border: none; border-radius: 8px;
    padding: .7rem 1.5rem; font-weight: 600; font-family: var(--sans); font-size: .9rem;
    cursor: pointer; transition: opacity .2s;
  }
  .btn-primary:hover { opacity: .88; }

  /* ── Alert ── */
  .alert {
    border-radius: 8px; padding: .75rem 1rem; margin-bottom: 1.5rem;
    font-size: .875rem; border: 1px solid;
  }
  .alert-success { background: rgba(74,222,128,.1); border-color: rgba(74,222,128,.3); color: var(--green); }
  .alert-danger  { background: rgba(248,113,113,.1); border-color: rgba(248,113,113,.3); color: var(--red); }

  /* ── Table ── */
  .table-wrap { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; }
  table { width: 100%; border-collapse: collapse; font-size: .875rem; }
  thead { background: var(--surface2); }
  th { padding: .9rem 1rem; text-align: left; font-size: .75rem; text-transform: uppercase; letter-spacing: .07em; color: var(--muted); font-weight: 600; }
  td { padding: .85rem 1rem; border-top: 1px solid var(--border); vertical-align: middle; }
  tr:hover td { background: rgba(255,255,255,.02); }

  .badge {
    display: inline-block; border-radius: 20px; padding: .2rem .65rem; font-size: .72rem;
    font-weight: 600; font-family: var(--mono);
  }
  .badge-active   { background: rgba(74,222,128,.15); color: var(--green); }
  .badge-expired  { background: rgba(248,113,113,.15); color: var(--red); }
  .badge-upcoming { background: rgba(251,191,36,.15); color: var(--yellow); }

  .qr-thumb { width: 44px; height: 44px; border-radius: 6px; border: 1px solid var(--border); }
  .action-row { display: flex; gap: .5rem; align-items: center; flex-wrap: wrap; }

  @media (max-width: 700px) {
    .form-grid { grid-template-columns: 1fr; }
    nav { flex-direction: column; gap: .6rem; }
    .stats { grid-template-columns: 1fr 1fr; }
  }
</style>
</head>
<body>

<nav>
  <div class="nav-brand">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
      <rect x="3" y="14" width="7" height="7" rx="1"/>
      <path d="M14 14h2v2h-2zM18 14h3v3h-3zM14 18h3v3h-3zM19 19h2v2h-2z"/>
    </svg>
    QR Attendance · Admin
  </div>
  <div class="nav-links">
    <a href="admin.php" class="active">Dashboard</a>
    <a href="records.php">All Records</a>
    <a href="export.php">Export</a>
    <a href="logout.php" class="btn-sm btn-danger">Logout</a>
  </div>
</nav>

<main>

<?php if ($message): ?>
  <div class="alert alert-<?= $msg_type ?>"><?= $message ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="stats">
  <div class="stat-card">
    <div class="stat-label">Total Sessions</div>
    <div class="stat-value"><?= $total_sessions ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Registered Users</div>
    <div class="stat-value"><?= $total_users ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Attendance Records</div>
    <div class="stat-value"><?= $total_records ?></div>
  </div>
</div>

<!-- Create session form -->
<div class="form-card">
  <div class="section-header" style="margin-bottom:1.25rem">
    <span class="section-title">Create New Session</span>
  </div>
  <form method="POST">
    <input type="hidden" name="action" value="create_session">
    <div class="form-grid">
      <div class="form-group full">
        <label>Session Title *</label>
        <input type="text" name="title" placeholder="e.g. BSIT 3A — Web Dev Lecture" required>
      </div>
      <div class="form-group full">
        <label>Description</label>
        <textarea name="description" rows="2" placeholder="Optional notes about this session"></textarea>
      </div>
      <div class="form-group">
        <label>Valid From *</label>
        <input type="datetime-local" name="valid_from" required>
      </div>
      <div class="form-group">
        <label>Valid Until *</label>
        <input type="datetime-local" name="valid_until" required>
      </div>
    </div>
    <div style="margin-top:1rem">
      <button type="submit" class="btn-primary">⊕ Generate QR Code &amp; Create Session</button>
    </div>
  </form>
</div>

<!-- Sessions table -->
<div class="section-header">
  <span class="section-title">Sessions</span>
  <a href="export.php" class="btn-sm">↓ Export All</a>
</div>
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>QR</th>
        <th>Title</th>
        <th>Valid Window</th>
        <th>Status</th>
        <th>Attendance</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php if (empty($sessions)): ?>
      <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:2rem">No sessions yet. Create one above.</td></tr>
    <?php endif; ?>
    <?php foreach ($sessions as $s):
      $now   = time();
      $from  = strtotime($s['valid_from']);
      $until = strtotime($s['valid_until']);
      $status = $now < $from ? 'upcoming' : ($now > $until ? 'expired' : 'active');
      $qr_file = QR_DIR . 'session_' . $s['id'] . '_' . substr($s['token'], 0, 8) . '.png';
      $qr_url  = QR_URL  . 'session_' . $s['id'] . '_' . substr($s['token'], 0, 8) . '.png';
    ?>
      <tr>
        <td>
          <?php if (file_exists($qr_file)): ?>
            <a href="<?= htmlspecialchars($qr_url) ?>" target="_blank">
              <img src="<?= htmlspecialchars($qr_url) ?>" class="qr-thumb" alt="QR">
            </a>
          <?php else: ?>—<?php endif; ?>
        </td>
        <td>
          <strong><?= htmlspecialchars($s['title']) ?></strong><br>
          <small style="color:var(--muted)"><?= htmlspecialchars($s['description'] ?? '') ?></small>
        </td>
        <td style="font-family:var(--mono);font-size:.75rem;color:var(--muted)">
          <?= date('M d Y H:i', strtotime($s['valid_from'])) ?><br>→ <?= date('M d Y H:i', strtotime($s['valid_until'])) ?>
        </td>
        <td><span class="badge badge-<?= $status ?>"><?= $status ?></span></td>
        <td style="font-family:var(--mono);text-align:center"><?= (int)$s['total_attendance'] ?></td>
        <td>
          <div class="action-row">
            <a href="records.php?session_id=<?= $s['id'] ?>" class="btn-sm">View</a>
            <a href="export.php?session_id=<?= $s['id'] ?>" class="btn-sm">Export</a>
            <?php if (file_exists($qr_file)): ?>
              <a href="<?= htmlspecialchars($qr_url) ?>" download class="btn-sm">↓ QR</a>
            <?php endif; ?>
            <form method="POST" style="display:inline"
                  onsubmit="return confirm('Delete this session and all its attendance records?')">
              <input type="hidden" name="action" value="delete_session">
              <input type="hidden" name="session_id" value="<?= $s['id'] ?>">
              <button type="submit" class="btn-sm btn-danger">Delete</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

</main>
</body>
</html>
