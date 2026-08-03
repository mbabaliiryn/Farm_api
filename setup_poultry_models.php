<?php

$modelsDir = __DIR__ . '/app/Models/Poultry';

$models = [
    'Flock.php' => <<<'EOD'
<?php

namespace App\Models\Poultry;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\Business;
use App\Models\Core\Branch;

class Flock extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'branch_id', 'batch_id', 'breed', 
        'bird_type', 'hatch_date', 'house_assignment', 
        'initial_quantity', 'current_quantity', 'status'
    ];

    protected $casts = [
        'hatch_date' => 'date',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function eggCollections()
    {
        return $this->hasMany(EggCollection::class);
    }

    public function mortalities()
    {
        return $this->hasMany(FlockMortality::class);
    }

    public function healthRecords()
    {
        return $this->hasMany(PoultryHealthRecord::class);
    }

    public function feedConsumptions()
    {
        return $this->hasMany(FlockFeedConsumption::class);
    }
}
EOD,

    'EggCollection.php' => <<<'EOD'
<?php

namespace App\Models\Poultry;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\User;

class EggCollection extends Model
{
    use HasFactory;

    protected $fillable = [
        'flock_id', 'date', 'good_eggs', 'damaged_eggs', 
        'total_weight', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
        'total_weight' => 'decimal:2',
    ];

    public function flock()
    {
        return $this->belongsTo(Flock::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
EOD,

    'FlockMortality.php' => <<<'EOD'
<?php

namespace App\Models\Poultry;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\User;

class FlockMortality extends Model
{
    use HasFactory;

    protected $fillable = [
        'flock_id', 'date', 'quantity', 'cause', 
        'notes', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function flock()
    {
        return $this->belongsTo(Flock::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
EOD,

    'PoultryHealthRecord.php' => <<<'EOD'
<?php

namespace App\Models\Poultry;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\User;

class PoultryHealthRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'flock_id', 'date', 'vaccine_or_medication', 
        'method', 'dosage', 'administered_by'
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function flock()
    {
        return $this->belongsTo(Flock::class);
    }

    public function administrator()
    {
        return $this->belongsTo(User::class, 'administered_by');
    }
}
EOD,

    'FlockFeedConsumption.php' => <<<'EOD'
<?php

namespace App\Models\Poultry;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Core\User;
use App\Models\Core\Inventory;

class FlockFeedConsumption extends Model
{
    use HasFactory;

    protected $fillable = [
        'flock_id', 'date', 'inventory_id', 
        'feed_type', 'quantity', 'recorded_by'
    ];

    protected $casts = [
        'date' => 'date',
        'quantity' => 'decimal:2',
    ];

    public function flock()
    {
        return $this->belongsTo(Flock::class);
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
];

foreach ($models as $filename => $content) {
    file_put_contents($modelsDir . '/' . $filename, $content);
}

echo "Poultry models updated successfully.\n";
