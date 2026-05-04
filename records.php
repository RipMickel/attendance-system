<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : null;

// Load sessions for filter dropdown
$sessions = db()->query('SELECT id, title FROM sessions ORDER BY created_at DESC')->fetchAll();

// Build query
if ($session_id) {
    $sql = '
        SELECT
            s.title AS session_title, s.valid_from,
            COALESCE(u.name, a.guest_name)   AS name,
            COALESCE(u.email, a.guest_email) AS email,
            COALESCE(u.student_id, \'-\')    AS student_id,
            a.scanned_at, a.ip_address
        FROM attendance a
        LEFT JOIN sessions s ON s.id = a.session_id
        LEFT JOIN users    u ON u.id = a.user_id
        WHERE a.session_id = ?
        ORDER BY a.scanned_at DESC
    ';
    $stmt = db()->prepare($sql);
    $stmt->execute([$session_id]);
} else {
    $sql = '
        SELECT
            s.title AS session_title, s.valid_from,
            COALESCE(u.name, a.guest_name)   AS name,
            COALESCE(u.email, a.guest_email) AS email,
            COALESCE(u.student_id, \'-\')    AS student_id,
            a.scanned_at, a.ip_address
        FROM attendance a
        LEFT JOIN sessions s ON s.id = a.session_id
        LEFT JOIN users    u ON u.id = a.user_id
        ORDER BY a.scanned_at DESC
        LIMIT 500
    ';
    $stmt = db()->query($sql);
}
$records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Attendance Records — QR Attendance</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --bg:#0f172a; --surface:#1e293b; --surface2:#243044; --border:#334155;
    --accent:#38bdf8; --green:#4ade80; --text:#f1f5f9; --muted:#94a3b8;
    --mono:'Space Mono',monospace; --sans:'DM Sans',sans-serif;
  }
  body { font-family:var(--sans); background:var(--bg); color:var(--text); min-height:100vh; }

  nav {
    background:var(--surface); border-bottom:1px solid var(--border);
    display:flex; align-items:center; justify-content:space-between; padding:.9rem 2rem;
    position:sticky; top:0; z-index:100;
  }
  .nav-brand { font-family:var(--mono); font-size:.85rem; color:var(--accent); letter-spacing:.1em; }
  .nav-links { display:flex; gap:1rem; align-items:center; }
  .nav-links a { color:var(--muted); text-decoration:none; font-size:.875rem; font-weight:500; transition:color .2s; }
  .nav-links a:hover, .nav-links a.active { color:var(--text); }
  .btn-sm { background:rgba(56,189,248,.12); color:var(--accent); border:1px solid rgba(56,189,248,.3); border-radius:6px; padding:.35rem .85rem; font-size:.8rem; font-family:var(--sans); font-weight:600; cursor:pointer; text-decoration:none; transition:background .2s; }
  .btn-sm:hover { background:rgba(56,189,248,.22); }
  .btn-danger { background:rgba(248,113,113,.12); color:#f87171; border-color:rgba(248,113,113,.3); }

  main { max-width:1100px; margin:0 auto; padding:2rem 1.5rem; }

  .toolbar {
    display:flex; gap:1rem; align-items:center; justify-content:space-between;
    margin-bottom:1.5rem; flex-wrap:wrap;
  }
  .toolbar h1 { font-size:1.2rem; font-weight:600; }

  .filter-row { display:flex; gap:.75rem; align-items:center; flex-wrap:wrap; }
  select {
    background:var(--surface); border:1px solid var(--border); border-radius:8px;
    color:var(--text); padding:.5rem .9rem; font-family:var(--sans); font-size:.875rem;
    cursor:pointer;
  }
  select:focus { outline:none; border-color:var(--accent); }

  input[type=search] {
    background:var(--surface); border:1px solid var(--border); border-radius:8px;
    color:var(--text); padding:.5rem .9rem; font-family:var(--sans); font-size:.875rem;
    width:220px;
  }
  input[type=search]:focus { outline:none; border-color:var(--accent); }
  input[type=search]::placeholder { color:var(--muted); }

  .table-wrap { background:var(--surface); border:1px solid var(--border); border-radius:12px; overflow:auto; }
  table { width:100%; border-collapse:collapse; font-size:.85rem; min-width:700px; }
  thead { background:var(--surface2); }
  th { padding:.85rem 1rem; text-align:left; font-size:.72rem; text-transform:uppercase; letter-spacing:.07em; color:var(--muted); font-weight:600; white-space:nowrap; }
  td { padding:.8rem 1rem; border-top:1px solid var(--border); vertical-align:middle; }
  tr:hover td { background:rgba(255,255,255,.025); }
  .mono { font-family:var(--mono); font-size:.75rem; }
  .empty { text-align:center; color:var(--muted); padding:3rem; }

  .count-badge {
    background:rgba(56,189,248,.1); color:var(--accent); border:1px solid rgba(56,189,248,.2);
    border-radius:20px; padding:.15rem .6rem; font-family:var(--mono); font-size:.75rem; margin-left:.5rem;
  }
</style>
</head>
<body>

<nav>
  <div class="nav-brand">QR Attendance · Records</div>
  <div class="nav-links">
    <a href="admin.php">Dashboard</a>
    <a href="records.php" class="active">Records</a>
    <a href="export.php">Export</a>
    <a href="logout.php" class="btn-sm btn-danger">Logout</a>
  </div>
</nav>

<main>
  <div class="toolbar">
    <h1>
      Attendance Records
      <span class="count-badge"><?= count($records) ?></span>
    </h1>
    <div class="filter-row">
      <input type="search" id="searchBox" placeholder="Search name or email…">
      <form method="GET" style="display:contents">
        <select name="session_id" onchange="this.form.submit()">
          <option value="">All Sessions</option>
          <?php foreach ($sessions as $s): ?>
            <option value="<?= $s['id'] ?>" <?= $session_id == $s['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($s['title']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
      <a href="export.php<?= $session_id ? '?session_id='.$session_id : '' ?>" class="btn-sm">↓ Export XLSX</a>
    </div>
  </div>

  <div class="table-wrap">
    <table id="recordsTable">
      <thead>
        <tr>
          <th>#</th>
          <th>Session</th>
          <th>Name</th>
          <th>Email</th>
          <th>Student ID</th>
          <th>Scanned At</th>
          <th>IP</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($records)): ?>
          <tr><td colspan="7" class="empty">No attendance records found.</td></tr>
        <?php endif; ?>
        <?php foreach ($records as $i => $r): ?>
          <tr>
            <td class="mono" style="color:var(--muted)"><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($r['session_title']) ?></td>
            <td><strong><?= htmlspecialchars($r['name']) ?></strong></td>
            <td class="mono" style="font-size:.78rem"><?= htmlspecialchars($r['email']) ?></td>
            <td class="mono"><?= htmlspecialchars($r['student_id']) ?></td>
            <td class="mono"><?= date('M d, Y H:i:s', strtotime($r['scanned_at'])) ?></td>
            <td class="mono" style="color:var(--muted);font-size:.72rem"><?= htmlspecialchars($r['ip_address'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</main>

<script>
// Live search filter
document.getElementById('searchBox').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#recordsTable tbody tr').forEach(tr => {
        const text = tr.innerText.toLowerCase();
        tr.style.display = text.includes(q) ? '' : 'none';
    });
});
</script>
</body>
</html>
