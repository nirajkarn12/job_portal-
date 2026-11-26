<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobCategory;
use App\Services\MediaLibraryStorage;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class DemoPortalSeeder extends Seeder
{
    private const LOGO_FONT = [
        'A' => ['01110', '10001', '10001', '11111', '10001', '10001', '10001'],
        'C' => ['01111', '10000', '10000', '10000', '10000', '10000', '01111'],
        'G' => ['01111', '10000', '10000', '10111', '10001', '10001', '01111'],
        'H' => ['10001', '10001', '10001', '11111', '10001', '10001', '10001'],
        'I' => ['11111', '00100', '00100', '00100', '00100', '00100', '11111'],
        'J' => ['00111', '00010', '00010', '00010', '10010', '10010', '01100'],
        'K' => ['10001', '10010', '10100', '11000', '10100', '10010', '10001'],
        'L' => ['10000', '10000', '10000', '10000', '10000', '10000', '11111'],
        'M' => ['10001', '11011', '10101', '10101', '10001', '10001', '10001'],
        'N' => ['10001', '11001', '11001', '10101', '10011', '10011', '10001'],
        'O' => ['01110', '10001', '10001', '10001', '10001', '10001', '01110'],
        'P' => ['11110', '10001', '10001', '11110', '10000', '10000', '10000'],
        'S' => ['01111', '10000', '10000', '01110', '00001', '00001', '11110'],
        'T' => ['11111', '00100', '00100', '00100', '00100', '00100', '00100'],
    ];

    public function run(MediaLibraryStorage $media): void
    {
        $categories = [];
        foreach ([
            'software-technology' => ['Software & Technology', 'Software development, IT, data, and digital product roles.'],
            'design-creative' => ['Design & Creative', 'Creative, visual design, and content opportunities.'],
            'finance-accounting' => ['Finance & Accounting', 'Accounting, finance, and business analysis roles.'],
            'marketing-sales' => ['Marketing & Sales', 'Marketing, communications, and sales opportunities.'],
            'healthcare' => ['Healthcare', 'Healthcare, wellness, and community support roles.'],
            'education' => ['Education', 'Teaching, training, and learning opportunities.'],
            'customer-support' => ['Customer Support', 'Customer service and support opportunities.'],
            'operations' => ['Operations', 'Operations, administration, and logistics roles.'],
        ] as $slug => [$name, $description]) {
            $category = JobCategory::query()->where('slug', 'demo-'.$slug)->first()
                ?? JobCategory::query()->where('name', $name)->first();

            if ($category) {
                if (str_starts_with($category->slug, 'demo-')) {
                    $category->update(['name' => $name, 'description' => $description]);
                }
            } else {
                $category = JobCategory::create([
                    'name' => $name,
                    'slug' => 'demo-'.$slug,
                    'description' => $description,
                ]);
            }

            $categories[$slug] = $category;
        }

        $companies = [];
        foreach ([
            'himalaya-innovation' => ['Himalaya Innovation Demo', 'Software & Technology', 'Kathmandu'],
            'pahad-creative' => ['Pahad Creative Studio Demo', 'Design & Media', 'Lalitpur'],
            'koshi-green-energy' => ['Koshi Green Energy Demo', 'Energy', 'Biratnagar'],
            'lumbini-health' => ['Lumbini Health Network Demo', 'Healthcare', 'Butwal'],
            'janakpur-market' => ['Janakpur Market Works Demo', 'Retail & Marketing', 'Janakpur'],
            'sagarmatha-learning' => ['Sagarmatha Learning Hub Demo', 'Education', 'Pokhara'],
            'terai-connect' => ['Terai Connect Services Demo', 'Customer Services', 'Chitwan'],
            'kathmandu-operations' => ['Kathmandu Operations Group Demo', 'Business Services', 'Kathmandu'],
        ] as $slug => [$name, $industry, $location]) {
            $companies[$slug] = Company::updateOrCreate(
                ['slug' => 'demo-'.$slug],
                [
                    'name' => $name,
                    'industry' => $industry,
                    'location' => $location,
                    'company_size' => '11-50 employees',
                    'email' => 'careers@'.$slug.'.test',
                    'phone' => '+977-1-5550000',
                    'website' => 'https://'.$slug.'.test',
                    'description' => 'Sample employer profile for local preview. Replace this demo content and add an approved company logo before launch.',
                    'is_active' => true,
                ],
            );
        }

        foreach ($companies as $slug => $company) {
            $this->seedCompanyLogo($company, 'demo-'.$slug, $media);
        }

        $jobs = [
            ['senior-software-engineer', 'himalaya-innovation', 'software-technology', 'Senior Software Engineer', 'Full-stack product development', 'Kathmandu', 'hybrid', 'full_time', 90000, 140000],
            ['data-analyst', 'himalaya-innovation', 'software-technology', 'Data Analyst', 'Turn business data into useful product insights', 'Kathmandu', 'remote', 'full_time', 65000, 95000],
            ['ui-ux-designer', 'pahad-creative', 'design-creative', 'UI/UX Designer', 'Create clear and accessible digital experiences', 'Lalitpur', 'hybrid', 'full_time', 60000, 90000],
            ['finance-officer', 'koshi-green-energy', 'finance-accounting', 'Finance Officer', 'Support budgets, reporting, and monthly close', 'Biratnagar', 'onsite', 'full_time', 55000, 80000],
            ['digital-marketing-specialist', 'janakpur-market', 'marketing-sales', 'Digital Marketing Specialist', 'Plan campaigns and improve audience engagement', 'Janakpur', 'hybrid', 'full_time', 50000, 75000],
            ['sales-executive', 'janakpur-market', 'marketing-sales', 'Sales Executive', 'Build customer relationships and support local growth', 'Janakpur', 'onsite', 'full_time', 45000, 70000],
            ['health-program-coordinator', 'lumbini-health', 'healthcare', 'Health Program Coordinator', 'Coordinate community health programs and partners', 'Butwal', 'onsite', 'full_time', 50000, 72000],
            ['learning-content-specialist', 'sagarmatha-learning', 'education', 'Learning Content Specialist', 'Develop engaging learning materials for students', 'Pokhara', 'hybrid', 'full_time', 48000, 68000],
            ['student-support-advisor', 'sagarmatha-learning', 'customer-support', 'Student Support Advisor', 'Help learners get the most from their courses', 'Pokhara', 'remote', 'part_time', 35000, 50000],
            ['customer-success-associate', 'terai-connect', 'customer-support', 'Customer Success Associate', 'Resolve questions and improve the customer journey', 'Chitwan', 'hybrid', 'full_time', 40000, 60000],
            ['operations-coordinator', 'kathmandu-operations', 'operations', 'Operations Coordinator', 'Keep daily services and partner workflows on track', 'Kathmandu', 'onsite', 'full_time', 50000, 75000],
            ['hr-administration-assistant', 'kathmandu-operations', 'operations', 'HR & Administration Assistant', 'Support recruiting, onboarding, and office operations', 'Kathmandu', 'onsite', 'full_time', 38000, 55000],
        ];

        foreach ($jobs as $index => [$slug, $companySlug, $categorySlug, $title, $summary, $location, $workplace, $employmentType, $salaryMin, $salaryMax]) {
            Job::updateOrCreate(
                ['slug' => 'demo-'.$slug],
                [
                    'company_id' => $companies[$companySlug]->id,
                    'job_category_id' => $categories[$categorySlug]->id,
                    'title' => $title,
                    'employment_type' => $employmentType,
                    'workplace_type' => $workplace,
                    'location' => $location,
                    'description' => $summary."\n\nThis is a sample vacancy for local preview. Replace it with verified responsibilities and role details before publishing the portal.",
                    'requirements' => "- Relevant experience for the role\n- Clear communication and teamwork\n- Interest in the employer's work",
                    'responsibilities' => "- Deliver the core work described for this position\n- Collaborate with the team and share progress\n- Help improve day-to-day processes",
                    'salary_min' => $salaryMin,
                    'salary_max' => $salaryMax,
                    'salary_currency' => 'NPR',
                    'openings' => $index % 3 === 0 ? 2 : 1,
                    'status' => 'published',
                    'application_deadline' => today()->addDays(30 + $index)->toDateString(),
                    'published_at' => now()->subDays($index),
                ],
            );
        }

        $this->call(TrainingSeeder::class);
    }

    private function seedCompanyLogo(Company $company, string $slug, MediaLibraryStorage $media): void
    {
        if ($company->logoMedia() || $company->logo_path || $company->logo_url) {
            return;
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'portal-demo-logo-');
        if ($temporaryPath === false) {
            throw new RuntimeException('A temporary file for a demo company logo could not be created.');
        }

        try {
            $png = $this->createLogoPng($company, $slug);
            if (file_put_contents($temporaryPath, $png) !== strlen($png)) {
                throw new RuntimeException('A demo company logo could not be written.');
            }

            $file = new UploadedFile($temporaryPath, $slug.'-logo.png', 'image/png', null, true);
            $media->store($company, $file, 'company_logo', 'public', $company->name.' demo logo');
        } finally {
            if (is_file($temporaryPath) && ! unlink($temporaryPath)) {
                throw new RuntimeException('A temporary demo company logo could not be removed.');
            }
        }
    }

    private function createLogoPng(Company $company, string $slug): string
    {
        $width = 240;
        $height = 112;
        $pixels = array_fill(0, $height, array_fill(0, $width, [255, 255, 255]));
        [$primary, $accent, $bar] = array_map($this->rgb(...), match ($slug) {
            'demo-himalaya-innovation' => ['#0f766e', '#f59e0b', '#99f6e4'],
            'demo-pahad-creative' => ['#7c3aed', '#f472b6', '#ddd6fe'],
            'demo-koshi-green-energy' => ['#15803d', '#facc15', '#bbf7d0'],
            'demo-lumbini-health' => ['#0369a1', '#fb7185', '#bae6fd'],
            'demo-janakpur-market' => ['#c2410c', '#fbbf24', '#fed7aa'],
            'demo-sagarmatha-learning' => ['#4338ca', '#22d3ee', '#c7d2fe'],
            'demo-terai-connect' => ['#be123c', '#fb923c', '#fecdd3'],
            default => ['#334155', '#38bdf8', '#cbd5e1'],
        });

        $this->fillRoundedRect($pixels, 20, 20, 72, 72, 16, $primary);
        $this->fillRoundedRect($pixels, 112, 40, 100, 10, 5, $bar);
        $this->fillRoundedRect($pixels, 112, 62, 70, 8, 4, $bar);
        $this->fillCircle($pixels, 205, 79, 7, $accent);
        $this->drawInitials($pixels, $company, $primary);

        $rawImage = '';
        for ($y = 0; $y < $height; $y++) {
            $rawImage .= "\0";
            foreach ($pixels[$y] as [$red, $green, $blue]) {
                $rawImage .= chr($red).chr($green).chr($blue);
            }
        }

        $compressed = gzcompress($rawImage, 9);
        if ($compressed === false) {
            throw new RuntimeException('A demo company logo image could not be compressed.');
        }

        return "\x89PNG\r\n\x1a\n"
            .$this->pngChunk('IHDR', pack('NNC5', $width, $height, 8, 2, 0, 0, 0))
            .$this->pngChunk('IDAT', $compressed)
            .$this->pngChunk('IEND', '');
    }

    private function drawInitials(array &$pixels, Company $company, array $primary): void
    {
        $name = preg_replace('/\s+Demo$/i', '', $company->name) ?: $company->name;
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $initials = mb_strtoupper(
            mb_substr($words[0] ?? $company->name, 0, 1)
            .mb_substr($words[1] ?? $words[0] ?? $company->name, 0, 1),
        );
        $scale = 4;
        $letterWidth = 5 * $scale;
        $letterGap = 4;
        $x = 20 + (72 - (mb_strlen($initials) * $letterWidth + (mb_strlen($initials) - 1) * $letterGap)) / 2;
        $y = 34;

        foreach (mb_str_split($initials) as $initial) {
            foreach (self::LOGO_FONT[$initial] ?? self::LOGO_FONT['H'] as $rowIndex => $row) {
                for ($column = 0; $column < strlen($row); $column++) {
                    if ($row[$column] === '1') {
                        $this->fillRect(
                            $pixels,
                            (int) $x + $column * $scale,
                            $y + $rowIndex * $scale,
                            $scale,
                            $scale,
                            [255, 255, 255],
                        );
                    }
                }
            }
            $x += $letterWidth + $letterGap;
        }
    }

    private function fillRoundedRect(array &$pixels, int $x, int $y, int $width, int $height, int $radius, array $color): void
    {
        for ($row = $y; $row < $y + $height; $row++) {
            for ($column = $x; $column < $x + $width; $column++) {
                $nearestX = max($x + $radius, min($column, $x + $width - $radius - 1));
                $nearestY = max($y + $radius, min($row, $y + $height - $radius - 1));
                if (($column - $nearestX) ** 2 + ($row - $nearestY) ** 2 <= $radius ** 2) {
                    $pixels[$row][$column] = $color;
                }
            }
        }
    }

    private function fillCircle(array &$pixels, int $centerX, int $centerY, int $radius, array $color): void
    {
        for ($y = $centerY - $radius; $y <= $centerY + $radius; $y++) {
            for ($x = $centerX - $radius; $x <= $centerX + $radius; $x++) {
                if (($x - $centerX) ** 2 + ($y - $centerY) ** 2 <= $radius ** 2) {
                    $pixels[$y][$x] = $color;
                }
            }
        }
    }

    private function fillRect(array &$pixels, int $x, int $y, int $width, int $height, array $color): void
    {
        for ($row = $y; $row < $y + $height; $row++) {
            for ($column = $x; $column < $x + $width; $column++) {
                $pixels[$row][$column] = $color;
            }
        }
    }

    private function pngChunk(string $type, string $data): string
    {
        $chunk = $type.$data;

        return pack('N', strlen($data)).$chunk.pack('H*', hash('crc32b', $chunk));
    }

    private function rgb(string $hex): array
    {
        return [
            hexdec(substr($hex, 1, 2)),
            hexdec(substr($hex, 3, 2)),
            hexdec(substr($hex, 5, 2)),
        ];
    }
}
