<div class="card"><div class="card-body">
    <h1>Přihlášení do redakce</h1>
    <?php if ($result === 'fail') { ?><div class="alert alert-danger" role="alert">Nesprávné přihlašovací údaje.</div><?php } ?>
    <?php if ($result === 'blocked') { ?><div class="alert alert-danger" role="alert">Příliš mnoho pokusů. Zkuste to za 15 minut.</div><?php } ?>
    <?php if ($result === 'totp') { ?><div class="alert alert-info">Zadejte heslo znovu spolu s kódem z ověřovací aplikace.</div><?php } ?>
    <form method="post">
        <?= $app->csrfField() ?>
        <label class="form-label">E-mail <input class="form-control" type="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="username"></label>
        <label class="form-label">Heslo <input class="form-control" type="password" name="password" required autocomplete="current-password"></label>
        <label class="form-label">Ověřovací kód (pokud ho máte zapnutý) <input class="form-control" name="code" inputmode="numeric" autocomplete="one-time-code"></label>
        <button class="btn btn-primary w-100">Přihlásit</button>
    </form>
</div></div>
