# KCODE Backend & Admin Platform

Laravel 13 + Filament v5 backend powering the **KCODE** Korean skincare storefront API, R479 skin-quiz & routine recommendation engine, Oman COD checkout & loyalty system, Skincare Guide, Blog, AI Chatbot, and Admin Dashboard.

---

## Architecture Overview

The API follows a clean, thin-controller service pattern (as exemplified by `BrandController` + `BrandService`):

```text
routes/api.php
  └─▶ Middleware (SetLang, rate limiters, Sanctum / CheckBlogAuthor)
        └─▶ FormRequest (app/Http/Requests/API/*)
              └─▶ Thin Controller (app/Http/Controllers/API/* + ApiResponse trait)
                    └─▶ Service (app/Services/*)
                          ├─▶ Eloquent Models + Observers (StaticCache invalidation)
                          └─▶ JsonResource (app/Http/Resources/API/*)
```

### Standard Service Response Contract
Services typically return an associative envelope consumed by controllers via `App\Traits\ApiResponse`:

```php
return [
    'status'  => true|false,
    'message' => __('messages....'),
    'data'    => $payload,
    'code'    => 200|4xx, // optional HTTP error code
];
```

---

## Folder Map (`app/` & Root)

| Path | Purpose |
|---|---|
| `app/Http/Controllers/API/` | Storefront REST controllers grouped into `AUHT/`, `Blog/`, and `Genral/` *(note: legacy folder spellings `AUHT` and `Genral` are intentionally kept to avoid breaking route/PSR-4 references)*. |
| `app/Http/Controllers/Admin/` | Admin-specific HTTP endpoints (e.g., `AdminFcmTokenController` for FCM web push). |
| `app/Http/Requests/API/` | Request validation classes (`CART/`, `CHECKOUT/`, `QUIZ/`, `ROUTINES/`, `Blog/`, etc.). |
| `app/Http/Resources/API/` | API response transformers mirroring frontend contracts. |
| `app/Services/` | Domain business logic (`ProductService`, `CartService`, `CheckoutService`, `OrderService`, `BlogService`, `SkincareGuideService`, `LoyaltyService`, `GroqChatService`, etc.). |
| `app/Services/Quiz/` | R479 recommendation submodules (`QuizAnswerResolver`, `QuizDiagnosisService`, `R479DatasetLoader`, `R479ScheduleBuilder`, `R479SupplementSelector`) orchestrated by `R479EngineService` and `QuizService`. |
| `app/Services/Routine/` | Preset routine builders & usage localization (`PresetRoutineService`, `PresetRoutineUsageLocalizer`). |
| `app/Services/Product/` | Search query builder helpers (`ProductSearchBuilder`). |
| `app/Filament/` | Filament v5 admin panel (`AdminPanelProvider`, Resources, Pages, Widgets). Large form/table definitions are split into modular classes under `app/Filament/Resources/*/Schemas/` (e.g., `ProductResource/Schemas/*`, `SkincareGuideArticleResource/Schemas/*`). |
| `app/Helpers/` | Filament Excel import/export, background-remover actions, spreadsheet reader, and image helpers. |
| `app/Models/` & `app/Traits/` | Eloquent models and shared presentation/localization traits (`HasProductLocalization`, `HasProductPresentation`, `HasProductUsagePresentation`, `PreservesPolicyContentMetadata`, `ApiResponse`). |
| `app/Observers/` & `app/Support/` | Automatic cache invalidation observers (`StaticCacheObserver`, model observers) and shared utilities (`StaticCache`, `BilingualText`, `ImageDownloader`, `OrderMailHelper`). |
| `database/seeders/` | Master seeders and data-sync seeders (uses `exicel/kcode_products.json` for catalog sync). |
| `KCODE.postman_collection.json` | Postman API collection & local environment (`KCODE_Local.postman_environment.json`). |

---

## Core Conventions

1. **Bilingual Localization (`ar` / `en`)**:
   - `App\Http\Middleware\SetLang` resolves locale from `Accept-Language`, `lang` header, or `?lang=` query param.
   - Product & guide text helpers live in `App\Support\BilingualText` and `App\Traits\HasProductLocalization`.
2. **Caching (`StaticCache`)**:
   - Read-heavy catalog, settings, quiz questions, and guide endpoints cache via `App\Support\StaticCache`.
   - Model changes in Filament or services flush affected caches through registered observers (`app/Observers/`).
3. **Authentication & Guest Sessions**:
   - Authenticated routes use Laravel Sanctum (`auth:sanctum`).
   - Guest cart, quiz, checkout, and cookie consent endpoints accept an optional `session_id` and merge guest carts automatically on user login/add.
4. **Scheduled Tasks (`routes/console.php`)**:
   - Runs queue worker (`everyMinute`), clears expired password resets/Sanctum tokens, and runs `kcode:check-expired-offers` hourly.

---

## Local Development & Verification

```bash
# Install dependencies & run migrations
composer setup

# Run the full test suite (SQLite in-memory via phpunit.xml)
php artisan test

# Clear caches after config/route changes
php artisan optimize:clear
```

> **Note:** `exicel/` contains `kcode_products.json` required by catalog seeders (`ProductSeeder`, `ConcernSeeder`, `KcodePdpFieldsSeeder`) and performance tests—do not remove it.
