<?php

declare(strict_types=1);

namespace Flzibf\Tests {
    /**
     * Wiring-Vertrag DC-01: occ-Commands in info.xml registriert, Routen additiv in
     * routes.php, Listener in Application.php registriert, Admin-Partial + JS vorhanden.
     */
    final class ZDemoWiringContractTest {
        public static function run(): void {
            $root = dirname(__DIR__);

            TestRunner::test('DC-01 Wiring: occ-Commands flzibf:demo:seed/cleanup in info.xml registriert', static function () use ($root): void {
                $info = (string)file_get_contents($root . '/appinfo/info.xml');
                assertTrue(str_contains($info, '<command>OCA\\Flzibf\\Command\\SeedDemoCommand</command>'), 'SeedDemoCommand fehlt in info.xml');
                assertTrue(str_contains($info, '<command>OCA\\Flzibf\\Command\\CleanupDemoCommand</command>'), 'CleanupDemoCommand fehlt in info.xml');
                $seed = (string)@file_get_contents($root . '/lib/Command/SeedDemoCommand.php');
                $cleanup = (string)@file_get_contents($root . '/lib/Command/CleanupDemoCommand.php');
                assertTrue(str_contains($seed, "setName('flzibf:demo:seed')"), 'Seed-Command-Name falsch');
                assertTrue(str_contains($seed, '->install()'), 'Seed-Command muss das Demo-Pack installieren');
                assertTrue(str_contains($cleanup, "setName('flzibf:demo:cleanup')"), 'Cleanup-Command-Name falsch');
                assertTrue(str_contains($cleanup, '->cleanup()'), 'Cleanup-Command muss das Demo-Pack aufräumen');
            });

            TestRunner::test('DC-01 Wiring: Demo-Admin-Routen additiv in routes.php', static function () use ($root): void {
                $routes = (string)file_get_contents($root . '/appinfo/routes.php');
                assertTrue(str_contains($routes, "'name' => 'demo_admin#install'"), 'Route demo_admin#install fehlt');
                assertTrue(str_contains($routes, "'name' => 'demo_admin#cleanup'"), 'Route demo_admin#cleanup fehlt');
                assertTrue(str_contains($routes, "/api/admin/demo-pack/install"), 'Install-URL fehlt');
                assertTrue(str_contains($routes, "/api/admin/demo-pack/cleanup"), 'Cleanup-URL fehlt');
            });

            TestRunner::test('DC-01 Wiring: DemoContentStateChangedListener in Application.php registriert', static function () use ($root): void {
                $app = (string)file_get_contents($root . '/lib/AppInfo/Application.php');
                assertTrue(str_contains($app, 'DemoContentStateChangedEvent::class, DemoContentStateChangedListener::class'), 'Listener-Registrierung fehlt in Application.php');
            });

            TestRunner::test('DC-01 Wiring: Admin-Oberfläche (Partial + JS) mit Statusanzeige, Buttons, aria-live', static function () use ($root): void {
                $partial = (string)@file_get_contents($root . '/templates/partials/admin/demo.php');
                assertTrue($partial !== '', 'templates/partials/admin/demo.php fehlt');
                assertTrue(str_contains($partial, 'aria-live="polite"'), 'aria-live fehlt im Demo-Partial');
                assertTrue(str_contains($partial, 'flzibf-demo-status'), 'Statusanzeige fehlt');
                assertTrue(str_contains($partial, 'flzibf-demo-install'), 'Install-Button fehlt');
                assertTrue(str_contains($partial, 'flzibf-demo-cleanup'), 'Cleanup-Button fehlt');
                assertTrue(str_contains($partial, "script('flzibf', 'admin-demo')"), 'admin-demo.js muss im Partial geladen werden');
                $js = (string)@file_get_contents($root . '/js/admin-demo.js');
                assertTrue($js !== '', 'js/admin-demo.js fehlt');
                assertTrue(str_contains($js, 'confirmed: true'), 'JS muss confirmed:true senden');
                assertTrue(str_contains($js, 'requesttoken') || str_contains($js, 'requestToken'), 'JS muss den CSRF-Request-Token mitsenden');
            });

            TestRunner::test('DC-01 Wiring: Admin-Settings-Sektion in info.xml registriert', static function () use ($root): void {
                $info = (string)file_get_contents($root . '/appinfo/info.xml');
                assertTrue(str_contains($info, '<admin>OCA\\Flzibf\\Settings\\DemoAdminSettings</admin>'), 'Admin-Settings fehlen in info.xml');
                assertTrue(str_contains($info, '<admin-section>OCA\\Flzibf\\Settings\\DemoSection</admin-section>'), 'Admin-Section fehlt in info.xml');
            });
        }
    }

    ZDemoWiringContractTest::run();
}
