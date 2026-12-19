<?php

declare(strict_types=1);

namespace OCA\Flzibf\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * flzibf: Tabelle flzibf_sync_state (Idempotenz der Sync-Events über event_id).
 * Idempotent über hasTable-Guard.
 */
final class Version000001Date202701010004 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if (!$schema->hasTable('flzibf_sync_state')) {
            $t = $schema->createTable('flzibf_sync_state');
            $t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $t->addColumn('event_id', Types::STRING, ['notnull' => true, 'length' => 64]);
            $t->addColumn('event', Types::STRING, ['notnull' => true, 'length' => 64]);
            $t->addColumn('received_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->setPrimaryKey(['id']);
            $t->addUniqueIndex(['event_id'], 'flzibf_sync_event_uniq');
        }

        return $schema;
    }
}
