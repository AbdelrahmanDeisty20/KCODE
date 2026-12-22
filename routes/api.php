<?php

use App\Http\Controllers\API\AUHT\AuthController;
use App\Http\Controllers\API\AUHT\ForgetPasswordController;
use App\Http\Controllers\API\Blog\BlogCategoryController;
use App\Http\Controllers\API\Blog\BlogController;
use App\Http\Controllers\API\Blog\BlogTagController;
use App\Http\Controllers\API\Genral\AddressController;
use App\Http\Controllers\API\Genral\BrandController;
use App\Http\Controllers\API\Genral\CartController;
use App\Http\Controllers\API\Genral\CategoryController;
use App\Http\Controllers\API\Genral\ChatbotController;
use App\Http\Controllers\API\Genral\CheckoutController;
use App\Http\Controllers\API\Genral\ConcernController;
use App\Http\Controllers\API\Genral\CareGuideController;
use App\Http\Controllers\API\Genral\ContactController;
use App\Http\Controllers\API\Genral\CookieConsentController;
use App\Http\Controllers\API\Genral\CouponController;
use App\Http\Controllers\API\Genral\FaqController;
use App\Http\Controllers\API\Genral\FavouriteController;
use App\Http\Controllers\API\Genral\IngredientController;
use App\Http\Controllers\API\Genral\LocationController;
use App\Http\Controllers\API\Genral\LoyaltyController;
use App\Http\Controllers\API\Genral\NewsletterController;
use App\Http\Controllers\API\Genral\OfferController;
use App\Http\Controllers\API\Genral\OrderController;
use App\Http\Controllers\API\Genral\PageController;
use App\Http\Controllers\API\Genral\PolicyController;
use App\Http\Controllers\API\Genral\ProductController;
use App\Http\Controllers\API\Genral\ProductSelectionCriteriaController;
use App\Http\Controllers\API\Genral\QuizController;
use App\Http\Controllers\API\Genral\ReviewController;
use App\Http\Controllers\API\Genral\RoutineController;
use App\Http\Controllers\API\Genral\RoutineGoalController;
use App\Http\Controllers\API\Genral\SettingController;
use App\Http\Controllers\API\Genral\SkincareGuideController;
use App\Http\Controllers\API\Genral\SkinController;
use App\Http\Middleware\CheckBlogAuthor;
use App\Http\Middleware\SetLang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware([SetLang::class, 'throttle:api-general'])->group(function () {
    Route::controller(AuthController::class)->group(function () {
        Route::middleware('throttle:api-auth')->group(function () {
            Route::post('/register', 'register');
            Route::post('/verify-otp', 'verifyOtp');
            Route::post('/resend-otp', 'resendOtp');
            Route::post('/send-activation-otp', 'sendActivationOtp');
            Route::post('/login', 'login');
        });
        Route::get('redirect/{provider}', 'redirectToProvider');
        Route::get('callback/{provider}', 'handleProviderCallback');
        Route::middleware(['auth:sanctum'])->group(function () {
            Route::get('/profile', 'profile');
            Route::post('/update-profile', 'updateProfile');
            Route::get('/profile/quote', 'getQuote');
            Route::post('/profile/quote', 'updateQuote');
            Route::post('/logout', 'logout');
            Route::post('/logout-all-devices', 'logoutAllDevice');
        });
    });
    Route::controller(ForgetPasswordController::class)->middleware('throttle:api-auth')->group(function () {
        Route::post('/forget-password', 'SendEmail');
        Route::post('/forget-password/verify-otp', 'VerifyOtp');
        Route::post('/forget-password/reset', 'ResetPassword');
        Route::post('/forget-password/resend-otp', 'resendOtp');
    });
    Route::post('/refresh-token', [AuthController::class, 'refresh'])->middleware('throttle:api-auth');

    // Brands Routes
    Route::controller(BrandController::class)->group(function () {
        Route::get('/brands', 'index');
        Route::get('/brands/{id}', 'show');
    });

    // Ingredients Routes
    Route::controller(IngredientController::class)->group(function () {
        Route::get('/ingredients', 'index');
        Route::get('/ingredients/{id}', 'show');
    });

    // Categories Routes
    Route::controller(CategoryController::class)->group(function () {
        Route::get('/categories', 'index');
        Route::get('/category/{id}', 'show');
    });
    // Skins Routes
    Route::controller(SkinController::class)->group(function () {
        Route::get('/skin-types', 'SkinTypes');
        Route::get('/skin-types/recommendations', 'recommendations');
        Route::get('/skin-type/{id}', 'show');
    });
    // Sub Categories Routes
    Route::controller(CategoryController::class)->group(function () {
        Route::get('/sub-categories', 'sub_categories');
    });
    Route::controller(ProductController::class)->group(function () {
        Route::get('/products', 'index');
        Route::get('/products/filter', 'filter');
        Route::get('/products/price-ranges', 'priceRanges');
        Route::get('/products/best-sellers', 'bestSellers');
        Route::get('/products/by-skin-type/{skin_type_id}', 'bySkinType');
        Route::get('/products/by-goal/{goal_id}', 'byGoal');
        Route::get('/products/search', 'search');
        Route::get('/products/{id}/alternatives', 'alternatives');
        Route::get('/products/{id}', 'show');
    });
    // Routine goals
    Route::controller(RoutineGoalController::class)->group(function () {
        Route::get('goals', 'index');
    });
    // Concerns Routes
    Route::controller(ConcernController::class)->group(function () {
        Route::get('/concerns', 'index');
        Route::get('/concerns/chosen', 'chosen');
        Route::get('/concerns/{id}', 'show');
    });
    // Offers Routes
    Route::controller(OfferController::class)->group(function () {
        Route::get('/offers', 'index');
    });

    // Quiz Routes
    Route::controller(QuizController::class)->group(function () {
        Route::get('/quiz/questions', 'getQuestions');
        Route::post('/quiz/submit-answers', 'evaluate')->middleware('throttle:api-sensitive');
    });

    // Routine Routes
    Route::controller(RoutineController::class)->group(function () {
        Route::get('/preset-routines', 'getPresetRoutines');
        Route::post('/preset-routines/generate', 'generatePresetRoutines')->middleware('auth:sanctum');
        Route::get('/preset-routines/{id}', 'getPresetRoutineDetails');

        // Men Simple Routines Endpoints
        Route::get('/men-preset-routines', 'getMenPresetRoutines');
        Route::post('/men-preset-routines/generate', 'generateMenPresetRoutines')->middleware('auth:sanctum');
        Route::get('/men-preset-routines/{id}', 'getPresetRoutineDetails');
        Route::get('/routine', 'getRoutine')->middleware('auth:sanctum');
        Route::get('/routine/suggested', 'getSuggestedRoutine')->middleware('auth:sanctum');
        Route::post('/routine/confirm', 'saveFinalRoutine')->middleware('auth:sanctum');
        Route::post('/routine/select-alternative', 'selectAlternative')->middleware('auth:sanctum');
        Route::post('/routine/remove-product', 'removeProduct')->middleware('auth:sanctum');
        Route::delete('/routine/remove-product', 'removeProduct')->middleware('auth:sanctum');
        Route::delete('/routine', 'deleteRoutine')->middleware('auth:sanctum');
        Route::post('/routine/delete', 'deleteRoutine')->middleware('auth:sanctum');
    });
    Route::controller(ContactController::class)->group(function () {
        Route::get('/contact/info', 'info');
        Route::post('/contact', 'store')->middleware('throttle:api-sensitive');
        Route::get('/contacts', 'index');
    });
    // Loyalty Routes
    Route::controller(LoyaltyController::class)->group(function () {
        Route::get('/loyalty/profile', 'getLoyaltyProfile')->middleware('auth:sanctum');
        Route::get('/loyalty/levels', 'getLoyaltyLevels');
    });

    // Cart Routes (متاحة للضيف بـ session_id أو للمستخدم بالتوكن)
    Route::controller(CartController::class)->group(function () {
        Route::get('/cart', 'getCart');
        Route::post('/cart/add', 'addSingle');
        Route::post('/cart/add-bulk', 'addBulk');
        Route::post('/cart/update-quantity', 'updateQuantity');
        Route::post('/cart/remove-item', 'removeItem');
        Route::delete('/cart/remove-item', 'removeItem');
        Route::delete('/cart/clear', 'clearCart');
    });

    // Newsletter Routes
    Route::controller(NewsletterController::class)->group(function () {
        Route::post('/newsletter/subscribe', 'subscribe')->middleware('throttle:api-sensitive');
    });

    // Page Routes
    Route::controller(PageController::class)->group(function () {
        Route::get('/pages/about', 'getAboutUs');
        Route::get('/pages/{type}', 'getPageByType');
    });

    // Setting & Philosophy & Assurances Routes
    Route::controller(SettingController::class)->group(function () {
        Route::get('/assurances', 'getAssurances');
        Route::get('/settings/assurances', 'getAssurances');
        Route::get('/settings/philosophy', 'getPhilosophy');
        Route::get('/settings', 'index');
    });

    // Coupon & Announcement Banner Routes
    Route::controller(CouponController::class)->group(function () {
        Route::post('/coupons/apply', 'applyCoupon')->middleware('throttle:api-sensitive');
        Route::get('/coupons/general', 'getGeneralCoupon');
        Route::get('/banner/announcement', 'getAnnouncementBanner');
        Route::get('/my-coupons', 'getMyCoupuns')->middleware('auth:sanctum');
    });

    // FAQ & Policy Routes
    Route::controller(FaqController::class)->group(function () {
        Route::get('/faqs', 'getFaqs');
    });
    
    Route::controller(PolicyController::class)->group(function () {
        Route::get('/policies/shipping', 'getShippingPolicy');
        Route::get('/policies/return', 'getReturnPolicy');
        Route::get('/policies/terms', 'getTermsOfUse');
        Route::get('/policies/privacy', 'getPrivacyPolicy');
        Route::get('/policies/cookies', 'getCookiePolicy');
        Route::get('/policies/coupons', 'getCouponPolicy');
        Route::get('/policies/points-program', 'getPointsProgramPolicy');
    });

    // Cookie Consent Routes
    Route::controller(CookieConsentController::class)->group(function () {
        Route::get('/cookie-consent', 'show');
        Route::post('/cookie-consent', 'store')->middleware('throttle:api-sensitive');
        Route::delete('/cookie-consent', 'destroy');
    });

    // Location Routes
    Route::controller(LocationController::class)->group(function () {
        Route::get('/countries', 'getCountries');
        Route::get('/countries/{countryId}/states', 'getStates');
        Route::get('/oman/states', 'getOmanStates');
        Route::get('/states/{stateId}/cities', 'getCities');
        Route::get('/shipping', 'getShippingFees');
    });

    // Checkout (التسجيل اختياري - الضيف يبعت session_id)
    Route::controller(CheckoutController::class)->group(function () {
        Route::post('/checkout', 'checkout')->middleware('throttle:api-sensitive');
    });

    // AI Chatbot Routes
    Route::controller(ChatbotController::class)->group(function () {
        Route::post('/chatbot/chat', 'chat')->middleware('throttle:api-sensitive');
        Route::get('/chatbot/suggestions', 'suggestions');
        Route::get('/chatbot/history', 'history')->middleware('auth:sanctum');
        Route::delete('/chatbot/history', 'clearHistory')->middleware('auth:sanctum');
    });

    // FCM Token & Public Notifications Routes
    Route::post('/fcm-token', [\App\Http\Controllers\API\Genral\FcmTokenController::class, 'storeGuestToken']);
    Route::get('/notifications/general', [\App\Http\Controllers\API\Genral\AppNotificationController::class, 'publicGeneral']);
    Route::post('/notifications/general/read-all', [\App\Http\Controllers\API\Genral\AppNotificationController::class, 'markAllGeneralAsRead']);
    Route::post('/notifications/general/{id}/read', [\App\Http\Controllers\API\Genral\AppNotificationController::class, 'markGeneralAsRead']);
    Route::delete('/notifications/general/clear-all', [\App\Http\Controllers\API\Genral\AppNotificationController::class, 'clearAllGeneral']);
    Route::delete('/notifications/general/{id}', [\App\Http\Controllers\API\Genral\AppNotificationController::class, 'destroyGeneral']);
    
    // Favorites & Reviews & Notifications Routes (Protected)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/user/fcm-token', [\App\Http\Controllers\API\Genral\FcmTokenController::class, 'storeUserToken']);

        // App Notifications
        Route::controller(\App\Http\Controllers\API\Genral\AppNotificationController::class)->group(function () {
            Route::get('/user/notifications', 'index');
            Route::post('/user/notifications/read-all', 'markAllAsRead');
            Route::post('/user/notifications/{id}/read', 'markAsRead');
            Route::delete('/user/notifications/clear-all', 'clearAll');
            Route::delete('/user/notifications/{id}', 'destroy');
        });

        Route::controller(FavouriteController::class)->group(function () {
            Route::get('/favorites', 'index');
            Route::post('/favorites/{product_id}', 'add');
            Route::delete('/favorites/{product_id}', 'remove');
        });

        Route::controller(ReviewController::class)->group(function () {
            Route::get('/my-reviews', 'myReviews');
            Route::post('/reviews/add', 'store');
            Route::post('/reviews/website', 'storeWebsiteReview');
            Route::put('/reviews/{id}', 'update');
            Route::delete('/reviews/{id}', 'destroy');
        });

        Route::controller(AddressController::class)->group(function () {
            Route::get('/addresses', 'index');
            Route::post('/addresses', 'store');
            Route::put('/addresses/{id}', 'update');
            Route::delete('/addresses/{id}', 'destroy');
            Route::patch('/addresses/{id}/default', 'setDefault');
        });

        Route::controller(OrderController::class)->group(function () {
            Route::get('/orders', 'index');
            Route::get('/orders/{id}', 'show');
            Route::delete('/orders/{id}', 'destroy');
        });

        // Protected Blog Management Routes (Requires user type = blog_authors)
        Route::middleware([CheckBlogAuthor::class])->group(function () {
            Route::controller(BlogController::class)->group(function () {
                Route::get('/blogs/my-blogs', 'myBlogs');
                Route::post('/blogs', 'store');
                Route::post('/blogs/{id}', 'update');
                Route::delete('/blogs/{id}', 'destroy');
                Route::post('/blogs/{id}/publish', 'publish');
                Route::post('/blogs/{id}/draft', 'draft');
                Route::post('/blogs/{id}/upload-featured-image', 'uploadFeaturedImage');
                Route::post('/blogs/{id}/seo', 'manageSeo');
            });

            Route::controller(BlogCategoryController::class)->group(function () {
                Route::post('/blog-categories', 'store');
                Route::post('/blog-categories/{id}/update', 'update');
                Route::delete('/blog-categories/{id}', 'destroy');
            });

            Route::controller(BlogTagController::class)->group(function () {
                Route::post('/blog-tags', 'store');
                Route::post('/blog-tags/{id}/update', 'update');
                Route::delete('/blog-tags/{id}', 'destroy');
            });
        });
    });
    Route::controller(ReviewController::class)->group(function () {
        Route::get('/reviews/general', 'genralReview');
    });

    // Care Guide Routes (دليل العناية - نافذة التعريف المختصرة)
    Route::controller(CareGuideController::class)->group(function () {
        Route::get('/care-guide', 'index');
    });

    // Skincare Guide Articles Routes (دليل العناية والمقالات التعليمية الكاملة)
    Route::controller(SkincareGuideController::class)->prefix('skincare-guide')->group(function () {
        Route::get('/', 'index');
        Route::get('/search', 'search');
        Route::get('/{slug}', 'show');
    });

    // Product Selection Criteria Routes (كيف نراجع ونختار المنتجات)
    Route::controller(ProductSelectionCriteriaController::class)->group(function () {
        Route::get('/product-selection-criteria', 'index');
    });

    // Public Blog Routes
    Route::controller(BlogController::class)->group(function () {
        Route::get('/blogs', 'index');
        Route::get('/blogs/featured', 'featured');
        Route::get('/blogs/popular', 'popular');
        Route::get('/blogs/search', 'search');
        Route::get('/blogs/{slug}', 'show');
    });

    Route::controller(BlogCategoryController::class)->group(function () {
        Route::get('/blog-categories', 'index');
        Route::get('/blog-categories/{slug}/blogs', 'blogs');
    });

    Route::controller(BlogTagController::class)->group(function () {
        Route::get('/blog-tags', 'index');
        Route::get('/blog-tags/{slug}/blogs', 'blogs');
    });

    // Sitemap & Robots.txt Routes
    Route::get('/sitemap.xml', function (\App\Services\SitemapService $sitemapService) {
        return $sitemapService->generateSitemap();
    });
    Route::get('/robots.txt', function (\App\Services\SitemapService $sitemapService) {
        return $sitemapService->generateRobots();
    });
});
