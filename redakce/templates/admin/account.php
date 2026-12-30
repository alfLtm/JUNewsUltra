<div class="page-head"><div><h1>Můj účet</h1><p><?= e($user['name']) ?> · <?= e($user['email']) ?></p></div></div>
<div class="cols" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr));max-width:860px">
    <form method="post" class="card"><div class="card-head"><h2><?= icon('lock') ?> Heslo</h2></div><div class="card-body stack"><?= $app->csrfField() ?><input type="hidden" name="action" value="password">
        <label class="field"><span>Současné heslo</span><input type="password" name="current" required autocomplete="current-password"></label>
        <label class="field"><span>Nové heslo</span><input type="password" name="password" required minlength="12" autocomplete="new-password"><small>Alespoň 12 znaků. Ostatní přihlášení se ukončí.</small></label>
        <div><button class="btn btn-primary">Změnit heslo</button></div>
    </div></form>
    <form method="post" class="card"><div class="card-head"><h2><?= icon('shield-check') ?> Dvoufázové ověření</h2><?= $user['totp_secret'] ? '<span class="badge ok">Zapnuté</span>' : '<span class="badge warn">Vypnuté</span>' ?></div><div class="card-body stack"><?= $app->csrfField() ?>
        <?php if ($user['totp_secret']) { ?>
            <p class="muted">Při přihlášení se ptáme na kód z ověřovací aplikace.</p><input type="hidden" name="action" value="totp_off">
        <?php } else { ?>
            <p class="muted">V ověřovací aplikaci přidejte účet s tímto klíčem a opište šestimístný kód.</p>
            <div><code class="secret"><?= e(trim(chunk_split($secret, 4, ' '))) ?></code><a href="otpauth://totp/Redakce:<?= rawurlencode($user['email']) ?>?secret=<?= e($secret) ?>&amp;issuer=Redakce">Otevřít v aplikaci</a></div>
            <input type="hidden" name="action" value="totp_on">
            <label class="field"><span>Kód z aplikace</span><input name="code" required inputmode="numeric" maxlength="6" autocomplete="one-time-code"></label>
        <?php } ?>
        <label class="field"><span>Současné heslo</span><input type="password" name="current" required autocomplete="current-password"></label>
        <div><button class="btn <?= $user['totp_secret'] ? 'btn-danger' : 'btn-primary' ?>"><?= $user['totp_secret'] ? 'Vypnout' : 'Zapnout' ?></button></div>
    </div></form>
</div>
