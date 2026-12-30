<?php use Redakce\Auth; ?>
<?php foreach ($items as $u) { ?>
    <form method="post" class="card"><div class="card-body row g-2 align-items-center"><?= $app->csrfField() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
        <div class="col-md-3"><strong><?= e($u['name']) ?></strong><br><?= e($u['email']) ?></div>
        <div class="col-md-2"><select class="form-select" name="role" aria-label="Role"><?php foreach (Auth::ROLES as $k => $v) { ?><option value="<?= $k ?>" <?= $u['role'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php } ?></select></div>
        <div class="col-md-3"><input class="form-control" type="password" name="password" minlength="12" placeholder="Nové heslo (nepovinné)" aria-label="Nové heslo" autocomplete="new-password"></div>
        <div class="col-md-2"><label class="form-check"><input class="form-check-input" type="checkbox" name="active" value="1" <?= $u['active'] ? 'checked' : '' ?>> <span>Aktivní</span></label>
            <?php if ($u['totp_secret']) { ?><label class="form-check"><input class="form-check-input" type="checkbox" name="reset_totp" value="1"> <span>Zrušit 2FA</span></label><?php } ?></div>
        <div class="col-md-2"><button class="btn w-100">Uložit</button></div>
    </div></form>
<?php } ?>
<h2>Nový účet</h2>
<form method="post" class="card"><div class="card-body row g-2"><?= $app->csrfField() ?>
    <div class="col-md-3"><input class="form-control" name="name" required placeholder="Jméno" aria-label="Jméno"></div>
    <div class="col-md-3"><input class="form-control" type="email" name="email" required placeholder="E-mail" aria-label="E-mail"></div>
    <div class="col-md-3"><input class="form-control" type="password" name="password" required minlength="12" placeholder="Heslo (min. 12 znaků)" aria-label="Heslo" autocomplete="new-password"></div>
    <div class="col-md-2"><select class="form-select" name="role" aria-label="Role"><?php foreach (Auth::ROLES as $k => $v) { ?><option value="<?= $k ?>" <?= $k === 'editor' ? 'selected' : '' ?>><?= $v ?></option><?php } ?></select></div>
    <div class="col-md-1"><button class="btn btn-primary w-100">Přidat</button></div>
</div></form>
