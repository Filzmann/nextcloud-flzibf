<?php

declare(strict_types=1);

namespace Flzibf\Tests;

TestRunner::test('OrgSuite prüft das Zielkonto unabhängig von der Sitzung', static function (): void {
    $l10n = new class implements \OCP\IL10N
    {
        public function t(string $text, array $parameters = []): string
        {
            return $text;
        }
    };
    $authorization = adminAuthorization();
    $manager = new class implements \OCA\Flzibf\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManagerPolicy
    {
        public function canManageGrants(string $uid): bool
        {
            return $uid === 'dpo';
        }
    };
    $preview = new \OCA\Flzibf\Service\SuiteViewProvider($authorization, $manager, $l10n);
    assertSame(false, $preview->view(new FrameworkUser('unassigned'), true)['visible']);
    assertSame([], $preview->view(new FrameworkUser('admin-a'), false)['sections']);
    $view = $preview->view(new FrameworkUser('admin-a'), true);
    assertSame('IBF-Fortbildungen', $view['sections'][0]['label']);
    assertTrue(in_array('Neue Fortbildung', $view['sections'][0]['controls'], true));
    assertSame(['Zeitlich begrenzter Admin-Vollzugriff'], array_column($preview->view(new FrameworkUser('dpo'), true)['sections'], 'label'));
    assertSame('admin-a', $authorization->actorUid());
});
