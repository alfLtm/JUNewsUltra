<form method="post" class="card"><div class="card-body"><?= $app->csrfField() ?><input type="hidden" name="action" value="password">
    <h2 class="card-title">Změna hesla</h2>
    <label class="form-label">Současné heslo <input class="form-control" type="password" name="current" required autocomplete="current-password"></label>
    <label class="form-label">Nové heslo <input class="form-control" type="password" name="password" required minlength="12" autocomplete="new-password"></label>
    <button class="btn btn-primary">Změnit heslo</button>
</div></form>
<form method="post" class="card"><div class="card-body"><?= $app->csrfField() ?>
    <h2 class="card-title">Dvoufázové ověření</h2>
    <?php if ($user['totp_secret']) { ?>
        <p>Je zapnuté.</p><input type="hidden" name="action" value="totp_off">
    <?php } else { ?>
        <p>Přidejte do ověřovací aplikace účet s tímto klíčem a potvrďte vygenerovaným kódem.</p>
        <p><code><?= e($secret) ?></code><br><a href="otpauth://totp/Redakce:<?= rawurlencode($user['email']) ?>?secret=<?= e($secret) ?>&amp;issuer=Redakce">Otevřít v aplikaci</a></p>
        <input type="hidden" name="action" value="totp_on">
        <label class="form-label">Kód <input class="form-control" name="code" required inputmode="numeric" autocomplete="one-time-code"></label>
    <?php } ?>
    <label class="form-label">Současné heslo <input class="form-control" type="password" name="current" required autocomplete="current-password"></label>
    <button class="btn"><?= $user['totp_secret'] ? 'Vypnout' : 'Zapnout' ?></button>
</div></form>
