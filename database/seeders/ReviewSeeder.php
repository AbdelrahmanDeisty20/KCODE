<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Remove all test reviews on specific products (KC0107, KC0122, KC0137)
        $testSkus = ['KC0107', 'KC0122', 'KC0137'];
        $testProductIds = Product::whereIn('sku', $testSkus)->pluck('id');
        if ($testProductIds->isNotEmpty()) {
            Review::whereIn('product_id', $testProductIds)->delete();
        }

        // 2. Remove any test comments or gibberish across all reviews
        Review::where(function ($q) {
            $q->whereIn('comment', ['35t45t53tt', 'فففففففف', 'Good', 'test', 'تجربة'])
              ->orWhere('comment', 'like', '%35t45t53tt%')
              ->orWhere('comment', 'like', '%فففف%');
        })->delete();

        // 3. Remove legacy dummy test users and their reviews
        $dummyUsers = User::whereIn('email', ['user1@example.com', 'user2@example.com', 'user3@example.com'])
            ->orWhereIn('name', ['John Doe', 'Saeed', 'فريق KCODE', 'Abdelrahman Eldeisty Hamed'])
            ->get();

        if ($dummyUsers->isNotEmpty()) {
            Review::whereIn('user_id', $dummyUsers->pluck('id'))->delete();
            User::whereIn('email', ['user1@example.com', 'user2@example.com', 'user3@example.com'])->delete();
        }

        // 4. Remove any general reviews that have legacy placeholder or Saudi-specific store copy
        $legacySaudiEmails = [
            'noura.aldossary@kcodeskin.com',
            'reem.alqahtani@kcodeskin.com',
            'shahad.alharbi@kcodeskin.com',
            'mona.alsaeed@kcodeskin.com',
        ];
        $legacySaudiUserIds = User::whereIn('email', $legacySaudiEmails)->pluck('id');
        if ($legacySaudiUserIds->isNotEmpty()) {
            Review::whereNull('product_id')->whereIn('user_id', $legacySaudiUserIds)->delete();
        }

        Review::whereNull('product_id')->where(function ($q) {
            $q->where('comment', 'like', '%Highly recommended%')
              ->orWhere('comment', 'like', '%موقع ممتاز وسرعة في التوصيل%')
              ->orWhere('comment', 'like', '%في السعودية%');
        })->delete();

        // 5. Seed canonical bilingual Oman testimonials (replaces legacy Saudi mock reviews)
        $this->call(CustomerTestimonialsSeeder::class);
    }
}
