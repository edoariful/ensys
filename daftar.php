<?php
session_start();
if (isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}
$pesan = $_GET['pesan'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun – Ensys</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Barlow:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg:       #080c12;
            --panel:    #0d1420;
            --border:   #1a2540;
            --blue:     #2563eb;
            --blue-glow:#3b82f6;
            --accent:   #00d4ff;
            --text:     #e2e8f0;
            --muted:    #64748b;
            --danger:   #ef4444;
            --success:  #10b981;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Barlow', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-y: auto;
            padding: 40px 16px;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(37,99,235,.07) 1px, transparent 1px),
                linear-gradient(90deg, rgba(37,99,235,.07) 1px, transparent 1px);
            background-size: 48px 48px;
            z-index: 0;
        }

        .orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            opacity: .18;
            z-index: 0;
            animation: float 8s ease-in-out infinite;
        }
        .orb-1 { width: 500px; height: 500px; background: #2563eb; top: -150px; left: -100px; }
        .orb-2 { width: 400px; height: 400px; background: #00d4ff; bottom: -100px; right: -80px; animation-delay: -4s; }

        @keyframes float {
            0%, 100% { transform: translateY(0) scale(1); }
            50%       { transform: translateY(-30px) scale(1.05); }
        }

        .wrapper {
            position: relative;
            z-index: 10;
            width: min(480px, 95vw);
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 48px 44px;
            box-shadow: 0 40px 80px rgba(0,0,0,.6);
            animation: slideUp .6s cubic-bezier(.4,0,.2,1) both;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .brand {
            text-align: center;
            margin-bottom: 32px;
        }

        .brand-logo {
            font-family: 'Space Mono', monospace;
            font-size: 1.8rem;
            font-weight: 700;
            color: #fff;
        }

        .brand-logo span { color: var(--accent); }

        .brand-tagline {
            font-size: .7rem;
            letter-spacing: .2em;
            text-transform: uppercase;
            color: var(--muted);
            margin-top: 4px;
        }

        .form-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 4px;
        }

        .form-subtitle {
            font-size: .84rem;
            color: var(--muted);
            margin-bottom: 28px;
        }

        .alert {
            display: flex;
            align-items: center;
            gap: 10px;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: .83rem;
        }

        .alert-error { background: rgba(239,68,68,.1); border: 1px solid rgba(239,68,68,.3); color: #fca5a5; }
        .alert-success { background: rgba(16,185,129,.1); border: 1px solid rgba(16,185,129,.3); color: #6ee7b7; }

        .field { margin-bottom: 18px; }

        .field label {
            display: block;
            font-size: .76rem;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 7px;
        }

        .field input, .field select {
            width: 100%;
            background: rgba(255,255,255,.04);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 12px 14px;
            font-family: 'Barlow', sans-serif;
            font-size: .92rem;
            color: var(--text);
            outline: none;
            transition: border-color .2s, box-shadow .2s, background .2s;
            appearance: none;
        }

        .field input::placeholder { color: #334155; }

        .field input:focus, .field select:focus {
            border-color: var(--blue);
            background: rgba(37,99,235,.06);
            box-shadow: 0 0 0 3px rgba(37,99,235,.15);
        }

        .field select option { background: #0d1420; }

        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }

        .btn-daftar {
            width: 100%;
            padding: 14px;
            background: var(--blue);
            color: #fff;
            font-family: 'Barlow', sans-serif;
            font-size: .95rem;
            font-weight: 700;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            margin-top: 8px;
            transition: background .2s, transform .15s, box-shadow .2s;
        }

        .btn-daftar:hover {
            background: #1d4ed8;
            box-shadow: 0 8px 24px rgba(37,99,235,.4);
            transform: translateY(-1px);
        }

        .divider { height: 1px; background: var(--border); margin: 24px 0; }

        .back-link {
            display: block;
            text-align: center;
            font-size: .85rem;
            color: var(--muted);
            text-decoration: none;
            transition: color .2s;
        }

        .back-link:hover { color: var(--text); }
        .back-link span { color: var(--blue-glow); }
    </style>
</head>
<body>

<div class="orb orb-1"></div>
<div class="orb orb-2"></div>

<div class="wrapper">

    <div class="brand">
        <div class="brand-logo">EN<span>SYS</span></div>
        <div class="brand-tagline">Daftar Akun Baru</div>
    </div>

    <div class="form-title">Buat Akun</div>
    <div class="form-subtitle">Isi data diri kamu untuk mendaftar ke sistem Ensys</div>

    <?php if ($pesan === 'gagal'): ?>
    <div class="alert alert-error">⚠ Username sudah digunakan, coba yang lain.</div>
    <?php elseif ($pesan === 'error'): ?>
    <div class="alert alert-error">⚠ Terjadi kesalahan, coba lagi.</div>
    <?php elseif ($pesan === 'password'): ?>
    <div class="alert alert-error">⚠ Password dan konfirmasi tidak cocok.</div>
    <?php endif; ?>

    <form action="proses_daftar.php" method="POST">

        <div class="grid-2">
            <div class="field">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" placeholder="Nama lengkap" required>
            </div>
            <div class="field">
                <label>Username</label>
                <input type="text" name="username" placeholder="Username unik" required>
            </div>
        </div>

        <div class="field">
            <label>Email</label>
            <input type="email" name="email" placeholder="email@contoh.com" required>
        </div>

        <div class="field">
            <label>No. HP</label>
            <input type="text" name="no_hp" placeholder="08xxxxxxxxxx" required>
        </div>

        <div class="field">
            <label>Role / Jabatan</label>
            <select name="role" required>
                <option value="" disabled selected>-- Pilih Role --</option>
                <option value="Operator_produksi">Operator Produksi</option>
                <option value="Operator_QC">Operator QC</option>
                <option value="Warehouse">Warehouse</option>
                <option value="Manager_produksi">Manager Produksi</option>
            </select>
        </div>

        <div class="grid-2">
            <div class="field">
                <label>Password</label>
                <input type="password" name="password" placeholder="Min. 6 karakter" required minlength="6">
            </div>
            <div class="field">
                <label>Konfirmasi Password</label>
                <input type="password" name="konfirmasi" placeholder="Ulangi password" required>
            </div>
        </div>

        <button type="submit" class="btn-daftar">Daftar Sekarang</button>
    </form>

    <div class="divider"></div>

    <a href="login.php" class="back-link">Sudah punya akun? <span>Masuk di sini</span></a>

</div>

</body>
</html>
