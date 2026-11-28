<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Enforce SQLite di lingkungan Vercel serverless
        if (isset($_SERVER['VERCEL']) || isset($_ENV['VERCEL']) || getenv('VERCEL') || file_exists('/tmp/database.sqlite') || env('DB_CONNECTION') === 'sqlite') {
            $sqlitePath = file_exists('/tmp/database.sqlite') ? '/tmp/database.sqlite' : database_path('database.sqlite');
            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => $sqlitePath,
            ]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
