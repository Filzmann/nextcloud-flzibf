<?php

declare(strict_types=1);

namespace OCA\Flzibf\Settings;

use OCA\Flzibf\AppInfo\Application;
use OCP\IL10N;
use OCP\Settings\ISection;

/** Admin-Einstellungssektion für flzibf (Demo-Content DC-01). */
final class DemoSection implements ISection
{
    public function __construct(private IL10N $l10n)
    {
    }

    public function getID(): string
    {
        return Application::APP_ID;
    }

    public function getName(): string
    {
        return $this->l10n->t('Filzmann IBF');
    }

    public function getPriority(): int
    {
        return 87;
    }
}
