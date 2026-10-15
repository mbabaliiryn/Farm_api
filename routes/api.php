<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\Core\AuthController;
use App\Http\Controllers\API\Core\DashboardController;
use App\Http\Controllers\API\Livestock\LivestockController;
use App\Http\Controllers\API\Livestock\FeedController;
use App\Http\Controllers\API\Livestock\HealthController;
use App\Http\Controllers\API\Core\InventoryController;
use App\Http\Controllers\API\Core\LocationController;
use App\Http\Controllers\API\Core\TaskController;
use App\Http\Controllers\API\Core\EmployeeController;
use App\Http\Controllers\API\Core\ReportController;
use App\Http\Controllers\API\Core\FinancialController;
use App\Http\Controllers\API\Core\SettingsController;
use App\Http\Controllers\API\Livestock\ProductionController;
use App\Http\Controllers\API\Livestock\AnimalSaleController;
use App\Http\Controllers\API\Livestock\ReproductionController;
use App\Http\Controllers\API\Core\SupplierController;
use App\Http\Controllers\API\Core\PayrollController;
use App\Http\Controllers\API\Core\StaffController;
use App\Http\Controllers\API\Livestock\FeedInventoryController;

// Authentication Routes (Public)
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {

    // Authentication
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Dashboard
    Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

    // Livestock Management
    Route::get('/livestock', [LivestockController::class, 'index']);
    Route::get('/livestock/{id}', [LivestockController::class, 'show']);
    Route::post('/livestock', [LivestockController::class, 'store']);
    Route::put('/livestock/{id}', [LivestockController::class, 'update']);
    Route::delete('/livestock/{id}', [LivestockController::class, 'destroy']);
    Route::get('/livestock/{id}/records', [LivestockController::class, 'getRecords']);
    Route::post('/livestock/{id}/records', [LivestockController::class, 'storeRecord']);
    
    // Livestock Analytics & Reports
    Route::get('/livestock/{id}/feed-consumption', [LivestockController::class, 'getFeedConsumptionSummary']);
    Route::get('/livestock/{id}/feed-cost', [LivestockController::class, 'getFeedCostPerAnimal']);
    Route::get('/livestock/{id}/fcr', [LivestockController::class, 'calculateFCR']);
    Route::get('/livestock/{id}/lifetime-cost', [LivestockController::class, 'calculateLifetimeCost']);
    Route::get('/livestock/{id}/lifetime-profit', [LivestockController::class, 'calculateLifetimeProfit']);
    Route::post('/livestock/batch-profit', [LivestockController::class, 'calculateBatchProfit']);
    
    // Livestock Health Monitoring
    Route::get('/livestock/{id}/vaccination-reminders', [LivestockController::class, 'getVaccinationReminders']);
    Route::get('/livestock/{id}/overdue-vaccinations', [LivestockController::class, 'getOverdueVaccinations']);
    Route::get('/livestock/{id}/withdrawal-status', [LivestockController::class, 'checkWithdrawalPeriod']);
    Route::get('/livestock/{id}/withdrawal-details', [LivestockController::class, 'getWithdrawalPeriodDetails']);
    Route::get('/livestock/{id}/health-summary', [LivestockController::class, 'getHealthSummary']);
    Route::get('/livestock/disease-outbreak', [LivestockController::class, 'detectDiseaseOutbreak']);
    
    // Livestock Transactions
    Route::post('/livestock/{id}/sale', [LivestockController::class, 'recordSale']);
    Route::apiResource('production', ProductionController::class);
    Route::apiResource('sales', AnimalSaleController::class);
    Route::apiResource('reproduction', ReproductionController::class);


    // Feed & Nutrition
    Route::get('/feed', [FeedController::class, 'index']);
    Route::post('/feed', [FeedController::class, 'store']);
    Route::put('/feed/{id}', [FeedController::class, 'update']);
    Route::get('/feed/consumption', [FeedController::class, 'consumption']);
    Route::delete('/feed/{id}', [FeedController::class, 'destroy']);

    // Suppliers
    Route::apiResource('suppliers', SupplierController::class);


    // Health Management
    Route::get('/health/schedules', [HealthController::class, 'schedules']);
    Route::post('/health/schedules', [HealthController::class, 'storeSchedule']);
    Route::get('/health/treatments', [HealthController::class, 'treatments']);
    Route::post('/health/treatments', [HealthController::class, 'storeTreatment']);
    Route::put('/health/treatments/{id}', [HealthController::class, 'updateTreatment']);
    Route::delete('/health/treatments/{id}', [HealthController::class, 'destroyTreatment']);


    // Inventory
    Route::get('/inventory', [InventoryController::class, 'index']);
    Route::post('/inventory', [InventoryController::class, 'store']);
    Route::get('/inventory/{id}', [InventoryController::class, 'show']);
    Route::put('/inventory/{id}', [InventoryController::class, 'update']);
    Route::delete('/inventory/{id}', [InventoryController::class, 'destroy']);
    
    // Inventory Valuation & Analytics
    Route::get('/inventory/{id}/fifo-value', [InventoryController::class, 'calculateFIFOValue']);
    Route::get('/inventory/{id}/lifo-value', [InventoryController::class, 'calculateLIFOValue']);
    Route::get('/inventory/{id}/value', [InventoryController::class, 'getInventoryValue']);
    
    // Inventory Expiry Tracking
    Route::get('/inventory/{id}/expiring-items', [InventoryController::class, 'getExpiringItems']);
    Route::get('/inventory/{id}/expired-items', [InventoryController::class, 'getExpiredItems']);
    Route::get('/inventory/{id}/expiry-summary', [InventoryController::class, 'getExpirySummary']);
    
    // Inventory Stock Status
    Route::get('/inventory/{id}/low-stock-check', [InventoryController::class, 'checkLowStock']);
    Route::get('/inventory/{id}/stock-status', [InventoryController::class, 'getStockStatus']);
    
    // Business-wide Inventory Reports
    Route::get('/inventory-reports/expiring-items', [InventoryController::class, 'getAllExpiringItems']);
    Route::get('/inventory-reports/low-stock-items', [InventoryController::class, 'getLowStockItems']);

    // Feed Inventory
    Route::get('/feed-inventory', [FeedInventoryController::class, 'index']);
    Route::post('/feed-inventory', [FeedInventoryController::class, 'store']);
    Route::get('/feed-inventory/{id}', [FeedInventoryController::class, 'show']);
    Route::put('/feed-inventory/{id}', [FeedInventoryController::class, 'update']);
    Route::delete('/feed-inventory/{id}', [FeedInventoryController::class, 'destroy']);
    
    // Feed Inventory Analytics
    Route::get('/feed-inventory/{id}/total-allocated', [FeedInventoryController::class, 'getTotalAllocated']);
    Route::get('/feed-inventory/{id}/remaining-quantity', [FeedInventoryController::class, 'getRemainingQuantity']);
    Route::get('/feed-inventory/{id}/min-stock-check', [FeedInventoryController::class, 'checkMinStock']);
    Route::get('/feed-inventory/{id}/allocation-cost', [FeedInventoryController::class, 'getAllocationCost']);
    Route::get('/feed-inventory/{id}/value', [FeedInventoryController::class, 'getInventoryValue']);


    // Locations
    Route::get('/locations', [LocationController::class, 'index']);
    Route::get('/locations/{id}', [LocationController::class, 'show']);
    Route::post('/locations', [LocationController::class, 'store']);
    Route::put('/locations/{id}', [LocationController::class, 'update']);
    Route::delete('/locations/{id}', [LocationController::class, 'destroy']);
    Route::post('/locations/assign', [LocationController::class, 'assign']);

    // Tasks
    Route::get('/tasks', [TaskController::class, 'index']);
    Route::post('/tasks', [TaskController::class, 'store']);
    Route::put('/tasks/{id}', [TaskController::class, 'update']);
    Route::delete('/tasks/{id}', [TaskController::class, 'destroy']);

    // Employees & Payroll
    // // Employees & Payroll
    // Route::get('/employees', [EmployeeController::class, 'index']);
    // Route::post('/employees', [EmployeeController::class, 'store']);
    // Route::put('/employees/{id}', [EmployeeController::class, 'update']);
    // Route::get('/payroll', [EmployeeController::class, 'payroll']);
    // Route::post('/payroll', [EmployeeController::class, 'processPayroll']);

    // Staff Management
    // Route::get('/staff', [EmployeeController::class, 'staff']);
    // Route::post('/staff', [EmployeeController::class, 'addStaff']);
    // Route::put('/staff/{id}', [EmployeeController::class, 'updateStaff']);
    // Route::delete('/staff/{id}', [EmployeeController::class, 'deleteStaff']);


    // Staff Positions
    Route::resource('staff', StaffController::class);
    Route::get('/staff-positions', [EmployeeController::class, 'staffPositions']);
    Route::post('/staff-positions', [EmployeeController::class, 'createStaffPosition']);
    Route::put('/staff-positions/{id}', [EmployeeController::class, 'updateStaffPosition']);
    Route::delete('/staff-positions/{id}', [EmployeeController::class, 'deleteStaffPosition']);
    Route::resource('staff_payroll', PayrollController::class);




    // Staff Salaries
    Route::get('/staff-salaries', [EmployeeController::class, 'staffSalaries']);
    Route::post('/staff-salaries', [EmployeeController::class, 'createStaffSalary']);

    // Staff Advances
    Route::get('/staff-advances', [EmployeeController::class, 'staffAdvances']);
    Route::post('/staff-advances', [EmployeeController::class, 'createStaffAdvance']);
    Route::put('/staff-advances/{id}', [EmployeeController::class, 'updateStaffAdvance']);
    Route::delete('/staff-advances/{id}', [EmployeeController::class, 'deleteStaffAdvance']);

    // Staff Payroll
    // Route::post('/staff-payroll/process', [EmployeeController::class, 'processStaffPayroll']);

    // Allowance Payments
    Route::get('/allowance-payments', [EmployeeController::class, 'allowancePayments']);
    Route::post('/allowance-payments', [EmployeeController::class, 'createAllowancePayment']);
    Route::put('/allowance-payments/{id}', [EmployeeController::class, 'updateAllowancePayment']);
    Route::delete('/allowance-payments/{id}', [EmployeeController::class, 'deleteAllowancePayment']);

    // Salary Advance Payments
    Route::get('/salary-advance-payments', [EmployeeController::class, 'salaryAdvancePayments']);
    Route::post('/salary-advance-payments', [EmployeeController::class, 'createSalaryAdvancePayment']);
    Route::put('/salary-advance-payments/{id}', [EmployeeController::class, 'updateSalaryAdvancePayment']);
    Route::delete('/salary-advance-payments/{id}', [EmployeeController::class, 'deleteSalaryAdvancePayment']);

    // Salary Payments
    Route::get('/salary-payments', [EmployeeController::class, 'salaryPayments']);
    Route::post('/salary-payments', [EmployeeController::class, 'createSalaryPayment']);
    Route::put('/salary-payments/{id}', [EmployeeController::class, 'updateSalaryPayment']);
    Route::delete('/salary-payments/{id}', [EmployeeController::class, 'deleteSalaryPayment']);
    Route::delete('/salary-payments/batch/{batchId}', [EmployeeController::class, 'deleteSalaryPaymentBatch']);

    // Payroll Management
    Route::get('/payrolls', [EmployeeController::class, 'payrolls']);
    Route::post('/payrolls', [EmployeeController::class, 'createPayroll']);
    Route::put('/payrolls/{id}', [EmployeeController::class, 'updatePayroll']);
    Route::delete('/payrolls/{id}', [EmployeeController::class, 'deletePayroll']);

    // Reports
    Route::get('/reports/{reportName}', [ReportController::class, 'generate']);

    // Financials
    Route::get('/financials/transactions', [FinancialController::class, 'transactions']);
    Route::post('/financials/transactions', [FinancialController::class, 'storeTransaction']);
    Route::get('/financials/invoices', [FinancialController::class, 'invoices']);
    Route::post('/financials/invoices', [FinancialController::class, 'storeInvoice']);

    // Settings
    Route::get('/settings', [SettingsController::class, 'show']);
    Route::put('/settings', [SettingsController::class, 'update']);
});


// Poultry Module Routes
Route::prefix('poultry')->group(function () {
    Route::apiResource('flocks', \App\Http\Controllers\API\Poultry\FlockController::class);
    Route::apiResource('egg-collections', \App\Http\Controllers\API\Poultry\EggCollectionController::class);
    Route::apiResource('mortalities', \App\Http\Controllers\API\Poultry\FlockMortalityController::class);
    Route::apiResource('health-records', \App\Http\Controllers\API\Poultry\PoultryHealthRecordController::class);
    Route::apiResource('feed-consumptions', \App\Http\Controllers\API\Poultry\FlockFeedConsumptionController::class);
});

// Crop Module Routes
Route::prefix('crop')->group(function () {
    Route::apiResource('fields', \App\Http\Controllers\API\Crop\FieldController::class);
    Route::apiResource('cycles', \App\Http\Controllers\API\Crop\CropCycleController::class);
    Route::apiResource('inputs', \App\Http\Controllers\API\Crop\FieldInputController::class);
    Route::apiResource('harvests', \App\Http\Controllers\API\Crop\HarvestController::class);
    Route::apiResource('scoutings', \App\Http\Controllers\API\Crop\CropScoutingController::class);
});