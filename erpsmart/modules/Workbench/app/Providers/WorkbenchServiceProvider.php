<?php

namespace Modules\Workbench\Providers;

use Modules\Core\Support\ModuleServiceProvider;

class WorkbenchServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [
        \Modules\Workbench\Resources\WorkCompany::class,
        \Modules\Workbench\Resources\DailyPlan::class,
        \Modules\Workbench\Resources\MonthlyPlan::class,
        \Modules\Workbench\Resources\LegacyField::class,
        \Modules\Workbench\Resources\PortalSystem::class,
        \Modules\Workbench\Resources\LegacyNote::class,
        \Modules\Workbench\Resources\LegacyPhonebook::class,
        \Modules\Workbench\Resources\LegacyLibrary::class,
        \Modules\Workbench\Resources\SuiteEmployees::class,
        \Modules\Workbench\Resources\SuiteLeave::class,
        \Modules\Workbench\Resources\SuiteAttendance::class,
        \Modules\Workbench\Resources\SuiteTasks::class,
        \Modules\Workbench\Resources\SuiteTimesheets::class,
        \Modules\Workbench\Resources\SuiteRegisters::class,
        \Modules\Workbench\Resources\SuiteCarts::class,
        \Modules\Workbench\Resources\SuiteCartLines::class,
        \Modules\Workbench\Resources\SuiteTickets::class,
        \Modules\Workbench\Resources\SuiteAssets::class,
        \Modules\Workbench\Resources\SuiteExpenses::class,
        \Modules\Workbench\Resources\ExtPriceLists::class,
        \Modules\Workbench\Resources\ExtPriceRules::class,
        \Modules\Workbench\Resources\ExtSubscriptions::class,
        \Modules\Workbench\Resources\ExtRentals::class,
        \Modules\Workbench\Resources\ExtVendorRfqs::class,
        \Modules\Workbench\Resources\ExtVendorOffers::class,
        \Modules\Workbench\Resources\ExtLocations::class,
        \Modules\Workbench\Resources\ExtLots::class,
        \Modules\Workbench\Resources\ExtReorderRules::class,
        \Modules\Workbench\Resources\ExtCycleCounts::class,
        \Modules\Workbench\Resources\ExtCountLines::class,
        \Modules\Workbench\Resources\ExtTransfers::class,
        \Modules\Workbench\Resources\ExtWorkCenters::class,
        \Modules\Workbench\Resources\ExtWorkOrders::class,
        \Modules\Workbench\Resources\ExtQualityChecks::class,
        \Modules\Workbench\Resources\ExtMaintenance::class,
        \Modules\Workbench\Resources\ExtEngineeringChanges::class,
        \Modules\Workbench\Resources\ExtPositions::class,
        \Modules\Workbench\Resources\ExtApplicants::class,
        \Modules\Workbench\Resources\ExtContracts::class,
        \Modules\Workbench\Resources\ExtShifts::class,
        \Modules\Workbench\Resources\ExtAppraisals::class,
        \Modules\Workbench\Resources\ExtLeaveAllocations::class,
        \Modules\Workbench\Resources\ExtRepairOrders::class,
        \Modules\Workbench\Resources\ExtFieldVisits::class,
        \Modules\Workbench\Resources\ExtAppointments::class,
        \Modules\Workbench\Resources\ExtServiceContracts::class,
        \Modules\Workbench\Resources\ExtCampaigns::class,
        \Modules\Workbench\Resources\ExtEvents::class,
        \Modules\Workbench\Resources\ExtEventAttendees::class,
        \Modules\Workbench\Resources\ExtSurveys::class,
        \Modules\Workbench\Resources\ExtSurveyResponses::class,
        \Modules\Workbench\Resources\ExtDocuments::class,
        \Modules\Workbench\Resources\ExtKnowledgeArticles::class,
        \Modules\Workbench\Resources\ExtContractRegister::class,
        \Modules\Workbench\Resources\ExtSignatureRequests::class,
        \Modules\Workbench\Resources\ExtFleet::class,
        \Modules\Workbench\Resources\ExtVisitors::class,
        \Modules\Workbench\Resources\ExtEsgMetrics::class,
    ];

    protected function moduleName(): string
    {
        return 'Workbench';
    }

    protected function moduleNameLower(): string
    {
        return 'workbench';
    }
}
