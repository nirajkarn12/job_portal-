<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LOGO_DATA_FILE = 'data/merojob-company-logos-2026-11-29.csv';

    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        $logos = $this->readLogos();

        DB::transaction(function () use ($logos): void {
            $companies = DB::table('companies')
                ->get(['id', 'name', 'logo_url'])
                ->groupBy('name');
            $timestamp = now()->toDateTimeString();

            foreach ($logos as $logo) {
                $matches = $companies->get($logo['company'], collect());

                if ($matches->count() !== 1) {
                    throw new RuntimeException(
                        "Expected one company named '{$logo['company']}', found {$matches->count()}."
                    );
                }

                $company = $matches->first();

                if (trim((string) $company->logo_url) !== '') {
                    continue;
                }

                DB::table('companies')
                    ->where('id', $company->id)
                    ->where(function ($query): void {
                        $query->whereNull('logo_url')->orWhere('logo_url', '');
                    })
                    ->update([
                        'logo_url' => $logo['company_logo_url'],
                        'updated_at' => $timestamp,
                    ]);
            }
        });
    }

    public function down(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        $logos = $this->readLogos();

        DB::transaction(function () use ($logos): void {
            $companies = DB::table('companies')
                ->get(['id', 'name'])
                ->groupBy('name');
            $timestamp = now()->toDateTimeString();

            foreach ($logos as $logo) {
                $matches = $companies->get($logo['company'], collect());

                if ($matches->count() !== 1) {
                    continue;
                }

                DB::table('companies')
                    ->where('id', $matches->first()->id)
                    ->where('logo_url', $logo['company_logo_url'])
                    ->update([
                        'logo_url' => null,
                        'updated_at' => $timestamp,
                    ]);
            }
        });
    }

    private function readLogos(): array
    {
        $path = database_path(self::LOGO_DATA_FILE);
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Unable to open MeroJob company logo data at {$path}.");
        }

        try {
            $headers = fgetcsv($handle, null, ',', '"', '');

            if ($headers === false) {
                throw new RuntimeException('The MeroJob company logo CSV is empty.');
            }

            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);

            if ($headers !== ['company', 'company_logo_url']) {
                throw new RuntimeException('The MeroJob company logo CSV has unexpected columns.');
            }

            $logos = [];

            while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
                if ($values === [null]) {
                    continue;
                }

                if (count($values) !== count($headers)) {
                    throw new RuntimeException('The MeroJob company logo CSV has a row with an unexpected number of columns.');
                }

                [$company, $logoUrl] = array_map('trim', $values);
                $urlParts = parse_url($logoUrl);

                if ($company === '' || $logoUrl === '' || isset($logos[$company])) {
                    throw new RuntimeException('The MeroJob company logo CSV has a blank or duplicate company entry.');
                }

                if (
                    filter_var($logoUrl, FILTER_VALIDATE_URL) === false
                    || ($urlParts['scheme'] ?? null) !== 'https'
                    || strtolower($urlParts['host'] ?? '') !== 'api.merojob.com'
                    || ! preg_match('#^/media/uploads/(?:employers|job_logo|client_logo|profile-pics)/#', $urlParts['path'] ?? '')
                    || mb_strlen($logoUrl) > 191
                ) {
                    throw new RuntimeException("The logo URL for '{$company}' is not a valid MeroJob company image URL.");
                }

                $logos[$company] = [
                    'company' => $company,
                    'company_logo_url' => $logoUrl,
                ];
            }
        } finally {
            fclose($handle);
        }

        if ($logos === []) {
            throw new RuntimeException('The MeroJob company logo CSV contains no logo URLs.');
        }

        return array_values($logos);
    }
};
