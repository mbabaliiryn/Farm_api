<?php

$baseDir = __DIR__;

$modelMappings = [
    // Core
    'Alerts' => 'Core',
    'AllowancePayment' => 'Core',
    'Asset' => 'Core',
    'AssetDepreciation' => 'Core',
    'Attendee' => 'Core',
    'Branch' => 'Core',
    'Business' => 'Core',
    'Employee' => 'Core',
    'Expense' => 'Core',
    'Income' => 'Core',
    'Inventory' => 'Core',
    'Invoice' => 'Core',
    'Location' => 'Core',
    'Payroll' => 'Core',
    'ProfitLoss' => 'Core',
    'Purchase' => 'Core',
    'PurchaseItem' => 'Core',
    'Role' => 'Core',
    'SalaryAdvancePayment' => 'Core',
    'SalaryPayment' => 'Core',
    'Settings' => 'Core',
    'Staff' => 'Core',
    'StaffAdvance' => 'Core',
    'StaffPosition' => 'Core',
    'StaffSalary' => 'Core',
    'StockMovement' => 'Core',
    'Supplier' => 'Core',
    'Task' => 'Core',
    'Transaction' => 'Core',
    'User' => 'Core',

    // Livestock
    'AnimalHealthRecord' => 'Livestock',
    'AnimalMovement' => 'Livestock',
    'AnimalRecord' => 'Livestock',
    'AnimalReproductionRecord' => 'Livestock',
    'AnimalSale' => 'Livestock',
    'AnimalWeight' => 'Livestock',
    'Batch' => 'Livestock',
    'Feed' => 'Livestock',
    'FeedAllocation' => 'Livestock',
    'FeedConsumption' => 'Livestock',
    'FeedInventory' => 'Livestock',
    'HealthSchedule' => 'Livestock',
    'Livestock' => 'Livestock',
    'Medication' => 'Livestock',
    'Production' => 'Livestock',
    'Treatment' => 'Livestock',
];

$controllerMappings = [
    // Core
    'AlertContoller' => 'Core',
    'AttendanceController' => 'Core',
    'AuthController' => 'Core',
    'DashboardController' => 'Core',
    'EmployeeController' => 'Core',
    'FinancialController' => 'Core',
    'InventoryController' => 'Core',
    'LocationController' => 'Core',
    'PayrollController' => 'Core',
    'ReportController' => 'Core',
    'RoleController' => 'Core',
    'SalaryContoller' => 'Core',
    'SettingsController' => 'Core',
    'StaffController' => 'Core',
    'SupplierController' => 'Core',
    'TaskController' => 'Core',

    // Livestock
    'AnimalSaleController' => 'Livestock',
    'FeedAllocationController' => 'Livestock',
    'FeedController' => 'Livestock',
    'FeedInventoryController' => 'Livestock',
    'HealthController' => 'Livestock',
    'LivestockController' => 'Livestock',
    'ProductionController' => 'Livestock',
    'ReproductionController' => 'Livestock',
];

// Create directories
$dirs = ['Core', 'Livestock', 'Poultry', 'Crop'];
foreach ($dirs as $dir) {
    if (!is_dir("$baseDir/app/Models/$dir")) mkdir("$baseDir/app/Models/$dir", 0777, true);
    if (!is_dir("$baseDir/app/Http/Controllers/API/$dir")) mkdir("$baseDir/app/Http/Controllers/API/$dir", 0777, true);
}

// Prepare replacement arrays
$replacements = [];
foreach ($modelMappings as $class => $module) {
    $replacements["App\Models\\$class"] = "App\Models\\$module\\$class";
}
foreach ($controllerMappings as $class => $module) {
    $replacements["App\Http\Controllers\API\\$class"] = "App\Http\Controllers\API\\$module\\$class";
}

// Function to process a file
function processFile($filePath, $replacements, $modelMappings, $controllerMappings, $baseDir) {
    $content = file_get_contents($filePath);
    $originalContent = $content;

    // Replace namespaces and use statements
    foreach ($replacements as $old => $new) {
        // Replace use statements
        $content = str_replace("use $old;", "use $new;", $content);
        
        // Also replace in docblocks or direct calls if fully qualified
        $content = str_replace("\\$old", "\\$new", $content);
        
        // In string literals (like in routes sometimes, if they use the class string)
        $oldString = str_replace('\\', '\\\\', $old);
        $newString = str_replace('\\', '\\\\', $new);
        $content = str_replace("'$oldString'", "'$newString'", $content);
        $content = str_replace("\"$oldString\"", "\"$newString\"", $content);
    }

    // If it's a model being moved, update its namespace declaration
    if (strpos($filePath, "$baseDir/app/Models/") === 0 && !strpos($filePath, "$baseDir/app/Models/Core/") && !strpos($filePath, "$baseDir/app/Models/Livestock/")) {
        $className = pathinfo($filePath, PATHINFO_FILENAME);
        if (isset($modelMappings[$className])) {
            $module = $modelMappings[$className];
            $content = preg_replace('/namespace App\\\\Models;/', "namespace App\\Models\\$module;", $content);
        }
    }

    // If it's a controller being moved, update its namespace declaration
    if (strpos($filePath, "$baseDir/app/Http/Controllers/API/") === 0 && !strpos($filePath, "$baseDir/app/Http/Controllers/API/Core/") && !strpos($filePath, "$baseDir/app/Http/Controllers/API/Livestock/")) {
        $className = pathinfo($filePath, PATHINFO_FILENAME);
        if (isset($controllerMappings[$className])) {
            $module = $controllerMappings[$className];
            $content = preg_replace('/namespace App\\\\Http\\\\Controllers\\\\API;/', "namespace App\\Http\\Controllers\\API\\$module;", $content);
            // Also add use App\Http\Controllers\Controller; because it's moved to a subnamespace
            if (!strpos($content, 'use App\Http\Controllers\Controller;')) {
                $content = preg_replace('/(namespace App\\\\Http\\\\Controllers\\\\API\\\\[a-zA-Z]+;)/', "$1\n\nuse App\Http\Controllers\Controller;", $content);
            }
        }
    }

    if ($content !== $originalContent) {
        file_put_contents($filePath, $content);
    }
}

// Scan directories and process files
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$baseDir/app"));
foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        processFile($file->getPathname(), $replacements, $modelMappings, $controllerMappings, $baseDir);
    }
}

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$baseDir/routes"));
foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        processFile($file->getPathname(), $replacements, $modelMappings, $controllerMappings, $baseDir);
    }
}

if (is_dir("$baseDir/database/factories")) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$baseDir/database/factories"));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            processFile($file->getPathname(), $replacements, $modelMappings, $controllerMappings, $baseDir);
        }
    }
}

if (is_dir("$baseDir/database/seeders")) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$baseDir/database/seeders"));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            processFile($file->getPathname(), $replacements, $modelMappings, $controllerMappings, $baseDir);
        }
    }
}

// Move files
foreach ($modelMappings as $class => $module) {
    $oldPath = "$baseDir/app/Models/$class.php";
    $newPath = "$baseDir/app/Models/$module/$class.php";
    if (file_exists($oldPath)) {
        rename($oldPath, $newPath);
    }
}

foreach ($controllerMappings as $class => $module) {
    $oldPath = "$baseDir/app/Http/Controllers/API/$class.php";
    $newPath = "$baseDir/app/Http/Controllers/API/$module/$class.php";
    if (file_exists($oldPath)) {
        rename($oldPath, $newPath);
    }
}

echo "Refactoring complete.\n";

