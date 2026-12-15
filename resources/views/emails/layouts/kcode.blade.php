<!DOCTYPE html>
<html lang="{{ $lang ?? 'ar' }}" dir="{{ ($isRtl ?? true) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'KCODE')</title>
    <style>
        body {
            background-color: #F5F2ED;
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            margin: 0;
            padding: 0;
            direction: {{ ($isRtl ?? true) ? 'rtl' : 'ltr' }};
            text-align: {{ ($isRtl ?? true) ? 'right' : 'left' }};
            -webkit-font-smoothing: antialiased;
        }
        .email-wrapper {
            width: 100%;
            padding: 36px 14px;
            background-color: #F5F2ED;
            box-sizing: border-box;
        }
        .email-container {
            max-width: 580px;
            margin: 0 auto;
            background-color: #FBFAF7;
            border: 1px solid #EDE8E4;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(46, 22, 51, 0.05);
        }
        .email-header {
            padding: 28px 24px 18px 24px;
            text-align: center;
            background-color: #FBFAF7;
            border-bottom: 1px solid #EDE8E4;
        }
        .logo-text {
            font-size: 26px;
            font-weight: 800;
            letter-spacing: 3px;
            color: #2E1633;
            text-decoration: none;
            display: inline-block;
        }
        .logo-dot {
            color: #93254E;
        }
        .email-body {
            padding: 30px 28px;
            color: #2E1633;
        }
        .badge {
            display: inline-block;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            color: #93254E;
            background-color: #FDF4F7;
            border: 1px solid #FBCFE8;
            border-radius: 9999px;
            margin-bottom: 16px;
        }
        h1 {
            font-size: 21px;
            font-weight: 700;
            margin: 0 0 12px 0;
            color: #2E1633;
            line-height: 1.4;
        }
        .lead {
            font-size: 15px;
            line-height: 1.7;
            color: #5F565C;
            margin: 0 0 22px 0;
        }
        .card-box {
            background-color: #FFFFFF;
            border: 1px solid #EDE8E4;
            border-radius: 14px;
            padding: 18px 20px;
            margin-bottom: 18px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        .meta-table td {
            padding: 7px 0;
            color: #2E1633;
            border-bottom: 1px solid #F3EFEC;
        }
        .meta-table tr:last-child td {
            border-bottom: none;
        }
        .meta-label {
            color: #7A6F75;
        }
        .meta-value {
            font-weight: 600;
            text-align: {{ ($isRtl ?? true) ? 'left' : 'right' }};
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        .items-table th {
            padding: 8px 4px;
            border-bottom: 2px solid #EDE8E4;
            color: #7A6F75;
            font-size: 12px;
            font-weight: 600;
            text-align: {{ ($isRtl ?? true) ? 'right' : 'left' }};
        }
        .items-table td {
            padding: 10px 4px;
            border-bottom: 1px solid #F3EFEC;
            color: #2E1633;
        }
        .total-row td {
            border-bottom: none;
            padding-top: 12px;
            font-size: 16px;
            font-weight: 700;
            color: #93254E;
        }
        .email-footer {
            padding: 22px 26px 26px 26px;
            text-align: center;
            background-color: #FBFAF7;
            border-top: 1px solid #EDE8E4;
            font-size: 12px;
            color: #85787F;
            line-height: 1.6;
        }
        .footer-links a {
            color: #93254E;
            text-decoration: none;
            margin: 0 8px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <div class="email-container">
            <div class="email-header">
                <a href="{{ config('app.url', 'https://kcodeskin.com') }}" class="logo-text">
                    KCODE<span class="logo-dot">.</span>
                </a>
            </div>

            <div class="email-body">
                @yield('content')
            </div>

            <div class="email-footer">
                <p style="margin: 0 0 10px 0;">
                    @if(($lang ?? 'ar') === 'en')
                        Thank you for choosing <strong>KCODE</strong> Curated Korean Skincare.
                    @else
                        شكراً لاختيارك متجر <strong>KCODE</strong> للعناية بالبشرة الكورية.
                    @endif
                </p>
                <div class="footer-links">
                    <a href="{{ config('app.url', 'https://kcodeskin.com') }}">
                        {{ ($lang ?? 'ar') === 'en' ? 'Visit Store' : 'زيارة المتجر' }}
                    </a> &bull;
                    <a href="{{ config('app.url', 'https://kcodeskin.com') }}/privacy-policy">
                        {{ ($lang ?? 'ar') === 'en' ? 'Privacy Policy' : 'سياسة الخصوصية' }}
                    </a>
                </div>
                <p style="margin: 12px 0 0 0; color: #A89FA4; font-size: 11px;">
                    &copy; {{ date('Y') }} KCODE Skincare.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
