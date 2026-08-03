<?php

$controllersDir = __DIR__ . '/app/Http/Controllers';
$apiDir = $controllersDir . '/API';

if (!is_dir("$apiDir/Poultry")) mkdir("$apiDir/Poultry", 0777, true);
if (!is_dir("$apiDir/Crop")) mkdir("$apiDir/Crop", 0777, true);

$controllers = [
    'Poultry' => [
        'FlockController' => 'Flock',
        'EggCollectionController' => 'EggCollection',
        'FlockMortalityController' => 'FlockMortality',
        'PoultryHealthRecordController' => 'PoultryHealthRecord',
        'FlockFeedConsumptionController' => 'FlockFeedConsumption',
    ],
    'Crop' => [
        'FieldController' => 'Field',
        'CropCycleController' => 'CropCycle',
        'FieldInputController' => 'FieldInput',
        'HarvestController' => 'Harvest',
        'CropScoutingController' => 'CropScouting',
    ]
];

foreach ($controllers as $module => $moduleControllers) {
    foreach ($moduleControllers as $controllerName => $modelName) {
        $oldPath = "$controllersDir/$controllerName.php";
        $newPath = "$apiDir/$module/$controllerName.php";
        
        $modelVar = lcfirst($modelName);
        $tableName = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $modelName)) . 's';
        if ($tableName === 'flock_mortalitys') $tableName = 'flock_mortalities';
        
        $template = <<<EOD
<?php

namespace App\Http\Controllers\API\\{$module};

use App\Http\Controllers\Controller;
use App\Models\\{$module}\\{$modelName};
use Illuminate\Http\Request;

class {$controllerName} extends Controller
{
    public function index(Request \$request)
    {
        \$query = {$modelName}::query();
        
        if (\$request->has('business_id')) {
            \$query->whereHas('flock', function (\$q) use (\$request) {
                \$q->where('business_id', \$request->business_id);
            });
        }
        
        return response()->json(\$query->latest()->get());
    }

    public function store(Request \$request)
    {
        \$validated = \$request->validate([
            // Add validation rules here based on schema
        ]);
        
        \${$modelVar} = {$modelName}::create(\$request->all());
        
        return response()->json(\${$modelVar}, 201);
    }

    public function show(\$id)
    {
        \${$modelVar} = {$modelName}::findOrFail(\$id);
        return response()->json(\${$modelVar});
    }

    public function update(Request \$request, \$id)
    {
        \${$modelVar} = {$modelName}::findOrFail(\$id);
        \${$modelVar}->update(\$request->all());
        return response()->json(\${$modelVar});
    }

    public function destroy(\$id)
    {
        \${$modelVar} = {$modelName}::findOrFail(\$id);
        \${$modelVar}->delete();
        return response()->json(null, 204);
    }
}
EOD;

        // Customization for models that have business_id directly vs nested
        if (in_array($modelName, ['Flock', 'Field'])) {
            $template = str_replace(
                "            \$query->whereHas('flock', function (\$q) use (\$request) {\n                \$q->where('business_id', \$request->business_id);\n            });",
                "            \$query->where('business_id', \$request->business_id);",
                $template
            );
        } elseif (in_array($modelName, ['CropCycle'])) {
            $template = str_replace(
                "            \$query->whereHas('flock', function (\$q) use (\$request) {\n                \$q->where('business_id', \$request->business_id);\n            });",
                "            \$query->whereHas('field', function (\$q) use (\$request) {\n                \$q->where('business_id', \$request->business_id);\n            });",
                $template
            );
        } elseif (in_array($modelName, ['FieldInput', 'Harvest', 'CropScouting'])) {
            $template = str_replace(
                "            \$query->whereHas('flock', function (\$q) use (\$request) {\n                \$q->where('business_id', \$request->business_id);\n            });",
                "            \$query->whereHas('cropCycle.field', function (\$q) use (\$request) {\n                \$q->where('business_id', \$request->business_id);\n            });",
                $template
            );
        }

        file_put_contents($newPath, $template);
        if (file_exists($oldPath)) {
            unlink($oldPath);
        }
    }
}

// Update routes/api.php
$routesFile = __DIR__ . '/routes/api.php';
$routesContent = file_get_contents($routesFile);

$apiRoutes = <<<EOD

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
EOD;

if (strpos($routesContent, 'Poultry Module Routes') === false) {
    file_put_contents($routesFile, $routesContent . "\n" . $apiRoutes);
}

echo "Controllers and routes configured successfully.\n";
