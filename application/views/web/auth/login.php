<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $this->load->view('template/header'); ?>
<body class="login-body">
    <main class="auth-wrap">
        <section class="auth-card" aria-labelledby="login-title">
            <a class="auth-brand" href="<?= html_escape(site_url()) ?>" aria-label="EMNIRA, kembali ke pilihan layanan">
                <img src="<?= html_escape(asset_url('assets/image/emniralogo.png')) ?>" class="auth-logo" width="44" height="44" alt="">
                <span>
                    <span class="auth-brand-name">EMNIRA</span>
                    <span class="auth-brand-sub">E-Referral Maternal Neonatal</span>
                </span>
            </a>

            <h1 class="auth-title" id="login-title">Masuk ke akun Anda</h1>
            <p class="auth-desc">Gunakan akun petugas yang diberikan administrator EMNIRA.</p>

            <?php if ($error): ?>
                <div class="login-alert" role="alert">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
                    <span><?= html_escape($error) ?></span>
                </div>
            <?php endif; ?>

            <?= form_open('web/login', ['id' => 'loginForm', 'novalidate' => 'novalidate']) ?>
                <div class="login-field">
                    <label for="username">Username</label>
                    <div class="login-input">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <input id="username" name="username" value="<?= html_escape($username) ?>" required maxlength="255" autocomplete="username" placeholder="Masukkan username" <?= $username === '' ? 'autofocus' : '' ?>>
                    </div>
                </div>

                <div class="login-field">
                    <label for="password">Password</label>
                    <div class="login-input">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Masukkan password" <?= $username !== '' ? 'autofocus' : '' ?>>
                        <button type="button" class="login-toggle" id="togglePassword" aria-label="Tampilkan password" aria-pressed="false">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <div class="login-hint" id="capsHint" hidden>Caps Lock sedang aktif.</div>
                </div>

                <button class="login-submit" type="submit" id="loginSubmit">
                    <span class="login-spinner" aria-hidden="true"></span>
                    <span class="login-submit-text">Masuk</span>
                </button>
            <?= form_close() ?>

            <p class="auth-help">Lupa password atau akun terkunci? Hubungi administrator EMNIRA di faskes Anda.</p>
        </section>

        <p class="auth-foot">
            <a href="<?= html_escape(site_url()) ?>">← Kembali ke pilihan layanan</a>
            <span aria-hidden="true">·</span>
            © <?= date('Y') ?> EMNIRA
        </p>
    </main>
    <script src="<?= html_escape(asset_url('assets/web/login.js')) ?>" defer></script>
</body>
</html>
