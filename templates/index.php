<?php

declare(strict_types=1);

use OCA\Flzibf\AppInfo\Application;

script(Application::APP_ID, 'shared/app-shell');
script(Application::APP_ID, 'shared/components');
script(Application::APP_ID, 'shared/overlay');
script(Application::APP_ID, 'admin-access');
// main.js/style.css mit Cache-Buster (?v=filemtime) laden, damit kein gecachtes
// altes main.js gegen das neue Template laeuft.
$flzAppPath = \OCP\Server::get(\OCP\App\IAppManager::class)->getAppPath(Application::APP_ID);
$flzMainJsV = @filemtime($flzAppPath . '/js/main.js') ?: '1';
$flzStyleV = @filemtime($flzAppPath . '/css/style.css') ?: '1';
$flzCspNonce = \OCP\Server::get(\OC\Security\CSP\ContentSecurityPolicyNonceManager::class)->getNonce();
if ($_['hasIbfAccess'] ?? false) {
    script(Application::APP_ID, 'shared/ui');
    script(Application::APP_ID, 'color-swatches');
    ?><script nonce="<?php p($flzCspNonce); ?>" defer src="<?php p(link_to(Application::APP_ID, 'js/main.js') . '?v=' . $flzMainJsV); ?>"></script><?php
    script(Application::APP_ID, 'ibf');
}
?><link rel="stylesheet" href="<?php p(link_to(Application::APP_ID, 'css/style.css') . '?v=' . $flzStyleV); ?>"><?php

$capabilities = is_array($_['capabilities'] ?? null) ? $_['capabilities'] : ['admin' => false, 'ibfPlanning' => false];
$hasIbfAccess = (bool)($_['hasIbfAccess'] ?? false);
$ibfFortbildungen = is_array($_['ibfFortbildungen'] ?? null) ? $_['ibfFortbildungen'] : [];
$ibfAnmeldungen = is_array($_['ibfAnmeldungen'] ?? null) ? $_['ibfAnmeldungen'] : [];
// Deutsches Anzeigeformat tt.mm.jjjj (z. B. 17.12.2026) fuer alle sichtbaren
// Datums-Ausgaben. ISO (JJJJ-MM-TT) bleibt intern/technisch und in data-Attributen.
$flzDatumDe = static function (string $iso): string {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/', trim($iso), $m)) {
        return $iso;
    }
    $out = $m[3] . '.' . $m[2] . '.' . $m[1];
    if (!empty($m[4])) {
        $out .= ' ' . $m[4] . ':' . $m[5];
    }
    return $out;
};
$ibfStatusLabels = [
    'angemeldet' => $l->t('angemeldet'),
    'bestaetigt' => $l->t('bestätigt'),
    'warteliste' => $l->t('Warteliste'),
    'abgemeldet' => $l->t('abgemeldet'),
    'krank' => $l->t('krank'),
];
?>
<main id="flzibf-app" class="bq-app flz-app-shell" aria-labelledby="bq-page-title">
<?php require __DIR__ . '/partials/frontend/hero.php'; ?>
    <?php if ($hasIbfAccess): ?>
<?php require __DIR__ . '/partials/frontend/panel-ibf.php'; ?>
    <?php endif; ?>

<?php require __DIR__ . '/partials/frontend/admin-access-overlay.php'; ?>
</main>
