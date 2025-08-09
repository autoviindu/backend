<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Define all the indexes we want to create
        $indexDefinitions = [
            'new_cars' => [
                'idx_new_cars_brand_status' => ['brand_id', 'status'],
                'idx_new_cars_body_type_status' => ['body_type_id', 'status'],
                'idx_new_cars_car_type_status' => ['car_type', 'status'],
                'idx_new_cars_year_status' => ['manufacture_year', 'status'],
                'idx_new_cars_popularity_status' => ['popularity_score', 'status'],
                'idx_new_cars_featured_status' => ['is_featured', 'status'],
                'idx_new_cars_upcoming' => ['is_upcoming', 'launch_date', 'status'],
                'idx_new_cars_status_created' => ['status', 'created_at'],
                'idx_new_cars_slug' => ['slug'],
            ],
            'car_variants' => [
                'idx_car_variants_car_active' => ['car_id', 'is_active'],
                'idx_car_variants_price_available' => ['price', 'is_available_in_nepal'],
                'idx_car_variants_powertrain' => ['powertrain_id'],
            ],
            'brands' => [
                'idx_brands_active_name' => ['is_active', 'name'],
            ],
            'body_types' => [
                'idx_body_types_type' => ['type'],
            ],
            'images' => [
                'idx_images_car_type_primary' => ['car_id', 'type', 'is_primary'],
                'idx_images_variant_type' => ['variant_id', 'type'],
            ],
            'powertrains' => [
                'idx_powertrains_fuel_active' => ['fuel_type', 'is_active'],
                'idx_powertrains_engine_category' => ['engine_category'],
            ],
        ];
        
        // Create indexes for each table
        foreach ($indexDefinitions as $tableName => $indexes) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            
            Schema::table($tableName, function (Blueprint $table) use ($indexes, $tableName) {
                foreach ($indexes as $indexName => $columns) {
                    // Check if all columns exist
                    $allColumnsExist = true;
                    foreach ($columns as $column) {
                        if (!Schema::hasColumn($tableName, $column)) {
                            $allColumnsExist = false;
                            break;
                        }
                    }
                    
                    // Create index if all columns exist and index doesn't exist
                    if ($allColumnsExist && !$this->indexExists($tableName, $indexName)) {
                        $table->index($columns, $indexName);
                    }
                }
            });
        }


        // Used Cars table indexes for better performance
        Schema::table('used_cars', function (Blueprint $table) {
            // Composite index for published status filtering (check if published_at exists)
            if (Schema::hasColumn('used_cars', 'published_at')) {
                $table->index(['status', 'published_at'], 'idx_used_cars_status_published');
            } else {
                $table->index(['status', 'created_at'], 'idx_used_cars_status_created');
            }
            
            // Composite index for brand and status
            if (Schema::hasColumn('used_cars', 'brand_id') && Schema::hasColumn('used_cars', 'status')) {
                $table->index(['brand_id', 'status'], 'idx_used_cars_brand_status');
            }
            
            // Composite index for body type and status
            if (Schema::hasColumn('used_cars', 'body_type_id') && Schema::hasColumn('used_cars', 'status')) {
                $table->index(['body_type_id', 'status'], 'idx_used_cars_body_type_status');
            }
            
            // Composite index for price range filtering
            if (Schema::hasColumn('used_cars', 'asking_price') && Schema::hasColumn('used_cars', 'status')) {
                $table->index(['asking_price', 'status'], 'idx_used_cars_price_status');
            }
            
            // Index for year filtering
            if (Schema::hasColumn('used_cars', 'manufacture_year') && Schema::hasColumn('used_cars', 'status')) {
                $table->index(['manufacture_year', 'status'], 'idx_used_cars_year_status');
            }
            
            // Index for fuel type filtering
            if (Schema::hasColumn('used_cars', 'fuel_type') && Schema::hasColumn('used_cars', 'status')) {
                $table->index(['fuel_type', 'status'], 'idx_used_cars_fuel_status');
            }
            
            // Index for transmission filtering
            if (Schema::hasColumn('used_cars', 'transmission_type') && Schema::hasColumn('used_cars', 'status')) {
                $table->index(['transmission_type', 'status'], 'idx_used_cars_transmission_status');
            }
            
            // Index for province filtering
            if (Schema::hasColumn('used_cars', 'registration_province') && Schema::hasColumn('used_cars', 'status')) {
                $table->index(['registration_province', 'status'], 'idx_used_cars_province_status');
            }
            
            // Index for featured cars
            if (Schema::hasColumn('used_cars', 'is_featured') && Schema::hasColumn('used_cars', 'status')) {
                $table->index(['is_featured', 'status'], 'idx_used_cars_featured_status');
            }
            
            // Index for view count (if column exists)
            if (Schema::hasColumn('used_cars', 'view_count')) {
                $table->index('view_count', 'idx_used_cars_view_count');
            }
            
            // Index for slug-based lookups
            if (Schema::hasColumn('used_cars', 'slug')) {
                $table->index('slug', 'idx_used_cars_slug');
            }
        });

        // Handle special cases for optional tables
        if (Schema::hasTable('categories')) {
            Schema::table('categories', function (Blueprint $table) {
                if (!$this->indexExists('categories', 'idx_categories_active_slug') &&
                    Schema::hasColumn('categories', 'is_active') &&
                    Schema::hasColumn('categories', 'slug')) {
                    $table->index(['is_active', 'slug'], 'idx_categories_active_slug');
                }
            });
        }
        
        if (Schema::hasTable('hero_sections')) {
            Schema::table('hero_sections', function (Blueprint $table) {
                if (!$this->indexExists('hero_sections', 'idx_hero_sections_active_order') &&
                    Schema::hasColumn('hero_sections', 'is_active') &&
                    Schema::hasColumn('hero_sections', 'display_order')) {
                    $table->index(['is_active', 'display_order'], 'idx_hero_sections_active_order');
                }
            });
        }
        
        if (Schema::hasTable('used_car_media')) {
            Schema::table('used_car_media', function (Blueprint $table) {
                if (!$this->indexExists('used_car_media', 'idx_used_car_media_car_type_order') &&
                    Schema::hasColumn('used_car_media', 'used_car_id') &&
                    Schema::hasColumn('used_car_media', 'media_type') &&
                    Schema::hasColumn('used_car_media', 'sort_order')) {
                    $table->index(['used_car_id', 'media_type', 'sort_order'], 'idx_used_car_media_car_type_order');
                }
            });
        }

    }
    
    /**
     * Check if an index exists on a table
     */
    private function indexExists(string $table, string $indexName): bool
    {
        try {
            $indexes = \DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = '{$indexName}'");
            return count($indexes) > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop indexes in reverse order
        
        if (Schema::hasTable('used_car_media')) {
            Schema::table('used_car_media', function (Blueprint $table) {
                $table->dropIndex('idx_used_car_media_car_type_order');
            });
        }

        if (Schema::hasTable('hero_sections')) {
            Schema::table('hero_sections', function (Blueprint $table) {
                $table->dropIndex('idx_hero_sections_active_order');
            });
        }

        if (Schema::hasTable('categories')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropIndex('idx_categories_active_slug');
            });
        }

        Schema::table('powertrains', function (Blueprint $table) {
            $table->dropIndex('idx_powertrains_fuel_active');
            $table->dropIndex('idx_powertrains_engine_category');
        });

        Schema::table('images', function (Blueprint $table) {
            $table->dropIndex('idx_images_car_type_primary');
            $table->dropIndex('idx_images_variant_type');
        });

        Schema::table('body_types', function (Blueprint $table) {
            $table->dropIndex('idx_body_types_type');
        });

        Schema::table('brands', function (Blueprint $table) {
            $table->dropIndex('idx_brands_active_name');
        });

        Schema::table('used_cars', function (Blueprint $table) {
            // Drop indexes that may exist
            $indexesToDrop = [
                'idx_used_cars_status_published',
                'idx_used_cars_status_created',
                'idx_used_cars_brand_status',
                'idx_used_cars_body_type_status',
                'idx_used_cars_price_status',
                'idx_used_cars_year_status',
                'idx_used_cars_fuel_status',
                'idx_used_cars_transmission_status',
                'idx_used_cars_province_status',
                'idx_used_cars_featured_status',
                'idx_used_cars_view_count',
                'idx_used_cars_slug'
            ];
            
            foreach ($indexesToDrop as $index) {
                try {
                    $table->dropIndex($index);
                } catch (\Exception $e) {
                    // Index might not exist, continue
                }
            }
        });

        Schema::table('car_variants', function (Blueprint $table) {
            $table->dropIndex('idx_car_variants_car_active');
            $table->dropIndex('idx_car_variants_price_available');
            $table->dropIndex('idx_car_variants_powertrain');
        });

        // Drop all created indexes
        $allIndexes = [
            'new_cars' => [
                'idx_new_cars_brand_status',
                'idx_new_cars_body_type_status', 
                'idx_new_cars_car_type_status',
                'idx_new_cars_year_status',
                'idx_new_cars_popularity_status',
                'idx_new_cars_featured_status',
                'idx_new_cars_upcoming',
                'idx_new_cars_status_created',
                'idx_new_cars_slug',
            ],
            'car_variants' => [
                'idx_car_variants_car_active',
                'idx_car_variants_price_available',
                'idx_car_variants_powertrain',
            ],
            'brands' => ['idx_brands_active_name'],
            'body_types' => ['idx_body_types_type'],
            'images' => [
                'idx_images_car_type_primary',
                'idx_images_variant_type',
            ],
            'powertrains' => [
                'idx_powertrains_fuel_active',
                'idx_powertrains_engine_category',
            ],
            'categories' => ['idx_categories_active_slug'],
            'hero_sections' => ['idx_hero_sections_active_order'],
            'used_car_media' => ['idx_used_car_media_car_type_order'],
        ];
        
        foreach ($allIndexes as $tableName => $indexes) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            
            Schema::table($tableName, function (Blueprint $table) use ($indexes) {
                foreach ($indexes as $indexName) {
                    try {
                        $table->dropIndex($indexName);
                    } catch (\Exception $e) {
                        // Index might not exist, continue
                    }
                }
            });
        }
    }
};