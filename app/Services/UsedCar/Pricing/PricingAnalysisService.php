<?php

namespace App\Services\UsedCar\Pricing;

use App\Models\UsedCars;
use App\Repositories\UsedCarRepository;
use Carbon\Carbon;

/**
 * Pricing Analysis Service - Like CarGurus IMV (Instant Market Value)
 * Provides market analysis and price ratings for used cars
 */
class PricingAnalysisService
{
    public function __construct(private UsedCarRepository $repository) {}

    /**
     * Get comprehensive market analysis for a car
     */
    public function getMarketAnalysis(UsedCars $car): array
    {
        $marketData = $this->repository->getPriceStatsByBrandAndModel($car->brand_id, $car->model);
        $priceRating = $this->calculatePriceRating($car->asking_price, $marketData);
        $depreciationInfo = $this->calculateDepreciation($car);
        
        return [
            'market_value' => [
                'average_price' => $marketData['avg_price'],
                'min_price' => $marketData['min_price'],
                'max_price' => $marketData['max_price'],
                'total_listings' => $marketData['total_listings'],
            ],
            'price_analysis' => [
                'asking_price' => $car->asking_price,
                'rating' => $priceRating['rating'],
                'rating_description' => $priceRating['description'],
                'percentage_vs_market' => $priceRating['percentage'],
                'estimated_savings' => $priceRating['savings'],
            ],
            'depreciation' => $depreciationInfo,
            'recommendation' => $this->generateRecommendation($car, $priceRating),
        ];
    }

    /**
     * Calculate price rating like CarGurus
     */
    private function calculatePriceRating(float $askingPrice, array $marketData): array
    {
        if ($marketData['total_listings'] < 3 || !$marketData['avg_price']) {
            return [
                'rating' => 'No Rating',
                'description' => 'Insufficient market data',
                'percentage' => 0,
                'savings' => 0,
            ];
        }

        $avgPrice = $marketData['avg_price'];
        $percentageVsMarket = (($askingPrice - $avgPrice) / $avgPrice) * 100;

        if ($percentageVsMarket <= -15) {
            return [
                'rating' => 'Great Deal',
                'description' => 'This price is significantly below market average',
                'percentage' => $percentageVsMarket,
                'savings' => $avgPrice - $askingPrice,
            ];
        } elseif ($percentageVsMarket <= -5) {
            return [
                'rating' => 'Good Deal',
                'description' => 'This price is below market average',
                'percentage' => $percentageVsMarket,
                'savings' => $avgPrice - $askingPrice,
            ];
        } elseif ($percentageVsMarket <= 5) {
            return [
                'rating' => 'Fair Deal',
                'description' => 'This price is close to market average',
                'percentage' => $percentageVsMarket,
                'savings' => 0,
            ];
        } elseif ($percentageVsMarket <= 15) {
            return [
                'rating' => 'High Price',
                'description' => 'This price is above market average',
                'percentage' => $percentageVsMarket,
                'savings' => 0,
            ];
        } else {
            return [
                'rating' => 'Overpriced',
                'description' => 'This price is significantly above market average',
                'percentage' => $percentageVsMarket,
                'savings' => 0,
            ];
        }
    }

    /**
     * Calculate depreciation information
     */
    private function calculateDepreciation(UsedCars $car): array
    {
        $age = Carbon::now()->year - $car->manufacture_year;
        
        // Standard depreciation rates (can be customized per brand/model)
        $standardDepreciationRates = [
            1 => 20, // 20% in first year
            2 => 15, // 15% in second year
            3 => 12, // 12% in third year
            4 => 10, // 10% in fourth year
            5 => 8,  // 8% in fifth year
        ];

        $totalDepreciation = 0;
        for ($year = 1; $year <= min($age, 5); $year++) {
            $totalDepreciation += $standardDepreciationRates[$year] ?? 5; // 5% for subsequent years
        }

        // Additional depreciation for years beyond 5
        if ($age > 5) {
            $totalDepreciation += ($age - 5) * 5;
        }

        // Cap depreciation at 80%
        $totalDepreciation = min($totalDepreciation, 80);

        // Estimate original price (reverse calculation)
        $estimatedOriginalPrice = $car->asking_price / (1 - ($totalDepreciation / 100));

        return [
            'age_years' => $age,
            'estimated_original_price' => $estimatedOriginalPrice,
            'total_depreciation_percentage' => $totalDepreciation,
            'depreciation_amount' => $estimatedOriginalPrice - $car->asking_price,
            'annual_depreciation_rate' => $age > 0 ? $totalDepreciation / $age : 0,
        ];
    }

    /**
     * Generate buying recommendation
     */
    private function generateRecommendation(UsedCars $car, array $priceRating): array
    {
        $recommendations = [];
        $score = 0;

        // Price factor
        switch ($priceRating['rating']) {
            case 'Great Deal':
                $score += 40;
                $recommendations[] = 'Excellent price - significantly below market average';
                break;
            case 'Good Deal':
                $score += 30;
                $recommendations[] = 'Good price - below market average';
                break;
            case 'Fair Deal':
                $score += 20;
                $recommendations[] = 'Fair price - close to market average';
                break;
            case 'High Price':
                $score += 10;
                $recommendations[] = 'Price is above market average - consider negotiating';
                break;
            case 'Overpriced':
                $score += 0;
                $recommendations[] = 'Price is significantly above market - negotiate strongly';
                break;
        }

        // Mileage factor
        $ageYears = Carbon::now()->year - $car->manufacture_year;
        $expectedMileage = $ageYears * 15000; // 15,000 km per year average
        
        if ($car->odometer_reading < $expectedMileage * 0.7) {
            $score += 25;
            $recommendations[] = 'Low mileage for the age - excellent condition indicator';
        } elseif ($car->odometer_reading < $expectedMileage) {
            $score += 15;
            $recommendations[] = 'Good mileage for the age';
        } elseif ($car->odometer_reading < $expectedMileage * 1.3) {
            $score += 5;
            $recommendations[] = 'Average mileage for the age';
        } else {
            $score += 0;
            $recommendations[] = 'High mileage - inspect thoroughly and negotiate price';
        }

        // Ownership factor
        if ($car->number_of_owners == 1) {
            $score += 15;
            $recommendations[] = 'Single owner - likely well maintained';
        } elseif ($car->number_of_owners == 2) {
            $score += 10;
            $recommendations[] = 'Two owners - check maintenance history';
        } else {
            $score += 0;
            $recommendations[] = 'Multiple owners - verify maintenance and condition carefully';
        }

        // Additional features
        if ($car->verified_seller) {
            $score += 10;
            $recommendations[] = 'Verified seller - reduced fraud risk';
        }

        if ($car->test_drive_available) {
            $score += 5;
            $recommendations[] = 'Test drive available - inspect before buying';
        }

        if ($car->loan_available) {
            $score += 5;
            $recommendations[] = 'Financing available - convenient purchase option';
        }

        // Overall recommendation
        $overallRating = 'Poor';
        if ($score >= 80) {
            $overallRating = 'Excellent';
        } elseif ($score >= 60) {
            $overallRating = 'Good';
        } elseif ($score >= 40) {
            $overallRating = 'Fair';
        } elseif ($score >= 20) {
            $overallRating = 'Below Average';
        }

        return [
            'overall_score' => $score,
            'overall_rating' => $overallRating,
            'recommendations' => $recommendations,
            'action_items' => $this->generateActionItems($car, $priceRating),
        ];
    }

    /**
     * Generate specific action items for buyers
     */
    private function generateActionItems(UsedCars $car, array $priceRating): array
    {
        $actions = [];

        // Based on price rating
        if (in_array($priceRating['rating'], ['High Price', 'Overpriced'])) {
            $actions[] = 'Negotiate the price - market data supports a lower price';
        }

        // Based on documentation
        if (!$car->billbook_available) {
            $actions[] = 'Verify reason for missing billbook - may affect registration transfer';
        }

        if (!$car->noc_available) {
            $actions[] = 'Ensure NOC is available before purchase for smooth transfer';
        }

        // Based on history
        if (!empty($car->accident_history)) {
            $actions[] = 'Get professional inspection - vehicle has accident history';
        }

        // Based on age and mileage
        $age = Carbon::now()->year - $car->manufacture_year;
        if ($age > 5 || $car->odometer_reading > 100000) {
            $actions[] = 'Check service history and upcoming maintenance requirements';
        }

        // General actions
        $actions[] = 'Take a test drive to check performance and comfort';
        $actions[] = 'Verify all documents and ownership details';
        $actions[] = 'Consider getting a pre-purchase inspection';

        return $actions;
    }

    /**
     * Get price trend for similar cars
     */
    public function getPriceTrend(int $brandId, string $model): array
    {
        return $this->repository->getPriceHistoryTrend($brandId, $model, 6);
    }

    /**
     * Calculate estimated trade-in value
     */
    public function calculateTradeInValue(UsedCars $car): float
    {
        $marketData = $this->repository->getPriceStatsByBrandAndModel($car->brand_id, $car->model);
        
        if (!$marketData['avg_price']) {
            return $car->asking_price * 0.8; // Default 20% below asking
        }

        // Trade-in is typically 10-20% below market average
        return $marketData['avg_price'] * 0.85;
    }
}