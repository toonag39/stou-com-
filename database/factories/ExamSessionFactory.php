<?php

namespace Database\Factories;

use App\Enums\ExamSessionStatus;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<ExamSession>
 */
class ExamSessionFactory extends Factory
{
    protected $model = ExamSession::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startTime = now()->addDay()->setTime(9, 0);

        return [
            'academic_year' => '2569',
            'semester' => 'ภาคต้น',
            'exam_type' => 'สอบไล่',
            'display_title' => 'การสอบออนไลน์ มสธ. ภาคต้น 2569',
            'exam_date' => $startTime->toDateString(),
            'round_name' => 'รอบเช้า',
            'start_time' => $startTime,
            'end_time' => $startTime->copy()->addHours(3),
            'submission_end_time' => $startTime->copy()->addHours(3)->addMinutes(30),
            'status' => ExamSessionStatus::DRAFT,
            'viewer_shared_password_hash' => Hash::make('ViewerPass123'),
            'created_by' => User::factory(),
            'updated_by' => User::factory(),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => ExamSessionStatus::ACTIVE,
        ]);
    }

    public function paused(): static
    {
        return $this->state(fn (): array => [
            'status' => ExamSessionStatus::PAUSED,
        ]);
    }

    public function ended(): static
    {
        return $this->state(fn (): array => [
            'status' => ExamSessionStatus::ENDED,
        ]);
    }
}
