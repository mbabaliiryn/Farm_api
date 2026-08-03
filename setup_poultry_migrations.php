<?php

$migrationsDir = __DIR__ . '/database/migrations';
$files = scandir($migrationsDir);

$migrations = [];
foreach ($files as $file) {
    if (strpos($file, 'create_flocks_table.php') !== false) $migrations['flocks'] = $file;
    if (strpos($file, 'create_egg_collections_table.php') !== false) $migrations['egg_collections'] = $file;
    if (strpos($file, 'create_flock_mortalities_table.php') !== false) $migrations['flock_mortalities'] = $file;
    if (strpos($file, 'create_poultry_health_records_table.php') !== false) $migrations['poultry_health_records'] = $file;
    if (strpos($file, 'create_flock_feed_consumptions_table.php') !== false) $migrations['flock_feed_consumptions'] = $file;
}

$schemas = [
    'flocks' => <<<'EOD'
    public function up(): void
    {
        Schema::create('flocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('batch_id')->unique();
            $table->string('breed')->nullable();
            $table->enum('bird_type', ['layer', 'broiler', 'breeder', 'other'])->default('layer');
            $table->date('hatch_date');
            $table->string('house_assignment')->nullable();
            $table->integer('initial_quantity');
            $table->integer('current_quantity');
            $table->enum('status', ['active', 'depleted', 'sold'])->default('active');
            $table->timestamps();
        });
    }
EOD,
    
    'egg_collections' => <<<'EOD'
    public function up(): void
    {
        Schema::create('egg_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flock_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->integer('good_eggs');
            $table->integer('damaged_eggs')->default(0);
            $table->decimal('total_weight', 8, 2)->nullable()->comment('Weight in kg');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }
EOD,

    'flock_mortalities' => <<<'EOD'
    public function up(): void
    {
        Schema::create('flock_mortalities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flock_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->integer('quantity');
            $table->string('cause')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }
EOD,

    'poultry_health_records' => <<<'EOD'
    public function up(): void
    {
        Schema::create('poultry_health_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flock_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->string('vaccine_or_medication');
            $table->string('method')->nullable();
            $table->string('dosage')->nullable();
            $table->foreignId('administered_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }
EOD,

    'flock_feed_consumptions' => <<<'EOD'
    public function up(): void
    {
        Schema::create('flock_feed_consumptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flock_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->foreignId('inventory_id')->nullable()->constrained('inventory')->onDelete('set null');
            $table->string('feed_type')->nullable();
            $table->decimal('quantity', 10, 2)->comment('Quantity in kg/lbs');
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

echo "Migrations updated successfully.\n";
