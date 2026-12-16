<?php

declare(strict_types=1);

use Viagem\Acquisition\AcquisitionModule;
use Viagem\Admin\AdminModule;
use Viagem\Basemap\BasemapModule;
use Viagem\Cadastre\CadastreModule;
use Viagem\Campaigns\CampaignsModule;
use Viagem\Landing\LandingModule;
use Viagem\Offers\OffersModule;
use Viagem\Overlays\OverlaysModule;
use Viagem\Parcels\ParcelsModule;
use Viagem\Platform\PlatformModule;
use Viagem\Ruian\RuianModule;
use Viagem\Tiles\TilesModule;
use Viagem\Valuation\ValuationModule;

/*
 * The registered modules, in dependency order. Adding a module is one line here.
 */
return [
    new PlatformModule(),
    new TilesModule(),
    new RuianModule(),
    new CadastreModule(),
    new AdminModule(),
    new OverlaysModule(),
    new ValuationModule(),
    new ParcelsModule(),
    new OffersModule(),
    new AcquisitionModule(),
    new CampaignsModule(),
    new BasemapModule(),
    new LandingModule(),
];
