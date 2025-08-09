<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;

class UsedCarInspection extends Model
{
    use HasFactory;

    protected $table = 'used_car_inspections';

    protected $fillable = [
        'used_car_id',
        'inspection_type',
        'inspector_name',
        'inspector_certification',
        'inspection_date',
        'inspection_report',
        'inspection_report_url',
        
        // Condition Ratings (1-10 scale)
        'overall_condition',
        'exterior_condition',
        'interior_condition',
        'engine_condition',
        'transmission_condition',
        'suspension_condition',
        'brake_condition',
        'tire_condition',
        
        // Specific Issues
        'exterior_issues',
        'interior_issues',
        'mechanical_issues',
        'electrical_issues',
        
        // Maintenance Requirements
        'immediate_repairs_needed',
        'upcoming_maintenance',
        'estimated_repair_cost',
    ];

    protected $casts = [
        'inspection_date' => 'datetime',
        'overall_condition' => 'integer',
        'exterior_condition' => 'integer',
        'interior_condition' => 'integer',
        'engine_condition' => 'integer',
        'transmission_condition' => 'integer',
        'suspension_condition' => 'integer',
        'brake_condition' => 'integer',
        'tire_condition' => 'integer',
        'exterior_issues' => 'json',
        'interior_issues' => 'json',
        'mechanical_issues' => 'json',
        'electrical_issues' => 'json',
        'immediate_repairs_needed' => 'json',
        'upcoming_maintenance' => 'json',
        'estimated_repair_cost' => 'decimal:2',
    ];

    protected $appends = [
        'condition_grade',
        'overall_score',
        'has_major_issues',
    ];

    // === RELATIONSHIPS ===

    public function usedCar(): BelongsTo
    {
        return $this->belongsTo(UsedCars::class, 'used_car_id');
    }

    // === ACCESSORS ===

    public function conditionGrade(): Attribute
    {
        return Attribute::make(
            get: function() {
                $score = $this->overall_score;
                
                if ($score >= 9) return 'A+';
                if ($score >= 8) return 'A';
                if ($score >= 7) return 'B+';
                if ($score >= 6) return 'B';
                if ($score >= 5) return 'C+';
                if ($score >= 4) return 'C';
                if ($score >= 3) return 'D';
                return 'F';
            }
        );
    }

    public function overallScore(): Attribute
    {
        return Attribute::make(
            get: function() {
                $conditions = [
                    $this->exterior_condition,
                    $this->interior_condition,
                    $this->engine_condition,
                    $this->transmission_condition,
                    $this->suspension_condition,
                    $this->brake_condition,
                    $this->tire_condition,
                ];
                
                $validConditions = array_filter($conditions, fn($c) => $c !== null);
                
                if (empty($validConditions)) {
                    return $this->overall_condition ?? 5;
                }
                
                return round(array_sum($validConditions) / count($validConditions), 1);
            }
        );
    }

    public function hasMajorIssues(): Attribute
    {
        return Attribute::make(
            get: function() {
                // Check for critical conditions (below 4)
                $criticalConditions = [
                    $this->engine_condition,
                    $this->transmission_condition,
                    $this->brake_condition,
                ];
                
                foreach ($criticalConditions as $condition) {
                    if ($condition && $condition < 4) {
                        return true;
                    }
                }
                
                // Check for major mechanical issues
                $mechanicalIssues = $this->mechanical_issues ?? [];
                $majorIssues = [
                    'engine_failure',
                    'transmission_failure',
                    'brake_failure',
                    'suspension_failure',
                    'electrical_system_failure'
                ];
                
                foreach ($mechanicalIssues as $issue) {
                    if (is_string($issue) && in_array($issue, $majorIssues)) {
                        return true;
                    }
                    if (is_array($issue) && isset($issue['severity']) && $issue['severity'] === 'major') {
                        return true;
                    }
                }
                
                return false;
            }
        );
    }

    // === SCOPES ===

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('inspection_date', '>=', now()->subDays($days));
    }

    public function scopeByType($query, $type)
    {
        return $query->where('inspection_type', $type);
    }

    public function scopeGoodCondition($query, $minScore = 7)
    {
        return $query->where('overall_condition', '>=', $minScore);
    }

    public function scopeWithoutMajorIssues($query)
    {
        return $query->where('engine_condition', '>=', 6)
                    ->where('transmission_condition', '>=', 6)
                    ->where('brake_condition', '>=', 6);
    }

    // === HELPER METHODS ===

    public function getConditionSummary()
    {
        return [
            'overall_score' => $this->overall_score,
            'grade' => $this->condition_grade,
            'has_major_issues' => $this->has_major_issues,
            'strengths' => $this->getStrengths(),
            'weaknesses' => $this->getWeaknesses(),
            'repair_estimate' => $this->estimated_repair_cost,
        ];
    }

    public function getStrengths()
    {
        $strengths = [];
        $conditions = [
            'exterior' => $this->exterior_condition,
            'interior' => $this->interior_condition,
            'engine' => $this->engine_condition,
            'transmission' => $this->transmission_condition,
            'suspension' => $this->suspension_condition,
            'brakes' => $this->brake_condition,
            'tires' => $this->tire_condition,
        ];
        
        foreach ($conditions as $area => $rating) {
            if ($rating && $rating >= 8) {
                $strengths[] = ucfirst($area) . ' in excellent condition';
            }
        }
        
        return $strengths;
    }

    public function getWeaknesses()
    {
        $weaknesses = [];
        $conditions = [
            'exterior' => $this->exterior_condition,
            'interior' => $this->interior_condition,
            'engine' => $this->engine_condition,
            'transmission' => $this->transmission_condition,
            'suspension' => $this->suspension_condition,
            'brakes' => $this->brake_condition,
            'tires' => $this->tire_condition,
        ];
        
        foreach ($conditions as $area => $rating) {
            if ($rating && $rating <= 5) {
                $severity = $rating <= 3 ? 'poor' : 'fair';
                $weaknesses[] = ucfirst($area) . ' in ' . $severity . ' condition';
            }
        }
        
        return $weaknesses;
    }

    public function generateInspectionReport()
    {
        return [
            'inspection_id' => $this->id,
            'car_info' => [
                'brand' => $this->usedCar->brand->name ?? 'Unknown',
                'model' => $this->usedCar->model,
                'year' => $this->usedCar->manufacture_year,
            ],
            'inspection_details' => [
                'type' => $this->inspection_type,
                'date' => $this->inspection_date ? $this->inspection_date->toDateString() : null,
                'inspector' => $this->inspector_name,
            ],
            'condition_summary' => $this->getConditionSummary(),
            'detailed_ratings' => [
                'exterior' => $this->exterior_condition,
                'interior' => $this->interior_condition,
                'engine' => $this->engine_condition,
                'transmission' => $this->transmission_condition,
                'suspension' => $this->suspension_condition,
                'brakes' => $this->brake_condition,
                'tires' => $this->tire_condition,
            ],
            'issues_found' => [
                'exterior' => $this->exterior_issues ?? [],
                'interior' => $this->interior_issues ?? [],
                'mechanical' => $this->mechanical_issues ?? [],
                'electrical' => $this->electrical_issues ?? [],
            ],
            'maintenance_recommendations' => [
                'immediate' => $this->immediate_repairs_needed ?? [],
                'upcoming' => $this->upcoming_maintenance ?? [],
                'estimated_cost' => $this->estimated_repair_cost,
            ],
        ];
    }

    // === STATIC METHODS ===

    public static function getInspectionTypes()
    {
        return [
            'Pre-Purchase' => 'Pre-Purchase Inspection',
            'Dealer' => 'Dealer Inspection',
            'Third-Party' => 'Third-Party Inspection',
            'Self-Assessment' => 'Self Assessment',
        ];
    }

    public static function getConditionOptions()
    {
        return [
            1 => 'Very Poor',
            2 => 'Poor',
            3 => 'Below Average',
            4 => 'Fair',
            5 => 'Average',
            6 => 'Above Average',
            7 => 'Good',
            8 => 'Very Good',
            9 => 'Excellent',
            10 => 'Perfect',
        ];
    }
}