<?php

declare(strict_types=1);

namespace OCA\Flzibf\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * flzibf: IBF-WP-Sync (Vertrag ibf-wp-sync-v1) — Tabelle flzibf_fortbildungen
 * (vollständiges Zielschema inkl. kurzbeschreibung, deleted_at, kategorie,
 * farbe; wp_post_id BIGINT signed für reservierte negative NC-Platzhalter).
 * Idempotent über hasTable-Guard.
 */
final class Version000001Date202701010001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if (!$schema->hasTable('flzibf_fortbildungen')) {
            $t = $schema->createTable('flzibf_fortbildungen');
            $t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $t->addColumn('wp_post_id', Types::BIGINT, ['notnull' => true, 'unsigned' => false]);
            $t->addColumn('title', Types::STRING, ['notnull' => true, 'length' => 255]);
            $t->addColumn('kurzbeschreibung', Types::TEXT, ['notnull' => false]);
            $t->addColumn('zielgruppe', Types::STRING, ['notnull' => true, 'length' => 255, 'default' => '']);
            $t->addColumn('ort', Types::STRING, ['notnull' => true, 'length' => 255, 'default' => '']);
            $t->addColumn('kapazitaet', Types::INTEGER, ['notnull' => true, 'unsigned' => true, 'default' => 0]);
            $t->addColumn('anmeldeschluss', Types::STRING, ['notnull' => true, 'length' => 10, 'default' => '']);
            $t->addColumn('sichtbar', Types::SMALLINT, ['notnull' => true, 'unsigned' => true, 'default' => 1]);
            $t->addColumn('kategorie', Types::STRING, ['notnull' => false, 'length' => 128]);
            $t->addColumn('farbe', Types::STRING, ['notnull' => false, 'length' => 7]);
            $t->addColumn('felder', Types::TEXT, ['notnull' => true, 'default' => '']);
            $t->addColumn('deleted_at', Types::DATETIME, ['notnull' => false]);
            $t->addColumn('source_updated_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('created_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('updated_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->setPrimaryKey(['id']);
            $t->addUniqueIndex(['wp_post_id'], 'flzibf_fb_wp_uniq');
        }

        return $schema;
    }
}
