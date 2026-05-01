<?php

namespace App\DataFixtures;

use App\Entity\Catalog\CatalogCategory;
use App\Entity\Catalog\CatalogItem;
use App\Entity\Catalog\CatalogTag;
use App\Entity\Core\Module;
use App\Entity\Core\Tenant;
use App\Entity\Core\TenantModule;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class CatalogDemoFixtures extends Fixture implements FixtureGroupInterface
{
    public static function getGroups(): array
    {
        return ['demo_catalog'];
    }

    public function load(ObjectManager $manager): void
    {
        /** @var Tenant|null $tenant */
        $tenant = $manager->getRepository(Tenant::class)->findOneBy(['slug' => 'demo']);
        if (!$tenant instanceof Tenant) {
            return;
        }

        /** @var Module|null $module */
        $module = $manager->getRepository(Module::class)->findOneBy(['key' => 'catalog']);
        if ($module instanceof Module) {
            $existingTenantModule = $manager->getRepository(TenantModule::class)->findOneBy([
                'tenant' => $tenant,
                'module' => $module,
            ]);
            if (!$existingTenantModule instanceof TenantModule) {
                $tenantModule = new TenantModule();
                $tenantModule->setTenant($tenant);
                $tenantModule->setModule($module);
                $tenantModule->setIsEnabled(true);
                $manager->persist($tenantModule);
            }
        }

        $categoryMap = [];
        foreach ([
            'Chiptuning',
            'Getriebeoptimierung',
            'Diagnose',
            'Dyno',
            'Zusatzoptionen',
            'Pakete',
            'Hardware',
        ] as $index => $name) {
            $slug = $this->slugify($name);
            $category = $manager->getRepository(CatalogCategory::class)->findOneBy([
                'tenant' => $tenant,
                'slug' => $slug,
            ]);

            if (!$category instanceof CatalogCategory) {
                $category = new CatalogCategory();
                $category->setTenant($tenant);
                $category->setName($name);
                $category->setSlug($slug);
                $category->setSortOrder($index + 1);
                $manager->persist($category);
            }

            $categoryMap[$name] = $category;
        }

        foreach ([
            ['Bestseller', 'bestseller', '#16a34a'],
            ['Stage 1', 'stage-1', '#2563eb'],
            ['Eco', 'eco', '#0891b2'],
            ['Performance', 'performance', '#dc2626'],
            ['Aktion', 'aktion', '#d97706'],
        ] as [$name, $slug, $color]) {
            $tag = $manager->getRepository(CatalogTag::class)->findOneBy([
                'tenant' => $tenant,
                'slug' => $slug,
            ]);
            if (!$tag instanceof CatalogTag) {
                $tag = new CatalogTag();
                $tag->setTenant($tenant);
                $tag->setName($name);
                $tag->setSlug($slug);
                $tag->setColor($color);
                $manager->persist($tag);
            }
        }

        $seedItems = [
            ['KA-2026-0001', CatalogItem::TYPE_SERVICE, 'Stage 1 Optimierung', 'stage-1-optimierung', '120.00', '499.00', null, 'Chiptuning', CatalogItem::VISIBILITY_WIDGET, true],
            ['KA-2026-0002', CatalogItem::TYPE_SERVICE, 'Stage 2 Optimierung', 'stage-2-optimierung', '180.00', '799.00', null, 'Chiptuning', CatalogItem::VISIBILITY_INTERNAL, false],
            ['KA-2026-0003', CatalogItem::TYPE_SERVICE, 'Eco-Tuning', 'eco-tuning', '90.00', '349.00', null, 'Chiptuning', CatalogItem::VISIBILITY_PUBLIC, true],
            ['KA-2026-0004', CatalogItem::TYPE_SERVICE, 'Vmax-Aufhebung', 'vmax-aufhebung', '45.00', '199.00', null, 'Zusatzoptionen', CatalogItem::VISIBILITY_WIDGET, true],
            ['KA-2026-0005', CatalogItem::TYPE_SERVICE, 'DSG Optimierung', 'dsg-optimierung', '80.00', '249.00', null, 'Getriebeoptimierung', CatalogItem::VISIBILITY_WIDGET, true],
            ['KA-2026-0006', CatalogItem::TYPE_ADDON, 'Dyno Messung vorher/nachher', 'dyno-messung-vorher-nachher', '40.00', '149.00', null, 'Dyno', CatalogItem::VISIBILITY_WIDGET, true],
            ['KA-2026-0007', CatalogItem::TYPE_SERVICE, 'Diagnose & Softwarecheck', 'diagnose-softwarecheck', '35.00', '129.00', null, 'Diagnose', CatalogItem::VISIBILITY_PUBLIC, false],
            ['KA-2026-0008', CatalogItem::TYPE_FEE, 'Express-Termin', 'express-termin', '0.00', '99.00', null, 'Zusatzoptionen', CatalogItem::VISIBILITY_WIDGET, true],
        ];

        foreach ($seedItems as [$itemNumber, $type, $name, $slug, $purchasePrice, $regularPrice, $salePrice, $categoryName, $visibility, $bookable]) {
            $item = $manager->getRepository(CatalogItem::class)->findOneBy([
                'tenant' => $tenant,
                'slug' => $slug,
            ]);

            if (!$item instanceof CatalogItem) {
                $item = new CatalogItem();
                $item->setTenant($tenant);
                $item->setItemNumber($itemNumber);
                $item->setType($type);
                $item->setName($name);
                $item->setSlug($slug);
                $item->setStatus(CatalogItem::STATUS_ACTIVE);
                $item->setVisibility($visibility);
                $item->setCategory($categoryMap[$categoryName] ?? null);
                $item->setPurchasePriceNet($purchasePrice);
                $item->setRegularPriceNet($regularPrice);
                $item->setSalePriceNet($salePrice);
                $item->setTaxRate($tenant->getDefaultVatRate());
                $item->setCurrency($tenant->getDefaultCurrency());
                $item->setRequiresVehicle(true);
                $item->setIsBookable($bookable);
                $item->setIsFeatured(in_array($name, ['Stage 1 Optimierung', 'DSG Optimierung', 'Dyno Messung vorher/nachher'], true));
                $item->setShortDescription($name . ' fuer ausgewaehlte Fahrzeuge');
                $manager->persist($item);
            }
        }

        $manager->flush();
    }

    private function slugify(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = str_replace(['ä', 'ö', 'ü', 'ß'], ['ae', 'oe', 'ue', 'ss'], $slug);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? 'item';
        return trim($slug, '-') ?: 'item';
    }
}
