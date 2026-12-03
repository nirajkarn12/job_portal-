<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Imported listings are application data, not fixtures for isolated feature tests.
        if (app()->environment('testing')) {
            return;
        }

        $jobs = $this->readJobs();

        DB::transaction(function () use ($jobs): void {
            $timestamp = now()->toDateTimeString();
            $companyData = $this->companyData($jobs, $timestamp);
            $categoryData = $this->categoryData($jobs, $timestamp);

            foreach (array_chunk($companyData, 100) as $companies) {
                DB::table('companies')->insertOrIgnore($companies);
            }

            foreach (array_chunk($categoryData, 100) as $categories) {
                DB::table('job_categories')->insertOrIgnore($categories);
            }

            $companySlugs = array_column($companyData, 'slug');
            $companiesBySlug = DB::table('companies')
                ->whereIn('slug', $companySlugs)
                ->get(['id', 'slug', 'name'])
                ->keyBy('slug');

            $categoryNames = $this->categoryNames($jobs);
            $categoriesByName = DB::table('job_categories')
                ->whereIn('name', $categoryNames)
                ->get(['id', 'name'])
                ->keyBy('name');

            $listings = [];

            foreach ($jobs as $job) {
                $company = $this->companyForJob($job, $companyData);
                $companyRecord = $companiesBySlug->get($company['slug']);

                if (! $companyRecord || Str::lower(trim($companyRecord->name)) !== Str::lower(trim($company['name']))) {
                    throw new RuntimeException("Unable to resolve the company for Merojob listing {$job['id']}.");
                }

                $categoryName = $this->jobCategoryNames($job)[0] ?? null;
                $category = $categoryName ? $categoriesByName->get($categoryName) : null;

                if ($categoryName && ! $category) {
                    throw new RuntimeException("Unable to resolve category '{$categoryName}' for Merojob listing {$job['id']}.");
                }

                $slug = $this->jobSlug($job);

                if (DB::table('job_listings')->where('slug', $slug)->exists()) {
                    throw new RuntimeException("A job listing already uses the import slug '{$slug}'.");
                }

                $listings[] = [
                    'company_id' => $companyRecord->id,
                    'job_category_id' => $category?->id,
                    'title' => trim($job['title']),
                    'slug' => $slug,
                    'employment_type' => $this->employmentType($job['employment_type']),
                    'workplace_type' => 'onsite',
                    'location' => trim($job['location']) ?: 'Nepal',
                    'seniority_level' => $this->seniorityLevel($job['job_level']),
                    'experience_required' => $this->nullableString($job['experience_required']),
                    'salary_period' => $this->salaryPeriod($job['salary_unit']),
                    'description' => $this->description($job),
                    'requirements' => $this->requirements($job),
                    'responsibilities' => null,
                    'salary_min' => $this->salaryAmount($job['salary_min'], $job['hide_salary']),
                    'salary_max' => $this->salaryAmount($job['salary_max'], $job['hide_salary']),
                    'salary_currency' => 'NPR',
                    'openings' => $this->openings($job['vacancies']),
                    'status' => 'published',
                    'application_deadline' => Carbon::parse($job['deadline_utc'])->utc()->toDateString(),
                    'published_at' => Carbon::parse($job['posted_date'])->startOfDay()->toDateTimeString(),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            foreach (array_chunk($listings, 40) as $listingChunk) {
                DB::table('job_listings')->insert($listingChunk);
            }
        });
    }

    public function down(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        $slugs = array_map(fn (array $job): string => $this->jobSlug($job), $this->readJobs());

        DB::table('job_listings')->whereIn('slug', $slugs)->delete();
    }

    private function readJobs(): array
    {
        $path = database_path('data/merojob-jobs-2026-11-29.csv');
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Unable to open Merojob import data at {$path}.");
        }

        try {
            $headers = fgetcsv($handle, null, ',', '"', '');

            if ($headers === false) {
                throw new RuntimeException('The Merojob import CSV is empty.');
            }

            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
            $jobs = [];

            while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
                if ($values === [null]) {
                    continue;
                }

                if (count($values) !== count($headers)) {
                    throw new RuntimeException('The Merojob import CSV contains a row with an unexpected number of columns.');
                }

                $job = array_combine($headers, $values);

                if (! is_array($job) || trim($job['id'] ?? '') === '' || trim($job['title'] ?? '') === '' || trim($job['company'] ?? '') === '') {
                    throw new RuntimeException('The Merojob import CSV contains a row missing its ID, title, or company.');
                }

                $jobs[] = $job;
            }
        } finally {
            fclose($handle);
        }

        if ($jobs === []) {
            throw new RuntimeException('The Merojob import CSV contains no job listings.');
        }

        return $jobs;
    }

    private function companyData(array $jobs, string $timestamp): array
    {
        $companies = [];

        foreach ($jobs as $job) {
            $name = trim($job['company']);
            $key = Str::lower($name);
            $slug = trim($job['company_slug'] ?? '');

            if (! isset($companies[$key])) {
                $companies[$key] = [
                    'name' => $name,
                    'slugs' => [],
                    'industry' => $this->nullableString($job['industry']),
                    'website' => $this->nullableString($job['company_website']),
                ];
            }

            if ($slug !== '') {
                $companies[$key]['slugs'][$slug] = true;
            }

            $companies[$key]['industry'] ??= $this->nullableString($job['industry']);
            $companies[$key]['website'] ??= $this->nullableString($job['company_website']);
        }

        $slugOwners = [];
        $rows = [];

        foreach ($companies as $key => $company) {
            if (count($company['slugs']) > 1) {
                throw new RuntimeException("Company '{$company['name']}' has conflicting source slugs.");
            }

            $slug = array_key_first($company['slugs']) ?: Str::slug($company['name']);

            if ($slug === '') {
                throw new RuntimeException("Unable to create a slug for company '{$company['name']}'.");
            }

            if (isset($slugOwners[$slug]) && $slugOwners[$slug] !== $key) {
                throw new RuntimeException("Multiple companies resolve to the slug '{$slug}'.");
            }

            $slugOwners[$slug] = $key;

            if (mb_strlen($company['name']) > 191 || mb_strlen($slug) > 191 || ($company['website'] && mb_strlen($company['website']) > 191)) {
                throw new RuntimeException("Company '{$company['name']}' exceeds a database field limit.");
            }

            $rows[] = [
                'name' => $company['name'],
                'slug' => $slug,
                'website' => $company['website'],
                'industry' => $company['industry'],
                'is_active' => true,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        return $rows;
    }

    private function companyForJob(array $job, array $companies): array
    {
        $key = Str::lower(trim($job['company']));

        foreach ($companies as $company) {
            if (Str::lower($company['name']) === $key) {
                return $company;
            }
        }

        throw new RuntimeException("Unable to resolve company '{$job['company']}'.");
    }

    private function categoryData(array $jobs, string $timestamp): array
    {
        $names = $this->categoryNames($jobs);
        $existing = DB::table('job_categories')->get(['name', 'slug']);
        $existingNames = $existing->pluck('name')->all();
        $slugOwners = $existing->pluck('name', 'slug')->all();
        $rows = [];

        foreach ($names as $name) {
            if (in_array($name, $existingNames, true)) {
                continue;
            }

            $slug = Str::slug($name);

            if ($slug === '') {
                throw new RuntimeException("Unable to create a slug for category '{$name}'.");
            }

            if (isset($slugOwners[$slug]) && $slugOwners[$slug] !== $name) {
                $slug .= '-'.substr(sha1($name), 0, 8);
            }

            if (isset($slugOwners[$slug]) && $slugOwners[$slug] !== $name) {
                throw new RuntimeException("Multiple categories resolve to the slug '{$slug}'.");
            }

            $slugOwners[$slug] = $name;
            $rows[] = [
                'name' => $name,
                'slug' => $slug,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        return $rows;
    }

    private function categoryNames(array $jobs): array
    {
        $names = [];

        foreach ($jobs as $job) {
            foreach ($this->jobCategoryNames($job) as $name) {
                $names[$name] = true;
            }
        }

        return array_keys($names);
    }

    private function jobCategoryNames(array $job): array
    {
        return array_values(array_unique(array_filter(
            array_map('trim', explode(';', $job['categories'] ?? '')),
            fn (string $name): bool => $name !== ''
        )));
    }

    private function jobSlug(array $job): string
    {
        return 'merojob-'.trim($job['id']).'-'.Str::slug(trim($job['title']));
    }

    private function employmentType(string $sourceType): string
    {
        $types = [
            'full time' => 'full_time',
            'part time' => 'part_time',
            'contract' => 'contract',
            'freelance' => 'contract',
            'internship' => 'internship',
            'traineeship' => 'internship',
            'temporary' => 'temporary',
        ];
        $sourceTypes = array_filter(array_map('trim', explode(';', Str::lower($sourceType))));

        if ($sourceTypes === []) {
            return 'full_time';
        }

        foreach ($sourceTypes as $type) {
            if (! isset($types[$type])) {
                throw new RuntimeException("Unsupported Merojob employment type '{$type}'.");
            }
        }

        return $types[reset($sourceTypes)];
    }

    private function seniorityLevel(string $sourceLevel): ?string
    {
        $levels = [
            'Entry Level' => 'entry_level',
            'Mid Level' => 'mid_level',
            'Senior Level' => 'senior',
            'Top Level' => 'executive',
        ];

        if (trim($sourceLevel) === '') {
            return null;
        }

        if (! isset($levels[trim($sourceLevel)])) {
            throw new RuntimeException("Unsupported Merojob job level '{$sourceLevel}'.");
        }

        return $levels[trim($sourceLevel)];
    }

    private function salaryPeriod(string $sourcePeriod): ?string
    {
        $period = Str::lower(trim($sourcePeriod));

        return $period === '' ? null : $period;
    }

    private function salaryAmount(string $amount, string $hideSalary): ?string
    {
        if (filter_var($hideSalary, FILTER_VALIDATE_BOOLEAN) || trim($amount) === '') {
            return null;
        }

        if (! is_numeric($amount)) {
            throw new RuntimeException("Invalid Merojob salary amount '{$amount}'.");
        }

        return number_format((float) $amount, 2, '.', '');
    }

    private function openings(string $vacancies): int
    {
        if (trim($vacancies) === '') {
            return 1;
        }

        if (! ctype_digit(trim($vacancies))) {
            throw new RuntimeException("Invalid Merojob vacancy count '{$vacancies}'.");
        }

        return max(1, (int) $vacancies);
    }

    private function description(array $job): string
    {
        $description = trim($job['description_text'] ?? '');
        $summary = trim($job['job_summary'] ?? '');

        if ($description === '') {
            return $summary !== '' ? $summary : trim($job['title']);
        }

        return $summary === '' ? $description : $description."\n\nJob summary:\n".$summary;
    }

    private function requirements(array $job): ?string
    {
        $requirements = trim($job['specification_text'] ?? '');
        $skills = trim($job['skills'] ?? '');
        $education = trim($job['education_level'] ?? '');
        $additional = [];

        if ($skills !== '') {
            $additional[] = 'Skills: '.$skills;
        }

        if ($education !== '') {
            $additional[] = 'Education: '.$education;
        }

        if ($additional !== []) {
            $requirements .= ($requirements === '' ? '' : "\n\n").implode("\n", $additional);
        }

        return $requirements === '' ? null : $requirements;
    }

    private function nullableString(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
};
