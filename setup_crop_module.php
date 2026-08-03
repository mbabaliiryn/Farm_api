<?php

$migrationsDir = __DIR__ . '/database/migrations';
$files = scandir($migrationsDir);

$migrations = [];
foreach ($files as $file) {
    if (strpos($file, 'create_fields_table.php') !== false) {
        // Rename fields so it runs before crop_cycles
        $newFile = str_replace('112321', '112320', $file);
        rename("$migrationsDir/$file", "$migrationsDir/$newFile");
        $migrations['fields'] = $newFile;
    }
    elseif (strpos($file, 'create_crop_cycles_table.php') !== false) $migrations['crop_cycles'] = $file;
    elseif (strpos($file, 'create_field_inputs_table.php') !== false) $migrations['field_inputs'] = $file;
    elseif (strpos($file, 'create_harvests_table.php') !== false) $migrations['harvests'] = $file;
    elseif (strpos($file, 'create_crop_scoutings_table.php') !== false) $migrations['crop_scoutings'] = $file;
}

$schemas = [
    'fields' => <<<'EOD'
    public function up(): void
    {
        Schema::create('fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('name');
            $table->decimal('area_size', 10, 2)->comment('Size in acres or hectares');
            $table->string('area_unit')->default('acres');
            $table->string('soil_type')->nullable();
            $table->text('gps_coordinates')->nullable();
            $table->enum('status', ['active', 'fallow', 'retired'])->default('active');
            $table->timestamps();
        });
    }
EOD,
    
    'crop_cycles' => <<<'EOD'
    public function up(): void
    {
        Schema::create('crop_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained()->onDelete('cascade');
            $table->string('crop_variety');
            $table->date('planting_date');
            $table->date('expected_harvest_date')->nullable();
            $table->date('actual_harvest_date')->nullable();
            $table->decimal('seed_quantity', 10, 2)->nullable();
            $table->enum('status', ['planned', 'growing', 'harvesting', 'completed', 'failed'])->default('planned');
            $table->timestamps();
        });
    }
EOD,

    'field_inputs' => <<<'EOD'
    public function up(): void
    {
        Schema::create('field_inputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crop_cycle_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->enum('input_type', ['fertilizer', 'pesticide', 'herbicide', 'irrigation', 'other']);
            $table->foreignId('inventory_id')->nullable()->constrained('inventory')->onDelete('set null');
            $table->string('input_name')->nullable();
            $table->decimal('quantity', 10, 2);
            $table->string('method')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }
EOD,

    'harvests' => <<<'EOD'
    public function up(): void
    {
        Schema::create('harvests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crop_cycle_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->decimal('yield_quantity', 12, 2);
            $table->string('yield_unit');
            $table->string('quality_grade')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }
EOD,

    'crop_scoutings' => <<<'EOD'
    public function up(): void
    {
        Schema::create('crop_scoutings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crop_cycle_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->string('growth_stage')->nullable();
            $table->string('pest_sightings')->nullable();
            $table->string('disease_sightings')->nullable();
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }
EOD,
];

foreach ($migrations as $key => $file) {
    $path = $migrationsDir . '/' . $file;
    $content = file_get_contents($path);
    
    // Find the up() method
    $pattern = '/public function up\(\): void\s*\{\s*Schema::create\([^\{]+\{\s*\$table->id\(\);\s*\$table->timestamps\(\);\s*\}\);\s*\}/s';
    
    $content = preg_replace($pattern, $schemas[$key], $content);
    file_put_contents($path, $content);
}

// Write the Models
$modelsDir = __DIR__ . '/app/Models/Crop';
$models = [
    'Field.php' => <<<'EOD'
<?php

namespace App\Models\Crop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\Business;
use App\Models\Core\Branch;

class Field extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'branch_id', 'name', 'area_size', 
        'area_unit', 'soil_type', 'gps_coordinates', 'status'
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function cropCycles()
    {
        return $this->hasMany(CropCycle::class);
    }
}
EOD,

    'CropCycle.php' => <<<'EOD'
<?php

namespace App\Models\Crop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CropCycle extends Model
{
    use HasFactory;

    protected $fillable = [
        'field_id', 'crop_variety', 'planting_date', 
        'expected_harvest_date', 'actual_harvest_date', 
        'seed_quantity', 'status'
    ];

    protected $casts = [
        'planting_date' => 'date',
        'expected_harvest_date' => 'date',
        'actual_harvest_date' => 'date',
        'seed_quantity' => 'decimal:2',
    ];

    public function field()
    {
        return $this->belongsTo(Field::class);
    }

    public function fieldInputs()
    {
        return $this->hasMany(FieldInput::class);
    }

    public function harvests()
    {
        return $this->hasMany(Harvest::class);
    }

    public function scoutings()
    {
        return $this->hasMany(CropScouting::class);
    }
}
EOD,

    'FieldInput.php' => <<<'EOD'
<?php

namespace App\Models\Crop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\Inventory;
use App\Models\Core\User;

class FieldInput extends Model
{
    use HasFactory;

    protected $fillable = [
        'crop_cycle_id', 'date', 'input_type', 'inventory_id', 
        'input_name', 'quantity', 'method', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
        'quantity' => 'decimal:2',
    ];

    public function cropCycle()
    {
        return $this->belongsTo(CropCycle::class);
    }

    public function inventory()
    {
        return $this->belongsTo(Inventory::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
EOD,

    'Harvest.php' => <<<'EOD'
<?php

namespace App\Models\Crop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\User;

class Harvest extends Model
{
    use HasFactory;

    protected $fillable = [
        'crop_cycle_id', 'date', 'yield_quantity', 'yield_unit', 
        'quality_grade', 'notes', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
        'yield_quantity' => 'decimal:2',
    ];

    public function cropCycle()
    {
        return $this->belongsTo(CropCycle::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
EOD,

    'CropScouting.php' => <<<'EOD'
<?php

namespace App\Models\Crop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\User;

class CropScouting extends Model
{
    use HasFactory;

    protected $fillable = [
        'crop_cycle_id', 'date', 'growth_stage', 'pest_sightings', 
        'disease_sightings', 'notes', 'photo_path', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function cropCycle()
    {
        return $this->belongsTo(CropCycle::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
EOD,
];

foreach ($models as $filename => $content) {
    file_put_contents($modelsDir . '/' . $filename, $content);
}

echo "Crop Module set up successfully.\n";
