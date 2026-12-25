<?php

namespace App\Services\CareerPassport;

use App\Models\User;

class CareerReadinessService
{
    /**
     * @return array{score: int, factors: list<array{label: string, earned: int, maximum: int, suggestion: string}>}
     */
    public function assess(User $user): array
    {
        $profile = $user->candidateProfile;
        $skills = $profile?->skills ?? [];
        $education = $profile?->education ?? [];
        $experience = $profile?->experience ?? [];

        $factors = [
            $this->factor('Professional headline', filled($user->headline) ? 5 : 0, 5, 'Add a short professional headline.'),
            $this->factor('Location', filled($user->location) ? 5 : 0, 5, 'Add your current location.'),
            $this->factor('Profile summary', filled($user->bio) ? 10 : 0, 10, 'Write a concise professional summary.'),
            $this->factor(
                'Skills',
                min(count($skills), 5) * 4,
                20,
                'Add up to five relevant skills to describe your strengths.',
            ),
            $this->factor('Education', count($education) > 0 ? 20 : 0, 20, 'Add at least one education record.'),
            $this->factor('Work experience', count($experience) > 0 ? 20 : 0, 20, 'Add work experience or relevant projects.'),
            $this->factor(
                'Career interests',
                filled($profile?->career_interests) ? 10 : 0,
                10,
                'Describe the roles or career direction you are interested in.',
            ),
            $this->factor(
                'Resume',
                $user->resumeMedia() || filled($user->resume_path) || filled($user->resume_url) ? 10 : 0,
                10,
                'Add a current resume to your profile.',
            ),
        ];

        return [
            'score' => array_sum(array_column($factors, 'earned')),
            'factors' => $factors,
        ];
    }

    /**
     * @return array{label: string, earned: int, maximum: int, suggestion: string}
     */
    private function factor(string $label, int $earned, int $maximum, string $suggestion): array
    {
        return [
            'label' => $label,
            'earned' => $earned,
            'maximum' => $maximum,
            'suggestion' => $earned === $maximum ? 'Complete' : $suggestion,
        ];
    }
}
