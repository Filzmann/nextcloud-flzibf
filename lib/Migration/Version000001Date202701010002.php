<?php

declare(strict_types=1);

namespace OCA\Flzibf\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * flzibf: Tabelle flzibf_termine (Terminblöcke einer Fortbildung).
 * Idempotent über hasTable-Guard; FK mit onDelete CASCADE.
 */
final class Version000001Date202701010002 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if (!$schema->hasTable('flzibf_termine')) {
            $t = $schema->createTable('flzibf_termine');
            $t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $t->addColumn('fortbildung_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            $t->addColumn('datum', Types::DATE_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('beginn', Types::STRING, ['notnull' => true, 'length' => 5]);
            $t->addColumn('ende', Types::STRING, ['notnull' => true, 'length' => 5]);
            $t->addColumn('position', Types::INTEGER, ['notnull' => true, 'unsigned' => true, 'default' => 0]);
            $t->setPrimaryKey(['id']);
            $t->addIndex(['fortbildung_id', 'position'], 'flzibf_term_fb_pos');
            $t->addForeignKeyConstraint($schema->getTable('flzibf_fortbildungen'), ['fortbildung_id'], ['id'], ['onDelete' => 'CASCADE'], 'flzibf_term_fb_fk');
        }

        return $schema;
    }
}
