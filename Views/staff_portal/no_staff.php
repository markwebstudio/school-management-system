<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Portal — <?= esc($school['schl_name'] ?? 'School') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Public Sans',sans-serif;background:#f0faf6;min-height:100vh;
     display:flex;align-items:center;justify-content:center;padding:24px}
.card{background:#fff;border-radius:18px;padding:48px 40px;max-width:440px;width:100%;
      text-align:center;box-shadow:0 8px 32px rgba(32,201,151,.12)}
.icon-wrap{width:72px;height:72px;border-radius:50%;background:#fff5e0;
           display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:2.2rem}
h2{font-size:1.25rem;font-weight:800;color:#1e3a30;margin-bottom:8px}
p{font-size:.88rem;color:#6b8c7c;line-height:1.6;margin-bottom:24px}
.btn{display:inline-block;background:#20c997;color:#fff;border-radius:10px;
     padding:11px 24px;font-size:.88rem;font-weight:700;text-decoration:none;
     transition:background .2s}
.btn:hover{background:#12a880}
</style>
</head>
<body>
<div class="card">
    <div class="icon-wrap"><i class="fas fa-exclamation-triangle"></i></div>
    <h2>No Staff Record Linked</h2>
    <p>
        Your account is not linked to an active staff record.<br>
        Please contact the school administration to set up your staff portal access.
    </p>
    <a href="<?= base_url('staff/logout') ?>" class="btn">Sign Out</a>
</div>
</body>
</html>