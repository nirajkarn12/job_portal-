<?php

namespace App\Grids;

class JobApplicationGrid
{
    public static function headers(): array
    {
        return [
            'job.title' => 'Vacancy',
            'user.name' => 'Candidate',
            'status' => 'Status',
            'submitted_at' => 'Applied',
            'resume_original_name' => 'Resume',
        ];
    }
}
