    <?php if ($capabilities['ibfPlanning'] ?? false): ?>
        <section class="bq-card flz-box" aria-label="<?php p($l->t('IBF-Fortbildungen aus WordPress')); ?>">
            <h2><?php p($l->t('IBF-Fortbildungen')); ?></h2>
            <p><?php p($l->t('Synchronisierte Fortbildungen aus dem WordPress-Plugin flz_ibf_anmeldung inklusive Anmeldungen. Statusänderungen werden signiert an WordPress zurückgemeldet.')); ?></p>
            <p class="bq-ibf-topnav flz-buttonset" role="group" aria-label="<?php p($l->t('IBF-Ansichten')); ?>">
                <button type="button" data-ibf-view="overview" aria-pressed="true"><?php p($l->t('Übersicht')); ?></button>
                <button type="button" data-ibf-view="anmeldungen" aria-pressed="false"><?php p($l->t('Alle Anmeldungen')); ?></button>
                <button type="button" data-ibf-view="form" data-ibf-new><?php p($l->t('Neue Fortbildung')); ?></button>
                <button type="button" id="bq-ibf-pull" data-ibf-pull data-endpoint="/api/ibf/sync/pull"><?php p($l->t('Vollabgleich von WordPress abrufen')); ?></button>
                <span id="bq-ibf-pull-status" role="status" aria-live="polite"></span>
            </p>

            <?php /* Ansicht 1: Übersicht aller Fortbildungen (Default) */ ?>
            <section id="bq-ibf-view-overview" data-ibf-view-panel="overview" aria-label="<?php p($l->t('Übersicht aller Fortbildungen')); ?>">
                <p id="bq-ibf-overview-count" role="status"><?php p($l->t('%s Fortbildungen', [count($ibfFortbildungen)])); ?></p>
                <?php if ($ibfFortbildungen === []): ?>
                <p id="bq-ibf-overview-empty"><?php p($l->t('Noch keine Fortbildungen synchronisiert.')); ?></p>
                <?php else: ?>
                <p id="bq-ibf-overview-empty" hidden><?php p($l->t('Noch keine Fortbildungen synchronisiert.')); ?></p>
                <?php endif; ?>
                <div class="bq-table-wrap flz-table-wrap" tabindex="0" role="region" aria-label="<?php p($l->t('Übersicht aller Fortbildungen')); ?>">
                <table class="flz-table">
                    <thead><tr><th scope="col"><?php p($l->t('Titel')); ?></th><th scope="col"><?php p($l->t('Kategorie')); ?></th><th scope="col"><?php p($l->t('Termine')); ?></th><th scope="col"><?php p($l->t('Ort')); ?></th><th scope="col"><?php p($l->t('Kapazität')); ?></th><th scope="col"><?php p($l->t('Anmeldeschluss')); ?></th><th scope="col"><?php p($l->t('Anzahl Anmeldungen')); ?></th><th scope="col"><?php p($l->t('Sichtbar')); ?></th><th scope="col"><?php p($l->t('Aktionen')); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($ibfFortbildungen as $ibfFb): ?>
                    <?php $ibfKat = (string)($ibfFb['kategorie'] ?? ''); $ibfFarbe = (string)($ibfFb['farbe'] ?? ''); ?>
                    <tr data-ibf-fortbildung data-wp-post-id="<?php p((string)($ibfFb['wpPostId'] ?? 0)); ?>" data-title="<?php p((string)($ibfFb['title'] ?? '')); ?>" data-kurzbeschreibung="<?php p((string)($ibfFb['kurzbeschreibung'] ?? '')); ?>" data-ort="<?php p((string)($ibfFb['ort'] ?? '')); ?>" data-zielgruppe="<?php p((string)($ibfFb['zielgruppe'] ?? '')); ?>" data-kapazitaet="<?php p((string)($ibfFb['kapazitaet'] ?? 0)); ?>" data-anmeldeschluss="<?php p((string)($ibfFb['anmeldeschluss'] ?? '')); ?>" data-sichtbar="<?php p(!empty($ibfFb['sichtbar']) ? '1' : '0'); ?>" data-kategorie="<?php p($ibfKat); ?>" data-farbe="<?php p($ibfFarbe); ?>" data-termine="<?php p((string)json_encode($ibfFb['termine'] ?? [], JSON_UNESCAPED_UNICODE)); ?>" data-anmeldungen="<?php p((string)json_encode($ibfFb['anmeldungen'] ?? [], JSON_UNESCAPED_UNICODE)); ?>">
                        <td><?php p((string)($ibfFb['title'] ?? '')); ?></td>
                        <td><?php if ($ibfKat !== '' || $ibfFarbe !== ''): ?><span class="bq-ibf-kat-chip" data-ibf-kat-chip<?php if ($ibfFarbe !== ''): ?> style="background-color: <?php p($ibfFarbe); ?>; border-color: <?php p($ibfFarbe); ?>;"<?php endif; ?>><?php p($ibfKat !== '' ? $ibfKat : $l->t('Ohne Kategorie')); ?></span><?php else: ?><span class="bq-ibf-kat-chip" data-ibf-kat-chip><?php p($l->t('Ohne Kategorie')); ?></span><?php endif; ?></td>
                        <td><?php foreach (($ibfFb['termine'] ?? []) as $termin): ?><?php p($flzDatumDe((string)($termin['datum'] ?? ''))); ?> <?php p((string)($termin['beginn'] ?? '')); ?>–<?php p((string)($termin['ende'] ?? '')); ?><br><?php endforeach; ?></td>
                        <td><?php p((string)($ibfFb['ort'] ?? '')); ?></td>
                        <td><?php p((string)($ibfFb['kapazitaet'] ?? 0)); ?></td>
                        <td><?php p($flzDatumDe((string)($ibfFb['anmeldeschluss'] ?? ''))); ?></td>
                        <td><?php p((string)count($ibfFb['anmeldungen'] ?? [])); ?></td>
                        <td><?php p(!empty($ibfFb['sichtbar']) ? $l->t('Ja') : $l->t('Nein')); ?></td>
                        <td class="bq-ibf-actions-cell">
                            <button type="button" class="flz-icon-btn bq-ibf-icon-btn" data-ibf-edit aria-label="<?php p($l->t('Editieren')); ?>" title="<?php p($l->t('Editieren')); ?>"><span class="icon icon-rename" aria-hidden="true"></span></button>
                            <button type="button" class="flz-icon-btn bq-ibf-icon-btn" data-ibf-teilnehmer="<?php p((string)($ibfFb['wpPostId'] ?? 0)); ?>" aria-label="<?php p($l->t('Teilnehmerverwaltung')); ?>" title="<?php p($l->t('Teilnehmerverwaltung')); ?>"><span class="icon icon-user" aria-hidden="true"></span></button>
                            <button type="button" class="flz-icon-btn bq-ibf-icon-btn bq-ibf-icon-btn-danger flz-icon-btn--danger" data-ibf-delete aria-label="<?php p($l->t('Löschen')); ?>" title="<?php p($l->t('Löschen')); ?>"><span class="icon icon-delete" aria-hidden="true"></span></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </section>

            <?php /* Ansicht 2: Formular anlegen/bearbeiten */ ?>
            <section id="bq-ibf-view-form" data-ibf-view-panel="form" aria-label="<?php p($l->t('Fortbildung anlegen/bearbeiten')); ?>" hidden>
                <p><button type="button" data-ibf-view="overview"><?php p($l->t('Zurück zur Übersicht')); ?></button></p>
            <section class="bq-card flz-box" aria-label="<?php p($l->t('Fortbildung anlegen/bearbeiten')); ?>">
                <h2><?php p($l->t('Fortbildung anlegen/bearbeiten')); ?></h2>
                <form id="bq-ibf-fortbildung-form" class="bq-form" data-ibf-fortbildung-form data-endpoint="/api/ibf/fortbildungen" data-method="POST" novalidate>
                    <fieldset class="bq-ibf-group">
                        <legend><?php p($l->t('Allgemein')); ?></legend>
                        <p class="bq-ibf-field-full"><label for="bq-ibf-fb-title"><?php p($l->t('Titel')); ?></label>
                        <input type="text" id="bq-ibf-fb-title" name="title" required maxlength="255"></p>
                        <div class="bq-ibf-field-full"><label for="bq-ibf-fb-kurzbeschreibung"><?php p($l->t('Kurzbeschreibung')); ?></label>
                        <span class="bq-ibf-rte-toolbar" role="toolbar" aria-label="<?php p($l->t('Textformatierung')); ?>">
                            <button type="button" data-ibf-rte-cmd="bold" aria-label="<?php p($l->t('Fett')); ?>" title="<?php p($l->t('Fett')); ?>"><b>B</b></button>
                            <button type="button" data-ibf-rte-cmd="italic" aria-label="<?php p($l->t('Kursiv')); ?>" title="<?php p($l->t('Kursiv')); ?>"><i>K</i></button>
                            <button type="button" data-ibf-rte-cmd="insertUnorderedList" aria-label="<?php p($l->t('Aufzählung')); ?>" title="<?php p($l->t('Aufzählung')); ?>">•&nbsp;<?php p($l->t('Aufzählung')); ?></button>
                            <button type="button" data-ibf-rte-link aria-label="<?php p($l->t('Link einfügen')); ?>" title="<?php p($l->t('Link einfügen')); ?>">&#128279;</button>
                        </span>
                        <div id="bq-ibf-fb-kurzbeschreibung" class="bq-ibf-rte" data-ibf-rte contenteditable="true" role="textbox" aria-multiline="true" aria-label="<?php p($l->t('Kurzbeschreibung')); ?>"></div>
                        <input type="hidden" name="kurzbeschreibung" value="">
                        </div>
                    </fieldset>
                    <fieldset class="bq-ibf-group">
                        <legend><?php p($l->t('Rahmendaten')); ?></legend>
                        <div class="bq-ibf-rahmendaten">
                            <p><label for="bq-ibf-fb-ort"><?php p($l->t('Ort')); ?></label>
                            <input type="text" id="bq-ibf-fb-ort" name="ort" maxlength="255"></p>
                            <p><label for="bq-ibf-fb-zielgruppe"><?php p($l->t('Zielgruppe')); ?></label>
                            <input type="text" id="bq-ibf-fb-zielgruppe" name="zielgruppe" maxlength="255"></p>
                            <p><label for="bq-ibf-fb-kategorie"><?php p($l->t('Kategorie')); ?></label>
                            <input type="text" id="bq-ibf-fb-kategorie" name="kategorie" maxlength="128" placeholder="<?php p($l->t('z. B. Pflege, Recht, …')); ?>"></p>
                            <p><label for="bq-ibf-fb-farbe"><?php p($l->t('Farbe')); ?></label>
                            <input type="color" id="bq-ibf-fb-farbe" name="farbe" value="#cccccc"></p>
                            <p><label for="bq-ibf-fb-kapazitaet"><?php p($l->t('Kapazität')); ?></label>
                            <input type="number" id="bq-ibf-fb-kapazitaet" name="kapazitaet" min="0" max="9999" value="0"></p>
                            <p><label for="bq-ibf-fb-anmeldeschluss"><?php p($l->t('Anmeldeschluss')); ?></label>
                            <input type="date" id="bq-ibf-fb-anmeldeschluss" name="anmeldeschluss" placeholder="tt.mm.jjjj"></p>
                            <p class="bq-ibf-sichtbar"><label for="bq-ibf-fb-sichtbar"><input type="checkbox" id="bq-ibf-fb-sichtbar" name="sichtbar" value="1" checked> <?php p($l->t('Sichtbar im Anmeldeformular')); ?></label></p>
                        </div>
                    </fieldset>
                    <fieldset class="bq-ibf-group">
                        <legend><?php p($l->t('Terminblöcke')); ?></legend>
                        <div data-ibf-termine></div>
                        <p><button type="button" data-ibf-termin-add><?php p($l->t('Terminblock hinzufügen')); ?></button></p>
                    </fieldset>
                    <p class="bq-ibf-field-full bq-ibf-actions">
                        <button type="submit" class="button primary"><?php p($l->t('Fortbildung speichern')); ?></button>
                        <button type="submit" name="save_new" value="1" data-ibf-save-new><?php p($l->t('Speichern und neu')); ?></button>
                        <button type="button" data-ibf-form-reset><?php p($l->t('Zurücksetzen')); ?></button>
                        <span id="bq-ibf-form-status" role="status" aria-live="polite"></span>
                    </p>
                </form>
            </section>
            </section>

            <?php /* Ansicht 3: Teilnehmerverwaltung je Fortbildung (clientseitig befüllt) */ ?>
            <section id="bq-ibf-view-teilnehmer" data-ibf-view-panel="teilnehmer" aria-label="<?php p($l->t('Teilnehmerverwaltung')); ?>" hidden>
                <p><button type="button" data-ibf-view="overview"><?php p($l->t('Zurück zur Übersicht')); ?></button></p>
                <h3 id="bq-ibf-teilnehmer-title"></h3>
                <div class="bq-table-wrap flz-table-wrap" tabindex="0" role="region" aria-label="<?php p($l->t('Anmeldungen dieser Fortbildung')); ?>">
                <table class="flz-table">
                    <thead><tr><th scope="col"><?php p($l->t('Name')); ?></th><th scope="col"><?php p($l->t('E-Mail')); ?></th><th scope="col"><?php p($l->t('Status')); ?></th></tr></thead>
                    <tbody data-ibf-teilnehmer-rows></tbody>
                </table>
                </div>
            </section>

            <?php /* Ansicht 4: Gesamtübersicht aller Anmeldungen mit Filter */ ?>
            <section id="bq-ibf-view-anmeldungen" data-ibf-view-panel="anmeldungen" aria-label="<?php p($l->t('Alle Anmeldungen')); ?>" data-status-labels="<?php p((string)json_encode($ibfStatusLabels, JSON_UNESCAPED_UNICODE)); ?>" hidden>
                <p><button type="button" data-ibf-view="overview"><?php p($l->t('Zurück zur Übersicht')); ?></button></p>
                <p>
                    <label for="bq-ibf-filter-fortbildung"><?php p($l->t('Filter nach Fortbildung')); ?></label>
                    <select id="bq-ibf-filter-fortbildung" data-ibf-filter="fortbildung">
                        <option value=""><?php p($l->t('Alle')); ?></option>
                        <?php foreach ($ibfFortbildungen as $ibfFb): ?>
                        <option value="<?php p((string)($ibfFb['wpPostId'] ?? 0)); ?>"><?php p((string)($ibfFb['title'] ?? '')); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="bq-ibf-filter-status"><?php p($l->t('Filter nach Status')); ?></label>
                    <select id="bq-ibf-filter-status" data-ibf-filter="status">
                        <option value=""><?php p($l->t('Alle')); ?></option>
                        <?php foreach ($ibfStatusLabels as $statusValue => $statusLabel): ?>
                        <option value="<?php p($statusValue); ?>"><?php p($statusLabel); ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p id="bq-ibf-anmeldungen-count" role="status"><?php p($l->t('%s Anmeldungen', [count($ibfAnmeldungen)])); ?></p>
                <div class="bq-table-wrap flz-table-wrap" tabindex="0" role="region" aria-label="<?php p($l->t('Alle Anmeldungen')); ?>">
                <table class="flz-table">
                    <thead><tr><th scope="col"><?php p($l->t('Fortbildung')); ?></th><th scope="col"><?php p($l->t('Name')); ?></th><th scope="col"><?php p($l->t('E-Mail')); ?></th><th scope="col"><?php p($l->t('Status')); ?></th><th scope="col"><?php p($l->t('Datum')); ?></th><th scope="col"><?php p($l->t('Notiz')); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($ibfAnmeldungen as $ibfAn): ?>
                    <tr data-ibf-anmeldung data-wp-anmeldung-id="<?php p((string)($ibfAn['wpAnmeldungId'] ?? 0)); ?>" data-fb="<?php p((string)($ibfAn['fortbildungWpPostId'] ?? 0)); ?>" data-status="<?php p((string)($ibfAn['status'] ?? '')); ?>"<?php if (!empty($ibfAn['fortbildungArchived'])): ?> data-archived="1" class="bq-ibf-anmeldung-archived"<?php endif; ?>>
                        <td><?php p((string)($ibfAn['fortbildungTitle'] ?? '')); ?><?php if (!empty($ibfAn['fortbildungArchived'])): ?> (<?php p($l->t('Archiv')); ?>)<?php endif; ?></td>
                        <td><?php p((string)($ibfAn['name'] ?? '')); ?></td>
                        <td><?php p((string)($ibfAn['email'] ?? '')); ?></td>
                        <td>
                            <label class="bq-visually-hidden" for="bq-ibf-status-<?php p((string)($ibfAn['wpAnmeldungId'] ?? 0)); ?>"><?php p($l->t('Status ändern')); ?></label>
                            <select id="bq-ibf-status-<?php p((string)($ibfAn['wpAnmeldungId'] ?? 0)); ?>" data-ibf-status data-endpoint="/api/ibf/anmeldungen/<?php p((string)($ibfAn['wpAnmeldungId'] ?? 0)); ?>/status">
                            <?php foreach ($ibfStatusLabels as $statusValue => $statusLabel): ?>
                            <option value="<?php p($statusValue); ?>" <?php if ($statusValue === ($ibfAn['status'] ?? '')): ?>selected<?php endif; ?>><?php p($statusLabel); ?></option>
                            <?php endforeach; ?>
                            </select>
                        </td>
                        <td><?php p($flzDatumDe((string)($ibfAn['sourceUpdatedAt'] ?? ''))); ?></td>
                        <td><?php p((string)($ibfAn['notiz'] ?? '')); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </section>
        </section>
    <?php endif; ?>

