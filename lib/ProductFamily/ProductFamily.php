<?php

declare(strict_types=1);

namespace OCA\Flzibf\ProductFamily;

/**
 * App-lokale Deklaration der Produktfamilie (ProductFamily-V1-Vertrag, siehe
 * Parent docs/architecture.md). Einzige Quelle in dieser App für Familie,
 * Menü-Label, Reihenfolge innerhalb der Familie, Route und Menü-Flag; OrgSuite
 * liest sie über die ProductFamilyCapability aus und pflegt keine eigene Liste.
 * Muss zum orgsuite-Katalogeintrag (order 87, route flzibf.page.index) passen.
 */
final class ProductFamily {
    public const FAMILY = 'flz';
    public const NAVIGATION_LABEL = 'IBF';
    public const ORDER = 87;
    public const ROUTE = 'flzibf.page.index';
    public const MENU = true;
}
