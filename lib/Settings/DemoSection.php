<?php

declare(strict_types=1);

namespace OCA\Flzibf\Settings;

use OCA\Flzibf\AppInfo\Application;
use OCP\IURLGenerator;
use OCP\IL10N;
use OCP\Settings\IIconSection;

/** Admin-Einstellungssektion für flzibf (Demo-Content DC-01). */
final class DemoSection implements IIconSection
{
    public function __construct(private IURLGenerator $url, private IL10N $l10n)
    {
    }

    public function getIcon(): string
    {
        return $this->url->imagePath(Application::APP_ID, 'app.svg');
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
