<?php

declare(strict_types=1);

namespace OCA\Flzibf\Service;

use OCA\Flzibf\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManagerPolicy;
use OCP\IL10N;
use OCP\IUser;

/** Nur kontobezogene Sichtbarkeit, ohne das Laden einzelner Fachdaten. */
final class SuiteViewProvider
{
    public function __construct(
        private AuthorizationService $access,
        private TemporaryAdminAccessManagerPolicy $manager,
        private IL10N $l10n,
    )
    {
    }

    /** @return array{visible:bool,sections:list<array{label:string,controls:list<string>}>,complete:bool} */
    public function view(IUser $target, bool $includeControls): array
    {
        $uid = $target->getUID();
        $sections = [];
        $planning = $this->access->canPlanFor($uid);
        $manage = $this->manager->canManageGrants($uid);
        $visible = $planning || $manage;
        if ($includeControls && $planning)
        {
            $sections[] = [
                'label' => $this->l10n->t('IBF-Fortbildungen'),
                'controls' => [
                    $this->l10n->t('Übersicht'),
                    $this->l10n->t('Alle Anmeldungen'),
                    $this->l10n->t('Neue Fortbildung'),
                    $this->l10n->t('Vollabgleich von WordPress abrufen'),
                ],
            ];
        }
        if ($includeControls && $manage)
        {
            $sections[] = ['label' => $this->l10n->t('Zeitlich begrenzter Admin-Vollzugriff'), 'controls' => []];
        }

        return [
            'visible' => $visible,
            'sections' => $sections,
            'complete' => !$visible || !$includeControls,
        ];
    }
}
