<?php

declare(strict_types=1);

namespace OCA\Flzibf\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * flzibf: Tabelle flzibf_anmeldungen (WP-Anmeldungs-ID als unique Fremdschlüssel).
 * Idempotent über hasTable-Guard; FK mit onDelete CASCADE.
 */
final class Version000001Date202701010003 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if (!$schema->hasTable('flzibf_anmeldungen')) {
            $t = $schema->createTable('flzibf_anmeldungen');
            $t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $t->addColumn('wp_anmeldung_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            $t->addColumn('fortbildung_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            $t->addColumn('name', Types::STRING, ['notnull' => true, 'length' => 255]);
            $t->addColumn('email', Types::STRING, ['notnull' => true, 'length' => 255]);
            $t->addColumn('status', Types::STRING, ['notnull' => true, 'length' => 20]);
            $t->addColumn('felder', Types::TEXT, ['notnull' => true, 'default' => '']);
            $t->addColumn('notiz', Types::TEXT, ['notnull' => true, 'default' => '']);
            $t->addColumn('source_created_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('source_updated_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('created_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('updated_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->setPrimaryKey(['id']);
            $t->addUniqueIndex(['wp_anmeldung_id'], 'flzibf_an_wp_uniq');
            $t->addIndex(['fortbildung_id'], 'flzibf_an_fb_idx');
            $t->addForeignKeyConstraint($schema->getTable('flzibf_fortbildungen'), ['fortbildung_id'], ['id'], ['onDelete' => 'CASCADE'], 'flzibf_an_fb_fk');
        }

        return $schema;
    }
}
