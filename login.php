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
    <title>Login – Ensys Inventory</title>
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
            overflow: hidden;
            position: relative;
        }

        /* ── Grid background ── */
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

        /* ── Glowing orbs ── */
        .orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            opacity: .18;
            z-index: 0;
            animation: float 8s ease-in-out infinite;
        }
        .orb-1 { width: 500px; height: 500px; background: #2563eb; top: -150px; left: -100px; animation-delay: 0s; }
        .orb-2 { width: 400px; height: 400px; background: #00d4ff; bottom: -100px; right: -80px; animation-delay: -4s; }

        @keyframes float {
            0%, 100% { transform: translateY(0) scale(1); }
            50%       { transform: translateY(-30px) scale(1.05); }
        }

        /* ── Wrapper ── */
        .wrapper {
            position: relative;
            z-index: 10;
            display: grid;
            grid-template-columns: 1fr 1fr;
            width: min(900px, 95vw);
            min-height: 560px;
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid var(--border);
            box-shadow: 0 0 0 1px rgba(37,99,235,.1), 0 40px 80px rgba(0,0,0,.6);
            animation: slideUp .6s cubic-bezier(.4,0,.2,1) both;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── Left panel (branding) ── */
        .left-panel {
            background: linear-gradient(135deg, #0a1628 0%, #0d1e3d 50%, #091322 100%);
            padding: 56px 48px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .left-panel::before {
            content: '';
            position: absolute;
            width: 300px; height: 300px;
            background: radial-gradient(circle, rgba(37,99,235,.3) 0%, transparent 70%);
            top: -80px; right: -80px;
            border-radius: 50%;
        }

        .brand-logo {
            font-family: 'Space Mono', monospace;
            font-size: 2.4rem;
            font-weight: 700;
            letter-spacing: .12em;
            color: #fff;
            line-height: 1;
        }

        .brand-logo span {
            color: var(--accent);
        }

        .brand-tagline {
            font-size: .72rem;
            letter-spacing: .25em;
            text-transform: uppercase;
            color: var(--muted);
            margin-top: 6px;
        }

        .feature-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .feature-list li {
            display: flex;
            align-items: flex-start;
            gap: 14px;
        }

        .feat-icon {
            width: 36px; height: 36px;
            border-radius: 10px;
            background: rgba(37,99,235,.2);
            border: 1px solid rgba(37,99,235,.3);
            display: flex; align-items: center; justify-content: center;
            font-size: .9rem;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .feat-text strong {
            display: block;
            font-size: .88rem;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 2px;
        }

        .feat-text span {
            font-size: .76rem;
            color: var(--muted);
            line-height: 1.4;
        }

        .left-footer {
            font-size: .7rem;
            color: var(--muted);
            letter-spacing: .05em;
        }

        /* ── Right panel (form) ── */
        .right-panel {
            background: var(--panel);
            padding: 56px 48px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-title {
            font-size: 1.6rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 6px;
        }

        .form-subtitle {
            font-size: .85rem;
            color: var(--muted);
            margin-bottom: 36px;
        }

        /* Error alert */
        .alert-error {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(239,68,68,.1);
            border: 1px solid rgba(239,68,68,.3);
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 24px;
            font-size: .83rem;
            color: #fca5a5;
            animation: shake .4s cubic-bezier(.4,0,.2,1);
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25%       { transform: translateX(-6px); }
            75%       { transform: translateX(6px); }
        }

        /* Form fields */
        .field {
            margin-bottom: 20px;
        }

        .field label {
            display: block;
            font-size: .78rem;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 8px;
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap svg {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px; height: 16px;
            color: var(--muted);
            transition: color .2s;
            pointer-events: none;
        }

        .input-wrap input {
            width: 100%;
            background: rgba(255,255,255,.04);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 13px 14px 13px 42px;
            font-family: 'Barlow', sans-serif;
            font-size: .92rem;
            color: var(--text);
            outline: none;
            transition: border-color .2s, box-shadow .2s, background .2s;
        }

        .input-wrap input::placeholder { color: #334155; }

        .input-wrap input:focus {
            border-color: var(--blue);
            background: rgba(37,99,235,.06);
            box-shadow: 0 0 0 3px rgba(37,99,235,.15);
        }

        .input-wrap input:focus + svg,
        .input-wrap:focus-within svg { color: var(--blue-glow); }

        /* Toggle password */
        .toggle-pw {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--muted);
            padding: 2px;
            transition: color .2s;
        }
        .toggle-pw:hover { color: var(--text); }

        /* Submit button */
        .btn-login {
            width: 100%;
            padding: 14px;
            background: var(--blue);
            color: #fff;
            font-family: 'Barlow', sans-serif;
            font-size: .95rem;
            font-weight: 700;
            letter-spacing: .04em;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            margin-top: 8px;
            position: relative;
            overflow: hidden;
            transition: background .2s, transform .15s, box-shadow .2s;
        }

        .btn-login::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,.15) 0%, transparent 60%);
        }

        .btn-login:hover {
            background: #1d4ed8;
            box-shadow: 0 8px 24px rgba(37,99,235,.4);
            transform: translateY(-1px);
        }

        .btn-login:active { transform: translateY(0); }

        .divider {
            height: 1px;
            background: var(--border);
            margin: 28px 0;
        }

        .role-hint {
            font-size: .76rem;
            color: var(--muted);
            text-align: center;
            line-height: 1.6;
        }

        .role-hint strong { color: #94a3b8; }

        /* Responsive */
        @media (max-width: 640px) {
            .wrapper { grid-template-columns: 1fr; min-height: auto; }
            .left-panel { display: none; }
            .right-panel { padding: 40px 28px; }
        }
    </style>
</head>
<body>

<div class="orb orb-1"></div>
<div class="orb orb-2"></div>

<div class="wrapper">

    <!-- LEFT: Branding -->
    <div class="left-panel">
        <div>
            <div class="brand-logo">EN<span>SYS</span></div>
            <div class="brand-tagline">Enterprise Inventory System</div>
        </div>

        <ul class="feature-list">
            <li>
                <div class="feat-icon">📊</div>
                <div class="feat-text">
                    <strong>Monitoring Real-time</strong>
                    <span>Pantau stok gudang & produksi secara langsung</span>
                </div>
            </li>
            <li>
                <div class="feat-icon">🔐</div>
                <div class="feat-text">
                    <strong>Akses Berbasis Role</strong>
                    <span>5 level hak akses sesuai jabatan di lini produksi</span>
                </div>
            </li>
            <li>
                <div class="feat-icon">📈</div>
                <div class="feat-text">
                    <strong>Laporan & Analisis</strong>
                    <span>Grafik performa dan laporan bulanan otomatis</span>
                </div>
            </li>
        </ul>

        <div class="left-footer">© 2026 Ensys · db_monitoring_produksi</div>
    </div>

    <!-- RIGHT: Form -->
    <div class="right-panel">
        <div class="form-title">Selamat Datang</div>
        <div class="form-subtitle">Masuk ke sistem inventori produksi Anda</div>

        <?php if ($pesan === 'gagal'): ?>
        <div class="alert-error">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:18px;height:18px;flex-shrink:0">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126z" />
            </svg>
            Username atau password salah. Silakan coba lagi.
        </div>
        <?php endif; ?>

        <form action="proses_login.php" method="POST">
            <div class="field">
                <label>Username</label>
                <div class="input-wrap">
                    <input type="text" name="username" placeholder="Masukkan username" required autocomplete="username">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                </div>
            </div>

            <div class="field">
                <label>Password</label>
                <div class="input-wrap">
                    <input type="password" name="password" id="pw-field" placeholder="Masukkan password" required autocomplete="current-password">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                    <button type="button" class="toggle-pw" onclick="togglePw()" title="Tampilkan/sembunyikan">
                        <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:16px;height:16px">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-login">Masuk ke Sistem</button>
        </form>

        <div class="divider"></div>

        <div style="text-align:center">
            <p style="font-size:.8rem;color:var(--muted);margin-bottom:12px">Belum punya akun?</p>
            <a href="daftar.php" style="display:block;width:100%;padding:13px;background:transparent;border:1px solid var(--border);border-radius:10px;color:#94a3b8;font-family:'Barlow',sans-serif;font-size:.92rem;font-weight:600;text-decoration:none;text-align:center;transition:border-color .2s,color .2s,background .2s"
               onmouseover="this.style.borderColor='#2563eb';this.style.color='#fff';this.style.background='rgba(37,99,235,.1)'"
               onmouseout="this.style.borderColor='var(--border)';this.style.color='#94a3b8';this.style.background='transparent'">
                Daftar Akun Baru
            </a>
        </div>
    </div>

</div>

<script>
    function togglePw() {
        const input = document.getElementById('pw-field');
        const icon  = document.getElementById('eye-icon');
        if (input.type === 'password') {
            input.type = 'text';
            icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />`;
        } else {
            input.type = 'password';
            icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />`;
        }
    }
</script>

</body>
</html>
