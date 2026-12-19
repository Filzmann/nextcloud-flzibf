    <?php if (($_['showMissingAdminGrant'] ?? false) || ($_['canManageAdminAccess'] ?? false)): ?>
<?php
// Admin-Access-Overlay als shared UI-Element (flz_shared php-runtime 0.9.1, ADR 0004).
// Texte, IDs und Klassen bleiben app-spezifisch und werden hier als Config uebergeben.
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
echo \OCA\Flzibf\Vendor\Filzmann\Shared\Ui\AdminAccessOverlay::render([
    'id_prefix' => 'flz-ibf',
    'title' => $l->t('Zeitlich begrenzter Admin-Vollzugriff'),
    'close_label' => $l->t('Schließen'),
    'warning_html' => '<p><strong>' . $e($l->t('Kein fachlicher Admin-Vollzugriff.')) . '</strong></p>'
        . '<p>' . $e($l->t('Native Nextcloud-Administration erteilt keinen fachlichen Vollzugriff. Es fehlt eine aktive app-lokale Freigabe.')) . '</p>'
        . '<p>' . $e($l->t('Freigaben können ausschließlich Mitglieder von Datenschutzbeauftragte erteilen oder widerrufen, höchstens für 24 Stunden.')) . '</p>',
    'section_class' => 'bq-card bq-access-card flz-box',
    'section_content_wrap_class' => 'bq-access-card__content',
    'form_class' => 'bq-form',
    'manage_heading' => 'Freigabesteuerung',
    'manage_text' => $l->t('Ausschließlich Mitglieder der Gruppe Datenschutzbeauftragte dürfen aktuellen Nextcloud-Administrationskonten fachlichen Vollzugriff erteilen. Maximal 24 Stunden sind zulässig.'),
    'field_uid_label' => $l->t('Admin-Benutzerkennung'),
    'field_duration_label' => 'Dauer ',
    'duration_options' => ['60' => '1 Stunde', '240' => '4 Stunden', '480' => '8 Stunden', '1440' => '24 Stunden'],
    'field_enabled_label' => $l->t('Vollzugriff für diesen Zeitraum aktivieren'),
    'submit_label' => $l->t('Freigabe aktivieren'),
    'button_class' => 'primary',
    'table_wrap_class' => 'bq-table-wrap flz-table-wrap',
    'table_wrap_extra_attrs' => ' tabindex="0" role="region" aria-label="' . $e($l->t('Protokollierte Admin-Vollzugriffszeiträume')) . '"',
    'table_class' => 'flz-table',
    'table_caption' => $l->t('Protokollierte Admin-Vollzugriffszeiträume'),
    'table_headers' => [$l->t('Ziel-Admin'), $l->t('Freigegeben von'), 'Von', 'Geplant bis', $l->t('Tatsächlich bis / Status'), 'Aktion'],
    'table_loading' => $l->t('Freigaben werden geladen.'),
], (bool)($_['showMissingAdminGrant'] ?? false), (bool)($_['canManageAdminAccess'] ?? false));
?>
    <?php endif; ?>
