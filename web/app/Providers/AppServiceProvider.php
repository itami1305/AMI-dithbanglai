<?php

namespace App\Providers;

use App\Services\CriticalQuestions;
use App\Services\QuestionBank;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(QuestionBank::class);
        $this->app->singleton(CriticalQuestions::class);
    }

    public function boot(): void
    {
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : explode(',', $proxies));
        }

        // Canonical, sitemap, thẻ OG luôn dùng đúng tên miền chính thức.
        if ($this->app->isProduction()) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme(parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'https');
        }

        $tooMany = fn () => response()->json(['message' => 'Bạn thao tác quá nhanh. Vui lòng thử lại sau ít phút.'], 429);

        RateLimiter::for('quiz-start', fn (Request $request) => [
            Limit::perMinute(config('quiz.limits.start_per_minute'))->by('start-m|'.$request->ip())->response($tooMany),
            Limit::perDay(config('quiz.limits.start_per_day'))->by('start-d|'.$request->ip())->response($tooMany),
        ]);

        RateLimiter::for('quiz', fn (Request $request) => [
            Limit::perMinute(config('quiz.limits.requests_per_session_per_minute'))->by('s|'.$request->session()->getId())->response($tooMany),
            Limit::perMinute(config('quiz.limits.requests_per_ip_per_minute'))->by('m|'.$request->ip())->response($tooMany),
            Limit::perDay(config('quiz.limits.requests_per_ip_per_day'))->by('d|'.$request->ip())->response($tooMany),
        ]);

        // Lỗi 429 của /v1/* được định dạng trong App\Exceptions\ApiException.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(config('api.requests_per_minute'))->by('api|'.$request->ip()));

        RateLimiter::for('lead', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
