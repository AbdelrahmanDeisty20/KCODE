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

        self::purgeSpamAndDummyReviews();

        // 5. Seed canonical bilingual Oman testimonials (replaces legacy Saudi mock reviews)
        $this->call(CustomerTestimonialsSeeder::class);
    }

    /**
     * Remove dummy accounts and repeated-character/test spam reviews (safe to call from any testimonial seeder).
     */
    public static function purgeSpamAndDummyReviews(): void
    {
        // Remove any test comments or gibberish across all reviews
        Review::where(function ($q) {
            $q->whereIn('comment', ['35t45t53tt', 'فففففففف', 'Good', 'test', 'تجربة', 'يييييييييييي'])
              ->orWhere('comment', 'like', '%35t45t53tt%')
              ->orWhere('comment', 'like', '%فففف%')
              ->orWhere('comment', 'like', '%يييي%');
        })->delete();

        // Catch single-character repetition spam (e.g. يييييييييييي, ffffffff, aaaaa) or blank comments
        Review::chunkById(200, function ($reviews): void {
            foreach ($reviews as $review) {
                $comment = trim((string) $review->comment);
                if ($comment === '' || preg_match('/^(.)\1{4,}$/u', $comment) === 1) {
                    $review->delete();
                }
            }
        });

        // Remove legacy dummy test users (including spaced variants like 'S aeed') and their reviews
        $dummyUsers = User::whereIn('email', ['user1@example.com', 'user2@example.com', 'user3@example.com'])
            ->orWhereIn('name', ['John Doe', 'Saeed', 'S aeed', 'فريق KCODE', 'Abdelrahman Eldeisty Hamed'])
            ->orWhereRaw("LOWER(REPLACE(COALESCE(name, ''), ' ', '')) = ?", ['saeed'])
            ->get();

        foreach ($dummyUsers as $du) {
            Review::where('user_id', $du->id)->delete();
            if ($du->type !== 'blog_author' && !\App\Models\Order::where('user_id', $du->id)->exists()) {
                $du->delete();
            }
        }

        // Remove any general reviews that have legacy placeholder or Saudi-specific store copy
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
    }
}
