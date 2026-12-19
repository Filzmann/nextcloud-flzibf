<?php

declare(strict_types=1);

namespace OCA\Flzibf\Privacy;

use OCP\IDBConnection;

/**
 * Liest ausschließlich die app-eigenen Tabellen flzibf_admin_access und
 * flzibf_anmeldungen/flzibf_fortbildungen. Kein SQL-/Reflection-/Datei-Fallback
 * auf fremde Tabellen (Negativtests siehe tests/ZPrivacy*).
 */
final class NextcloudIbfPrivacySource implements IbfPrivacySource {
    public function __construct(private IDBConnection $db) {}

    public function forSubject(string $uid, int $limit): array {
        if ($limit < 1) {
            return [];
        }
        $qb = $this->db->getQueryBuilder();
        $rows = $this->all($qb->select('id', 'target_uid', 'granted_by', 'starts_at', 'ends_at', 'revoked_at', 'revoked_by', 'created_at')
            ->from('flzibf_admin_access')
            ->where($qb->expr()->orX(
                $qb->expr()->eq('target_uid', $qb->createNamedParameter($uid)),
                $qb->expr()->eq('granted_by', $qb->createNamedParameter($uid)),
                $qb->expr()->eq('revoked_by', $qb->createNamedParameter($uid)),
            ))
            ->orderBy('created_at', 'DESC')->setMaxResults($limit));
        return array_map(static fn(array $row): array => ['kind' => 'admin_access', 'subject_uid' => $uid] + $row, $rows);
    }

    public function forRegistration(string $email, int $limit): array {
        if ($limit < 1) {
            return [];
        }
        $normalized = strtolower(trim($email));
        if ($normalized === '') {
            return [];
        }
        $titles = $this->fortbildungTitles();
        $qb = $this->db->getQueryBuilder();
        $rows = $this->all($qb->select('a.id', 'a.wp_anmeldung_id', 'a.fortbildung_id', 'a.name', 'a.email', 'a.status', 'a.felder', 'a.notiz', 'a.source_created_at', 'a.source_updated_at')
            ->from('flzibf_anmeldungen', 'a')
            ->where($qb->expr()->eq('a.email', $qb->createNamedParameter($normalized)))
            ->orderBy('a.id', 'ASC')->setMaxResults($limit));
        return array_map(static function (array $row) use ($titles): array {
            $row['kind'] = 'registration';
            $row['fortbildung_title'] = $titles[(int)($row['fortbildung_id'] ?? 0)] ?? '';
            // Identitätsfelder anderer Spalten werden nicht als solche selektiert;
            // name/email sind die eigenen Anmeldedaten der betroffenen Person.
            return $row;
        }, $rows);
    }

    /** @return array<int, string> fortbildung_id => title */
    private function fortbildungTitles(): array {
        $qb = $this->db->getQueryBuilder();
        $rows = $this->all($qb->select('id', 'title')->from('flzibf_fortbildungen'));
        $titles = [];
        foreach ($rows as $row) {
            $titles[(int)$row['id']] = (string)$row['title'];
        }
        return $titles;
    }

    private function all(object $query): array {
        $result = $query->executeQuery();
        try { return $result->fetchAllAssociative(); } finally { $result->closeCursor(); }
    }
}
