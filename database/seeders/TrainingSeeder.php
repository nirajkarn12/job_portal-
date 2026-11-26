<?php

namespace Database\Seeders;

use App\Models\Trainer;
use App\Models\Training;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TrainingSeeder extends Seeder
{
    public function run(): void
    {
        $trainer = Trainer::firstOrCreate(
            ['slug' => 'shweta-sherchan'],
            [
                'name' => 'Shweta Sherchan',
                'role' => 'Trainer',
                'photo_url' => null,
                'is_active' => true,
            ],
        );

        if (Str::startsWith($trainer->photo_url ?? '', 'https://merojob.com/')) {
            $trainer->forceFill(['photo_url' => null])->save();
        }

        Training::firstOrCreate(
            ['slug' => 'training-on-ai-tools-for-professionals'],
            [
                'trainer_id' => $trainer->id,
                'title' => 'Training on AI Tools for Professionals',
                'tagline' => 'Boost your Productivity with Practical AI Tools',
                'summary_markdown' => 'A practical, three-session training to help professionals use AI tools to improve everyday productivity.',
                'starts_on' => '2026-11-24',
                'ends_on' => '2026-11-26',
                'session_count' => 3,
                'timing' => '7:00 PM to 9:00 PM',
                'venue' => 'Virtually via Zoom',
                'duration_hours' => 6,
                'registration_deadline' => '2026-11-24',
                'status' => 'published',
            ],
        );
    }
}
