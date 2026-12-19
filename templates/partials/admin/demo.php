<?php
/** Demo-Content (DC-01): Admin-Sektion mit Statusanzeige und Install-/Cleanup-Aktionen. */
$demoActive = (bool)($_['demoActive'] ?? false);
$demoInstallUrl = (string)($_['demo_install_url'] ?? '');
$demoCleanupUrl = (string)($_['demo_cleanup_url'] ?? '');
script('flzibf', 'admin-demo');
?>
<section class="section" id="flzibf-admin-demo" aria-labelledby="flzibf-demo-title"
         data-install-url="<?php p($demoInstallUrl); ?>" data-cleanup-url="<?php p($demoCleanupUrl); ?>">
    <h2 id="flzibf-demo-title"><?php p($l->t('Demo-Inhalt')); ?></h2>
    <p><?php p($l->t('Das Demo-Pack legt zwei synthetische Demo-Fortbildungen mit Terminblöcken und Anmeldungen sowie das Demokonto flz-demo-ibf-anmeldung in der Demo-Gruppe flz-demo-ibf an. Es wird ausschließlich nach ausdrücklicher Bestätigung installiert und kann vollständig wieder aufgeräumt werden. Fremddaten werden dabei nicht verändert.')); ?></p>
    <p><?php p($l->t('Fremde Konten und schreibgeschützte Gruppen werden vor der ersten Änderung abgewiesen.')); ?></p>
    <p id="flzibf-demo-status" role="status" aria-live="polite"><?php p($demoActive ? $l->t('Demo-Pack ist aktiv.') : $l->t('Demo-Pack ist nicht aktiv.')); ?></p>
    <p id="flzibf-demo-notice" role="status" aria-live="polite" hidden></p>
    <p>
        <label for="flzibf-demo-confirm"><input id="flzibf-demo-confirm" type="checkbox"> <?php p($l->t('Ich bestätige die Installation synthetischer Demodaten.')); ?></label>
        <button id="flzibf-demo-install" type="button" class="primary" disabled><?php p($l->t('Demo-Pack installieren')); ?></button>
    </p>
    <p>
        <label for="flzibf-demo-cleanup-confirm"><input id="flzibf-demo-cleanup-confirm" type="checkbox"> <?php p($l->t('Ich bestätige die Entfernung der synthetischen Demodaten.')); ?></label>
        <button id="flzibf-demo-cleanup" type="button" disabled><?php p($l->t('Demo-Pack entfernen')); ?></button>
    </p>
</section>
