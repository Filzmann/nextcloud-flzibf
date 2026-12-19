<?php

declare(strict_types=1);

namespace OCA\Flzibf\Privacy;

interface IbfPrivacySource {
    /**
     * Art. 15 für Nextcloud-User: Admin-Vollzugriffs-Historie (flzibf_admin_access).
     *
     * @return list<array<string, mixed>>
     */
    public function forSubject(string $uid, int $limit): array;

    /**
     * Art. 15 für IBF-Anmeldungen (Subject-Typ ibf-anmeldung): Anmeldungen zu
     * einer E-Mail-Adresse (flzibf_anmeldungen + flzibf_fortbildungen). Nur
     * eigene Daten der betroffenen Person; die E-Mail wird exakt gebunden.
     *
     * @return list<array<string, mixed>>
     */
    public function forRegistration(string $email, int $limit): array;
}
