<div class="card">
    <div class="logo"><i><?= e(initials($app->siteName)) ?></i> <?= e($app->siteName) ?> · redakce</div>
    <h1>Přihlášení</h1>
    <p class="muted">Pokračujte svým pracovním účtem.</p>
    <?php if ($result === 'fail') { ?><div class="banner danger" role="alert"><?= icon('alert-circle') ?> Nesprávné přihlašovací údaje.</div><?php } ?>
    <?php if ($result === 'blocked') { ?><div class="banner danger" role="alert"><?= icon('lock') ?> Příliš mnoho pokusů. Zkuste to za 15 minut.</div><?php } ?>
    <?php if ($result === 'totp') { ?><div class="banner" role="status"><?= icon('shield-check') ?> Zadejte heslo znovu spolu s kódem z ověřovací aplikace.</div><?php } ?>
    <form method="post" class="stack" data-native>
        <?= $app->csrfField() ?>
        <label class="field"><span>E-mail</span><input type="email" name="email" value="<?= e($email) ?>" required <?= $email ? '' : 'autofocus' ?> autocomplete="username"></label>
        <label class="field"><span>Heslo</span><input type="password" name="password" required <?= $email ? 'autofocus' : '' ?> autocomplete="current-password"></label>
        <label class="field" <?= $result === 'totp' ? '' : 'hidden' ?> data-code><span>Ověřovací kód</span><input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6"></label>
        <?php if ($result !== 'totp') { ?><button type="button" class="btn btn-ghost btn-sm" data-show-code>Mám zapnuté dvoufázové ověření</button><?php } ?>
        <button class="btn btn-primary">Přihlásit se</button>
    </form>
</div>
