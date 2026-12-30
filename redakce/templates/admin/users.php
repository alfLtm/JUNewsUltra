<?php
use Redakce\Auth;
$roleHelp = ['admin' => 'vše včetně účtů', 'chief' => 'schvaluje a publikuje', 'editor' => 'píše aktuality a akce', 'clerk' => 'vyvěšuje na desku', 'resolver' => 'vyřizuje hlášení'];
?>
<div class="page-head"><div><h1>Uživatelé</h1><p><?= plural(count($items), 'účet', 'účty', 'účtů') ?></p></div><button class="btn btn-primary" data-open="user-new"><?= icon('user-plus') ?> Nový uživatel</button></div>
<div class="card"><div class="table-wrap"><table>
    <thead><tr><th>Jméno</th><th>Role</th><th>Zabezpečení</th><th>Stav</th><th><span class="sr-only">Akce</span></th></tr></thead>
    <tbody>
    <?php foreach ($items as $u) { ?>
        <tr>
            <td><div class="title-cell"><span class="avatar"><?= e(initials($u['name'])) ?></span><div><strong><?= e($u['name']) ?></strong><div class="muted small"><?= e($u['email']) ?></div></div></div></td>
            <td><?= e(Auth::ROLES[$u['role']]) ?><div class="muted small"><?= $roleHelp[$u['role']] ?></div></td>
            <td><?= $u['totp_secret'] ? '<span class="badge ok">2FA zapnuté</span>' : '<span class="badge">Jen heslo</span>' ?></td>
            <td><?= $u['active'] ? '<span class="badge ok">Aktivní</span>' : '<span class="badge danger">Zablokovaný</span>' ?></td>
            <td class="right"><button class="btn btn-sm" data-open="user-<?= (int) $u['id'] ?>"><?= icon('pencil') ?> Upravit</button></td>
        </tr>
    <?php } ?>
    </tbody>
</table></div></div>
<?php foreach ([...$items, null] as $u) { ?>
    <dialog id="user-<?= $u ? (int) $u['id'] : 'new' ?>">
        <form method="post"><?= $app->csrfField() ?><?php if ($u) { ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><?php } ?>
            <div class="card-head"><h2><?= $u ? e($u['name']) : 'Nový uživatel' ?></h2><button type="button" class="btn btn-ghost btn-icon btn-sm" data-close aria-label="Zavřít"><?= icon('x') ?></button></div>
            <div class="card-body stack">
                <?php if (!$u) { ?>
                    <label class="field"><span>Jméno a příjmení</span><input name="name" required></label>
                    <label class="field"><span>E-mail</span><input type="email" name="email" required autocomplete="off"></label>
                <?php } ?>
                <label class="field"><span>Role</span><select name="role"><?php foreach (Auth::ROLES as $k => $v) { ?><option value="<?= $k ?>" <?= ($u['role'] ?? 'editor') === $k ? 'selected' : '' ?>><?= $v ?> – <?= $roleHelp[$k] ?></option><?php } ?></select></label>
                <label class="field"><span><?= $u ? 'Nové heslo' : 'Heslo' ?></span><input type="password" name="password" minlength="12" <?= $u ? '' : 'required' ?> autocomplete="new-password"><small>Alespoň 12 znaků<?= $u ? '; prázdné = beze změny' : '' ?>.</small></label>
                <?php if ($u) { ?>
                    <label class="switch"><input type="checkbox" name="active" value="1" <?= $u['active'] ? 'checked' : '' ?>> Účet je aktivní</label>
                    <?php if ($u['totp_secret']) { ?><label class="switch"><input type="checkbox" name="reset_totp" value="1"> Zrušit dvoufázové ověření (ztracený telefon)</label><?php } ?>
                <?php } ?>
            </div>
            <div class="dialog-foot"><button type="button" class="btn" data-close>Zrušit</button><button class="btn btn-primary"><?= $u ? 'Uložit' : 'Vytvořit účet' ?></button></div>
        </form>
    </dialog>
<?php } ?>
