<?php

use App\Providers\AppServiceProvider;
use Jmf\Core\CoreServiceProvider;
use Jmf\Integration\IntegrationServiceProvider;
use Jmf\Intelligence\Customer\CustomerIntelligenceServiceProvider;
use Jmf\Intelligence\Market\MarketIntelligenceServiceProvider;
use Jmf\Intelligence\Opportunity\OpportunityIntelligenceServiceProvider;
use Jmf\Intelligence\Product\ProductIntelligenceServiceProvider;
use Jmf\Measurement\MeasurementServiceProvider;
use Jmf\Verticals\Affiliate\AffiliateServiceProvider;
use Jmf\Verticals\Beauty\BeautyServiceProvider;
use Jmf\Verticals\Crm\CrmServiceProvider;
use Jmf\Verticals\Insurance\InsuranceServiceProvider;
use Jmf\Verticals\Marketplace\MarketplaceServiceProvider;
use Jmf\Verticals\Retail\RetailServiceProvider;

return [
    AppServiceProvider::class,

    // Core module providers
    CoreServiceProvider::class,
    MeasurementServiceProvider::class,
    IntegrationServiceProvider::class,

    // Intelligence domain providers
    CustomerIntelligenceServiceProvider::class,
    ProductIntelligenceServiceProvider::class,
    MarketIntelligenceServiceProvider::class,
    OpportunityIntelligenceServiceProvider::class,

    // Vertical module providers (structural, not active until F2.11)
    RetailServiceProvider::class,
    InsuranceServiceProvider::class,
    CrmServiceProvider::class,
    MarketplaceServiceProvider::class,
    BeautyServiceProvider::class,
    AffiliateServiceProvider::class,
];
