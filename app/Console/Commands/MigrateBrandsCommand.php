<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Brand;
use App\Models\NewCars;
use Illuminate\Support\Facades\DB;

class MigrateBrandsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'brands:migrate {--verify : Only verify the migration status}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate car brands to separate brands table and verify the migration';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->option('verify')) {
            return $this->verifyMigration();
        }

        $this->info('🚀 Starting brands migration...');

        try {
            // Step 1: Check if tables exist
            if (!$this->checkTables()) {
                return 1;
            }

            // Step 2: Migrate data if needed
            $this->migrateData();

            // Step 3: Verify migration
            $this->verifyMigration();

            $this->info('✅ Brands migration completed successfully!');
            
        } catch (\Exception $e) {
            $this->error('❌ Migration failed: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    private function checkTables(): bool
    {
        $this->info('📋 Checking table structure...');

        // Check if brands table exists
        if (!DB::getSchemaBuilder()->hasTable('brands')) {
            $this->error('❌ Brands table does not exist. Please run migrations first.');
            return false;
        }

        // Check if new_cars table has brand_id column
        if (!DB::getSchemaBuilder()->hasColumn('new_cars', 'brand_id')) {
            $this->error('❌ new_cars table missing brand_id column. Please run migrations first.');
            return false;
        }

        $this->info('✅ Tables structure is correct.');
        return true;
    }

    private function migrateData(): void
    {
        $this->info('📊 Checking data migration status...');

        // Check if we have brands without brand_id
        $carsWithoutBrandId = NewCars::whereNull('brand_id')
            ->whereNotNull('brand')
            ->count();

        if ($carsWithoutBrandId > 0) {
            $this->warn("⚠️  Found {$carsWithoutBrandId} cars without brand_id. Migrating...");

            // Get distinct brand names
            $distinctBrands = NewCars::whereNull('brand_id')
                ->whereNotNull('brand')
                ->distinct()
                ->pluck('brand')
                ->filter();

            $brandMapping = [];
            $progressBar = $this->output->createProgressBar($distinctBrands->count());
            $progressBar->start();

            foreach ($distinctBrands as $brandName) {
                $brand = Brand::firstOrCreate(
                    ['name' => $brandName],
                    [
                        'description' => null,
                        'logo_path' => null,
                        'country_of_origin' => null,
                        'is_active' => true,
                    ]
                );
                $brandMapping[$brandName] = $brand->id;
                $progressBar->advance();
            }

            $progressBar->finish();
            $this->line('');

            // Update cars with brand_id
            $this->info('🔄 Updating cars with brand_id...');
            foreach ($brandMapping as $brandName => $brandId) {
                NewCars::where('brand', $brandName)
                    ->whereNull('brand_id')
                    ->update(['brand_id' => $brandId]);
            }

            $this->info('✅ Data migration completed.');
        } else {
            $this->info('✅ All cars already have brand_id assigned.');
        }
    }

    private function verifyMigration(): int
    {
        $this->info('🔍 Verifying migration status...');

        // Count brands
        $brandsCount = Brand::count();
        $this->info("📈 Total brands: {$brandsCount}");

        // Count cars with brand_id
        $carsWithBrandId = NewCars::whereNotNull('brand_id')->count();
        $totalCars = NewCars::count();
        $this->info("🚗 Cars with brand_id: {$carsWithBrandId}/{$totalCars}");

        // Count cars without brand_id
        $carsWithoutBrandId = NewCars::whereNull('brand_id')->count();
        if ($carsWithoutBrandId > 0) {
            $this->warn("⚠️  Cars without brand_id: {$carsWithoutBrandId}");
        }

        // Check relationships
        $carsWithValidBrands = NewCars::whereHas('brand')->count();
        $this->info("🔗 Cars with valid brand relationships: {$carsWithValidBrands}");

        // Sample data verification
        $this->info('🎯 Sample verification:');
        $sampleCars = NewCars::with('brand')->limit(5)->get();
        foreach ($sampleCars as $car) {
            $brandName = $car->brand ? $car->brand->name : 'No brand';
            $this->line("   • Car ID {$car->id}: {$brandName}");
        }

        // Brand statistics
        $brandsWithCars = Brand::has('cars')->count();
        $this->info("📊 Brands with cars: {$brandsWithCars}/{$brandsCount}");

        if ($carsWithoutBrandId === 0 && $brandsCount > 0) {
            $this->info('✅ Migration verification successful!');
            return 0;
        } else {
            $this->error('❌ Migration verification failed!');
            return 1;
        }
    }
}