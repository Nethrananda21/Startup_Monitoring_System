<?php

namespace Database\Seeders;

use App\Models\DataSource;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@example.gov.in')],
            [
                'name' => 'System Administrator',
                'password' => Hash::make(env('ADMIN_PASSWORD', 'ChangeMe123!')),
                'role' => 'admin',
                'department' => 'Central Monitoring Cell',
                'is_active' => true,
            ],
        );

        collect([
            [
                'key' => 'dpiit_ogd_startups',
                'name' => 'DPIIT recognized startups OGD catalog',
                'category' => 'startup',
                'base_url' => 'https://www.data.gov.in',
                'source_url' => 'https://www.data.gov.in/catalog/startup-recognized-dpiit?E6OXqiid=visvBbf5vbF',
                'adapter' => 'dpiit_ogd_startups',
                'metadata' => [
                    'public_source' => true,
                    'notes' => 'Open Government Data catalog used as the primary scrape-first startup dataset source.',
                ],
            ],
            [
                'key' => 'startup_india_public',
                'name' => 'Startup India public portal',
                'category' => 'startup',
                'base_url' => 'https://www.startupindia.gov.in',
                'source_url' => 'https://www.startupindia.gov.in/content/sih/en/about_startup_portal.html',
                'adapter' => 'startup_india_public',
                'metadata' => [
                    'public_source' => true,
                    'notes' => 'Portal pages plus the public no-auth Startup India directory search used for actual DPIIT startup profile rows.',
                ],
            ],
            [
                'key' => 'ipindia_public_search',
                'name' => 'IP India public search',
                'category' => 'ipr',
                'base_url' => 'https://ipindia.gov.in',
                'source_url' => 'https://ipindia.gov.in/patents-before-you-apply-public-search',
                'adapter' => 'ipindia_public_search',
                'requires_review' => true,
                'metadata' => [
                    'public_source' => true,
                    'review_reason' => 'Public search surfaces can change form behavior and may include anti-automation controls.',
                ],
            ],
            [
                'key' => 'ipindia_dashboard',
                'name' => 'IP India dashboard',
                'category' => 'ipr',
                'base_url' => 'https://www.ipindia.gov.in',
                'source_url' => 'https://www.ipindia.gov.in/ip-dashboard',
                'adapter' => 'ipindia_dashboard',
                'metadata' => [
                    'public_source' => true,
                    'notes' => 'Dashboard and public page indicators for IPR monitoring.',
                ],
            ],
            [
                'key' => 'india_innovation_portal',
                'name' => 'India Innovation Portal',
                'category' => 'innovation',
                'base_url' => 'https://www.india.gov.in',
                'source_url' => 'https://www.india.gov.in/category/science-it-communication/subcategory/research-development/details/information-on-india-innovation-portal',
                'adapter' => 'india_innovation_portal',
                'metadata' => [
                    'public_source' => true,
                    'notes' => 'Government listing page for innovation portal discovery.',
                ],
            ],
            [
                'key' => 'msme_dashboard',
                'name' => 'MSME dashboard indicators',
                'category' => 'startup',
                'base_url' => 'https://dashboard.msme.gov.in',
                'source_url' => 'https://dashboard.msme.gov.in',
                'adapter' => 'msme_dashboard',
                'requires_review' => true,
                'metadata' => [
                    'public_source' => true,
                    'optional' => true,
                    'notes' => 'Optional public dashboard for ecosystem context, subject to availability.',
                ],
            ],
        ])->each(function (array $source): void {
            DataSource::query()->updateOrCreate(
                ['key' => $source['key']],
                array_merge([
                    'is_active' => true,
                    'requires_review' => false,
                    'status' => 'pending',
                ], $source),
            );
        });
    }
}
