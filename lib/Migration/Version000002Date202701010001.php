<?php

declare(strict_types=1);

namespace OCA\Flzibf\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * flzibf: app-lokale Tabelle flzibf_admin_access für den zeitlich begrenzten
 * Admin-Vollzugriff (ADR 0004, gespiegelt aus flzbqplanung; Gruppe
 * Datenschutzbeauftragte, max. 24 h). Idempotent über hasTable-Guard.
 */
final class Version000002Date202701010001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if (!$schema->hasTable('flzibf_admin_access')) {
            $t = $schema->createTable('flzibf_admin_access');
            $t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true]);
            $t->addColumn('target_uid', Types::STRING, ['notnull' => true, 'length' => 64]);
            $t->addColumn('granted_by', Types::STRING, ['notnull' => true, 'length' => 64]);
            $t->addColumn('starts_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('ends_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('revoked_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
            $t->addColumn('revoked_by', Types::STRING, ['notnull' => false, 'length' => 64]);
            $t->addColumn('created_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->setPrimaryKey(['id']);
            $t->addIndex(['target_uid', 'starts_at', 'ends_at'], 'flzibf_admin_target_time');
            $t->addIndex(['granted_by', 'starts_at'], 'flzibf_admin_grantor_time');
        }

        return $schema;
    }
}
