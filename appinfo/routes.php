<?php

declare(strict_types=1);

return [
    'routes' => [
        ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
        // IBF-WP-Sync (Vertrag ibf-wp-sync-v1, v1.4: NC-Endpunkte unter /apps/flzibf):
        // Webhook/Health sind Maschinen-Endpunkte mit HMAC-Signatur statt CSRF
        // (dokumentierte Ausnahme im Controller).
        ['name' => 'ibfWebhook#webhook', 'url' => '/api/ibf-sync/webhook', 'verb' => 'POST'],
        ['name' => 'ibfWebhook#health', 'url' => '/api/ibf-sync/health', 'verb' => 'POST'],
        // IBF-Planungs-API (CSRF-geschützt, Fähigkeit ibf_planning serverseitig).
        ['name' => 'ibf#fortbildungen', 'url' => '/api/ibf/fortbildungen', 'verb' => 'GET'],
        ['name' => 'ibf#anmeldungen', 'url' => '/api/ibf/anmeldungen', 'verb' => 'GET'],
        ['name' => 'ibf#createFortbildung', 'url' => '/api/ibf/fortbildungen', 'verb' => 'POST'],
        ['name' => 'ibf#updateFortbildung', 'url' => '/api/ibf/fortbildungen/{wpPostId}', 'verb' => 'PUT'],
        ['name' => 'ibf#deleteFortbildung', 'url' => '/api/ibf/fortbildungen/{wpPostId}', 'verb' => 'DELETE'],
        ['name' => 'ibf#updateAnmeldungStatus', 'url' => '/api/ibf/anmeldungen/{wpAnmeldungId}/status', 'verb' => 'POST'],
        ['name' => 'ibf#pullInitial', 'url' => '/api/ibf/sync/pull', 'verb' => 'POST'],
        // App-lokaler Admin-Vollzugriff (ADR 0004, Tabelle flzibf_admin_access).
        ['name' => 'temporary_admin_access#status', 'url' => '/api/admin/full-access', 'verb' => 'GET'],
        ['name' => 'temporary_admin_access#activate', 'url' => '/api/admin/full-access', 'verb' => 'POST'],
        ['name' => 'temporary_admin_access#revoke', 'url' => '/api/admin/full-access/{targetUid}', 'verb' => 'DELETE'],
        // Demo-Content (DC-01): Admin-geschützte Install-/Cleanup-Endpunkte (CSRF-pflichtig, serverseitiger Admin-Check).
        ['name' => 'demo_admin#install', 'url' => '/api/admin/demo-pack/install', 'verb' => 'POST'],
        ['name' => 'demo_admin#cleanup', 'url' => '/api/admin/demo-pack/cleanup', 'verb' => 'POST'],
    ],
];
