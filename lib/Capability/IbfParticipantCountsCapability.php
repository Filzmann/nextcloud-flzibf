<?php

declare(strict_types=1);

namespace OCA\Flzibf\Capability;

use OCA\Flzibf\AppInfo\Application;
use OCA\Flzibf\Repository\IbfSyncRepository;
use OCP\Capabilities\ICapability;

/**
 * Provider des Capability-Vertrags ibf-participant-counts-v1 (Consumer: flzbqplanung,
 * fail-closed). Veröffentlicht AUSSCHLIESSLICH Aggregate (Fortbildungstitel => Anzahl
 * aktiver Anmeldungen) — keine personenbezogenen Daten, keine Anmeldungslisten.
 *
 * Payload: ['flzibf' => ['ibf_participant_counts' => ['contract' => 'ibf-participant-counts-v1',
 * 'counts' => [<fortbildungTitle> => <int>]]]]
 */
final class IbfParticipantCountsCapability implements ICapability {
    public const CONTRACT = 'ibf-participant-counts-v1';

    public function __construct(private IbfSyncRepository $repository) {}

    public function getCapabilities(): array {
        $counts = [];
        try {
            foreach ($this->repository->countActiveAnmeldungenGroupedByTitle() as $title => $count) {
                $counts[(string)$title] = (int)$count;
            }
        } catch (\Throwable) {
            // fail-closed: bei Lesefehler leere Aggregate (Consumer wertet als 0).
            $counts = [];
        }
        return [
            Application::APP_ID => [
                'ibf_participant_counts' => [
                    'contract' => self::CONTRACT,
                    'counts' => $counts,
                ],
            ],
        ];
    }
}
