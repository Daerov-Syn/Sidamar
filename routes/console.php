<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('app:prepare-vercel', function (): int {
    if (getenv('VERCEL_ENV') !== 'production' || getenv('VERCEL_PROJECT_ID') !== 'prj_kWzpYOC8WA1qVuAs58bZgYns0fyD') {
        $this->info('Skipping database setup outside the sidam-ar production deployment.');

        return 0;
    }

    if (config('database.default') === 'sqlite') {
        $this->error('Configure a persistent production database before deploying SiDamar.');

        return 1;
    }

    return $this->call('migrate', ['--force' => true]);
})->purpose('Apply pending migrations to the production SiDamar catalog');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:setup', function () {
    $this->info('Running migrations...');
    Artisan::call('migrate', ['--force' => true]);
    $this->line(Artisan::output());

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('admins') && \App\Models\Admin::count() === 0) {
            $this->info('Database is empty. Seeding initial data...');
            Artisan::call('db:seed', ['--force' => true]);
            $this->line(Artisan::output());
            $this->info('Database seeded successfully.');
        } else {
            $this->info('Database already contains admin data. Skipping seed.');
        }
    } catch (\Throwable $e) {
        $this->warn('Seeding check note: ' . $e->getMessage());
    }
})->purpose('Run migrations and initial seed if database is fresh');
