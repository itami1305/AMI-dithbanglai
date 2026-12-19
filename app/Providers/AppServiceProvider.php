<?php

namespace App\Providers;

use App\Models\Lead;
use App\Models\SiteSetting;
use App\Services\App\TrainingRules;
use App\Services\CriticalQuestions;
use App\Services\QuestionBank;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(QuestionBank::class);
        $this->app->bind(CriticalQuestions::class);
        $this->app->scoped(TrainingRules::class);
    }

    public function boot(): void
    {
        // Admin và /giao-vien dùng chung một mẫu; trang công khai (Tailwind) tự chỉ định mẫu khi gọi links().
        Paginator::defaultView('admin.partials.pagination');

        view()->composer('*', function ($view): void {
            if (request()->is('admin*') || request()->is('v1/*') || request()->attributes->get('site_settings_loaded')) {
                return;
            }
            request()->attributes->set('site_settings_loaded', true);
            if (! Schema::hasTable('site_settings')) {
                return;
            }

            foreach (SiteSetting::query()->get(['key', 'value']) as $setting) {
                if (in_array($setting->key, ['name', 'title', 'description', 'hotline', 'email', 'website', 'address', 'hours', 'lead_interests', 'zalo', 'hero_image', 'intro_image', 'intro_background', 'header_logo', 'footer_logo'], true)) {
                    config()->set('site.'.$setting->key, $setting->value);
                }
            }
        });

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

        RateLimiter::for('app', fn (Request $request) => Limit::perMinute(180)->by('app|'.($request->user('sanctum')?->id ?? $request->ip())));
        RateLimiter::for('app-logs', fn (Request $request) => Limit::perMinute(20)->by('app-logs|'.$request->ip()));
        // Giới hạn dò mật khẩu theo số điện thoại và theo IP.
        RateLimiter::for('app-login', fn (Request $request) => [
            Limit::perMinute(5)->by('app-login|'.Lead::normalizePhone((string) $request->string('phone')).'|'.$request->ip()),
            Limit::perMinute(30)->by('app-login-ip|'.$request->ip()),
        ]);

        RateLimiter::for('app-delete', fn (Request $request) => Limit::perMinute(5)->by('app-delete|'.$request->user('sanctum')?->id));

        // Khách trên app: cùng mức với trang thi thử để bộ câu hỏi không bị chép hàng loạt.
        RateLimiter::for('app-guest', fn (Request $request) => [
            Limit::perMinute(config('quiz.limits.requests_per_ip_per_minute'))->by('app-guest-m|'.$request->ip()),
            Limit::perDay(config('quiz.limits.requests_per_ip_per_day'))->by('app-guest-d|'.$request->ip()),
        ]);
        RateLimiter::for('app-guest-exam', fn (Request $request) => [
            Limit::perMinute(config('quiz.limits.start_per_minute'))->by('app-guest-exam-m|'.$request->ip()),
            Limit::perDay(config('quiz.limits.start_per_day'))->by('app-guest-exam-d|'.$request->ip()),
        ]);

        RateLimiter::for('lead', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
