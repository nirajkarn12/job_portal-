<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MerojobCompanyLogoMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_matches_exact_names_preserves_existing_logos_and_rolls_back_imported_urls(): void
    {
        $logos = $this->readLogos();
        $timestamp = now()->toDateTimeString();
        $companies = [];

        foreach ($logos as $index => $logo) {
            $companies[] = [
                'name' => $logo['company'],
                'slug' => 'logo-migration-test-'.$index,
                'logo_url' => $index === 1 ? 'https://example.test/custom-logo.png' : null,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        $caseVariant = strtoupper($logos[0]['company']) === $logos[0]['company']
            ? strtolower($logos[0]['company'])
            : strtoupper($logos[0]['company']);
        $companies[] = [
            'name' => $caseVariant,
            'slug' => 'logo-migration-test-case-variant',
            'logo_url' => null,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ];

        foreach (array_chunk($companies, 100) as $companyChunk) {
            DB::table('companies')->insert($companyChunk);
        }

        $migration = require database_path('migrations/2026_12_03_171500_backfill_merojob_company_logo_urls.php');
        $environment = app()->environment();
        app()->instance('env', 'local');

        try {
            $migration->up();

            $this->assertDatabaseHas('companies', [
                'slug' => 'logo-migration-test-0',
                'logo_url' => $logos[0]['company_logo_url'],
            ]);
            $this->assertDatabaseHas('companies', [
                'slug' => 'logo-migration-test-1',
                'logo_url' => 'https://example.test/custom-logo.png',
            ]);
            $this->assertDatabaseHas('companies', [
                'slug' => 'logo-migration-test-case-variant',
                'logo_url' => null,
            ]);

            $migration->down();

            $this->assertDatabaseHas('companies', [
                'slug' => 'logo-migration-test-0',
                'logo_url' => null,
            ]);
            $this->assertDatabaseHas('companies', [
                'slug' => 'logo-migration-test-1',
                'logo_url' => 'https://example.test/custom-logo.png',
            ]);
        } finally {
            app()->instance('env', $environment);
        }
    }

    private function readLogos(): array
    {
        $handle = fopen(database_path('data/merojob-company-logos-2026-11-29.csv'), 'rb');

        if ($handle === false) {
            $this->fail('Unable to open the MeroJob company logo CSV.');
        }

        try {
            $headers = fgetcsv($handle, null, ',', '"', '');
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
            $logos = [];

            while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
                if ($values === [null]) {
                    continue;
                }

                $logos[] = array_combine($headers, $values);
            }
        } finally {
            fclose($handle);
        }

        return $logos;
    }
}
