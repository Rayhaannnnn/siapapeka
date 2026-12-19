<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Vite;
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
        Vite::prefetch(concurrency: 3);

        // Tambahkan fungsi SQLite agar tidak error di unit test
        if (DB::getDriverName() === 'sqlite') {
            $pdo = DB::getPdo();

            $pdo->sqliteCreateFunction('jsonb_array_length', function ($json) {
                $arr = json_decode($json, true);
                return is_array($arr) ? count($arr) : 0;
            });

            $pdo->sqliteCreateAggregate(
                'json_agg',
                function (&$context, $rownum, $value) {
                    if ($value !== null) {
                        $decoded = json_decode($value, true);
                        $context[] = json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
                    }
                    return $context;
                },
                function (&$context, $rownum) {
                    return $context ? json_encode(array_values($context)) : null;
                },
                1
            );
        }
    }
}
