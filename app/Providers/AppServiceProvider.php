<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('lms-attendance', function (Request $request) {
            $courseParam = $request->route('course');
            $courseKey = is_object($courseParam) ? $courseParam->getKey() : (string) $courseParam;

            return Limit::perSecond(25)
                ->by('lms-attendance:'.$courseKey)
                ->response(function (Request $request, array $headers) {
                    $retryAfter = (int) ($headers['Retry-After'] ?? 2);

                    if ($request->wantsJson() && ! $request->header('X-Inertia')) {
                        return response()->json([
                            'queued' => true,
                            'message' => 'Server presensi sedang ramai. Permintaan Anda masuk antrian otomatis...',
                            'retry_after' => max(1, $retryAfter),
                        ], 429, $headers);
                    }

                    return back()->with('warning', 'Antrian presensi sedang padat. Silakan coba beberapa detik lagi.');
                });
        });
    }
}
