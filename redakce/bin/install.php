<?php
/**
 * Vytvoří tabulky a prvního správce.
 *   REDAKCE_ADMIN_PASSWORD=... php bin/install.php spravce@mesto.cz "Jméno Správce" [--demo]
 */
declare(strict_types=1);

use Redakce\App;
use Redakce\Content;

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/vendor/autoload.php';

[$email, $name] = [$argv[1] ?? '', $argv[2] ?? 'Správce'];
$password = (string) getenv('REDAKCE_ADMIN_PASSWORD');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 12) {
    fwrite(STDERR, "Použití: REDAKCE_ADMIN_PASSWORD=<min. 12 znaků> php bin/install.php <e-mail> [jméno] [--demo]\n");
    exit(1);
}

$app = new App(App::config());
$app->db->migrate();
if ($app->db->value('SELECT COUNT(*) FROM users')) {
    fwrite(STDERR, "Instalace už proběhla, nic se nezměnilo.\n");
    exit(1);
}
$admin = $app->db->insert('users', ['email' => $email, 'name' => $name, 'role' => 'admin', 'password' => password_hash($password, PASSWORD_DEFAULT), 'created_at' => now()]);

foreach ([['Aktuality', '/aktuality'], ['Úřední deska', '/uredni-deska'], ['Kalendář akcí', '/akce'], ['Hlášení závad', '/hlaseni'], ['Kontakty', '/stranka/kontakty']] as $i => [$label, $url]) {
    $app->db->insert('menu', ['label' => $label, 'url' => $url, 'position' => $i]);
}
foreach (['Z radnice', 'Doprava', 'Kultura', 'Sport'] as $category) {
    $app->db->insert('categories', ['name' => $category, 'slug' => slugify($category)]);
}

$publish = static function (string $type, string $title, string $perex, string $body, array $meta = [], ?string $until = null) use ($app, $admin): void {
    $id = $app->content->save(null, $type, [
        'title' => $title, 'perex' => $perex, 'body' => $body, 'category_id' => null, 'image_id' => null, 'pinned' => 0,
        'publish_at' => null, 'unpublish_at' => $until, 'meta' => $meta, 'version' => 1,
    ], $admin);
    $posted = $type === 'notice' ? ['posted_at' => now()] : [];
    $app->db->update('content', $id, ['status' => 'published', 'publish_at' => now()] + $posted);
};

$publish('page', 'Kontakty', 'Kde nás najdete.', '<p>Doplňte adresu úřadu, úřední hodiny, datovou schránku a telefony.</p>');
$publish('page', 'Prohlášení o přístupnosti', 'Podle zákona č. 99/2019 Sb.', '<p><strong>Vzor – před spuštěním doplňte.</strong> Uveďte stav souladu, nepřístupný obsah, datum vypracování, kontakt pro podněty a orgán pro stížnosti (Digitální a informační agentura).</p>');

if (in_array('--demo', $argv, true)) {
    $publish('news', 'Ukázka: Oprava mostu začne v dubnu', 'Vymyšlená zpráva pro vyzkoušení webu.', '<p>Objízdná trasa povede přes Nádražní ulici.</p>');
    $publish('news', 'Ukázka: Nové kontejnery na bioodpad', 'Vymyšlená zpráva pro vyzkoušení webu.', '<p>Kontejnery najdete na sídlišti.</p>');
    $publish('event', 'Ukázka: Farmářské trhy', 'Vymyšlená akce.', '<p>Každou sobotu.</p>', ['start' => date('Y-m-d 08:00:00', time() + 5 * 86400), 'end' => '', 'place' => 'Náměstí']);
    $publish('notice', 'Ukázka: Záměr pronájmu pozemku', 'Vymyšlený dokument.', '<p>Text záměru.</p>', ['reference' => 'UKAZKA/1', 'origin' => 'Městský úřad'], date('Y-m-d H:i:s', time() + 16 * 86400));
}

echo "Hotovo. Přihlaste se na /admin jako $email.\n";
