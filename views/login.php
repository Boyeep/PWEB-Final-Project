<div class="login-layout">
    <section class="login-photo" aria-label="<?= e(APP_NAME) ?>">
        <div class="brand login-brand">
            <span class="brand-icon"><?= icon('boxes') ?></span>
            <span><strong><?= e(APP_NAME) ?></strong><small>Manajemen inventaris</small></span>
        </div>
        <div class="login-photo-copy">
            <span class="section-kicker">Sistem inventaris</span>
            <p>Kelola barang.<br>Pantau stok.</p>
        </div>
    </section>
    <section class="login-panel" aria-labelledby="login-title">
        <div class="login-inner">
            <div class="mobile-brand brand"><span class="brand-icon"><?= icon('boxes') ?></span><strong><?= e(APP_NAME) ?></strong></div>
            <span class="login-lock"><?= icon('lock') ?></span>
            <h1 id="login-title">Masuk ke <?= e(APP_NAME) ?></h1>
            <p class="muted login-intro">Gunakan akun pengelola untuk membuka dasbor inventaris.</p>
            <?php if ($notice): ?><div class="alert notice" role="status"><?= icon('check-circle') ?> <?= e($notice) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
            <form data-validate method="post" action="<?= e(linkTo('login')) ?>">
                <?= csrfInput() ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" id="email" name="email" type="email" required maxlength="150"
                           autocomplete="username" placeholder="nama@contoh.test" value="<?= e($email) ?>">
                    <div class="invalid-feedback">Masukkan alamat email yang valid.</div>
                </div>
                <div class="password-field">
                    <label class="form-label" for="password">Kata sandi</label>
                    <div class="password-control">
                        <input class="form-control" id="password" name="password" type="password" maxlength="256" required
                               autocomplete="current-password" placeholder="Masukkan kata sandi">
                        <button class="icon-button password-toggle" type="button" data-password aria-label="Tampilkan kata sandi"
                                aria-controls="password" aria-pressed="false"><?= icon('eye') ?></button>
                        <div class="invalid-feedback">Masukkan kata sandi.</div>
                    </div>
                </div>
                <button class="btn btn-primary login-submit" type="submit">Masuk <?= icon('arrow-right') ?></button>
            </form>
        </div>
    </section>
</div>
