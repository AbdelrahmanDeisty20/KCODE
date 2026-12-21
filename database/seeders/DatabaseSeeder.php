<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Clear all image folders so fresh images are downloaded
        $this->command->info('🗑️  Clearing old image folders...');
        $imageDirs = [
            'categories',
            'sub_categories',
            'products',
            'skin_types',
            'concerns',
            'routine-goals',
            'pages',
            'product_images',
            'blogs',
            'blogs/categories',
            'skincare-guide',
            'skincare-guide/covers',
        ];

        foreach ($imageDirs as $dir) {
            $path = storage_path('app/public/' . $dir);
            if (File::exists($path)) {
                File::deleteDirectory($path);
                File::makeDirectory($path, 0755, true, true);
                $this->command->line("  Cleared: storage/app/public/{$dir}/");
            }
        }
        $this->command->info('✅ Image folders cleared.' . PHP_EOL);

        $this->call([
            SkinTypeSeeder::class,
            BrandSeeder::class,
            CategorySeeder::class,
            ConcernSeeder::class,
            RoutineGoalSeeder::class,
            ProductSeeder::class,
            QuizQuestionSeeder::class,
            ReviewSeeder::class,
            OfferSeeder::class,
            LoyaltyLevelsSeeder::class,
            FaqSeeder::class,
            ShippingPolicySeeder::class,
            ReturnPolicySeeder::class,
            TermsOfUseSeeder::class,
            PrivacyPolicySeeder::class,
            CookiePolicySeeder::class,
            CouponPolicySeeder::class,
            PointsProgramPolicySeeder::class,
            LocationSeeder::class,
            CityShippingFeeSeeder::class,
            SettingSeeder::class,
            PageSeeder::class,
            CouponSeeder::class,
            BlogAuthorSeeder::class,
            BlogSeeder::class,
            ChatbotSuggestionSeeder::class,
            RolesAndPermissionsSeeder::class,
            ProductSelectionCriteriaSeeder::class,
            PresetRoutineSeeder::class,
            MenPresetRoutineSeeder::class,
            KcodePdpFieldsSeeder::class,
            SeedMissingR479ProductsSeeder::class,
            SyncAllR479ProductsSeeder::class,
            BackfillEnglishProductPdpSeeder::class,
            FixDec07DatabaseStateSeeder::class,
            ImportApprovedEnglishPackSeeder::class,
            CustomerTestimonialsSeeder::class,
            SyncOmanCorePagesAndPoliciesSeeder::class,
            CareGuideSeeder::class,
            SyncSkincareGuideSeeder::class,
        ]);

        // User::factory(10)->create();

        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt('password'),
                'image' => 'default.png',
            ]
        );
    }
}
// php artisan db:seed --class=BlogSeeder