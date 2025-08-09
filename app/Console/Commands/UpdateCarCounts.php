<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Brand;
use App\Models\BodyType;
use App\Models\NewCars;
use App\Models\UsedCars;
use Illuminate\Support\Facades\DB;

class UpdateCarCounts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cars:update-counts
                            {--brands : Update brand counts only}
                            {--body-types : Update body type counts only}
                            {--force : Force update even if counts seem accurate}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update cached car counts for brands and body types';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting car count update...');

        $updateBrands = $this->option('brands') || (!$this->option('body-types'));
        $updateBodyTypes = $this->option('body-types') || (!$this->option('brands'));

        if ($updateBrands) {
            $this->updateBrandCounts();
        }

        if ($updateBodyTypes) {
            $this->updateBodyTypeCounts();
        }

        $this->info('Car count update completed successfully!');
    }

    /**
     * Update brand car counts and average prices
     */
    private function updateBrandCounts()
    {
        $this->info('Updating brand counts...');
        
        $brands = Brand::all();
        $progressBar = $this->output->createProgressBar($brands->count());
        
        foreach ($brands as $brand) {
            // Get counts
            $newCarsCount = NewCars::where('brand_id', $brand->id)->count();
            $usedCarsCount = UsedCars::where('brand_id', $brand->id)->count();
            
            // Get average prices for new cars (through variants)
            $avgNewCarPrice = DB::table('car_variants')
                ->join('new_cars', 'car_variants.car_id', '=', 'new_cars.id')
                ->where('new_cars.brand_id', $brand->id)
                ->where('car_variants.price', '>', 0)
                ->avg('car_variants.price');
            
            // Get average prices for used cars
            $avgUsedCarPrice = UsedCars::where('brand_id', $brand->id)
                ->where('asking_price', '>', 0)
                ->avg('asking_price');
            
            // Update brand
            $brand->update([
                'total_new_cars' => $newCarsCount,
                'total_used_cars' => $usedCarsCount,
                'avg_new_car_price' => $avgNewCarPrice ? round($avgNewCarPrice, 2) : null,
                'avg_used_car_price' => $avgUsedCarPrice ? round($avgUsedCarPrice, 2) : null,
            ]);
            
            $progressBar->advance();
        }
        
        $progressBar->finish();
        $this->newLine();
        $this->info("Updated {$brands->count()} brands.");
    }

    /**
     * Update body type car counts and average prices
     */
    private function updateBodyTypeCounts()
    {
        $this->info('Updating body type counts...');
        
        $bodyTypes = BodyType::all();
        $progressBar = $this->output->createProgressBar($bodyTypes->count());
        
        foreach ($bodyTypes as $bodyType) {
            // Get counts
            $newCarsCount = NewCars::where('body_type_id', $bodyType->id)->count();
            $usedCarsCount = UsedCars::where('body_type_id', $bodyType->id)->count();
            
            // Get average prices for new cars (through variants)
            $avgNewCarPrice = DB::table('car_variants')
                ->join('new_cars', 'car_variants.car_id', '=', 'new_cars.id')
                ->where('new_cars.body_type_id', $bodyType->id)
                ->where('car_variants.price', '>', 0)
                ->avg('car_variants.price');
            
            // Get average prices for used cars
            $avgUsedCarPrice = UsedCars::where('body_type_id', $bodyType->id)
                ->where('asking_price', '>', 0)
                ->avg('asking_price');
            
            // Update body type
            $bodyType->update([
                'total_new_cars' => $newCarsCount,
                'total_used_cars' => $usedCarsCount,
                'avg_new_car_price' => $avgNewCarPrice ? round($avgNewCarPrice, 2) : null,
                'avg_used_car_price' => $avgUsedCarPrice ? round($avgUsedCarPrice, 2) : null,
            ]);
            
            $progressBar->advance();
        }
        
        $progressBar->finish();
        $this->newLine();
        $this->info("Updated {$bodyTypes->count()} body types.");
    }
}