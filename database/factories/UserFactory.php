<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * รหัสผ่านเริ่มต้นสำหรับ Factory
     */
    protected static ?string $password;

    /**
     * ข้อมูลผู้ใช้สำหรับการทดสอบ
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $username = fake()->unique()->userName();

        return [
            'name' => fake()->name(),
            'username' => $username,
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::MANAGEMENT_ADMIN,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * แอดมิน
     */
    public function systemAdmin(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::SYSTEM_ADMIN,
        ]);
    }

    /**
     * ผู้จัดการสอบ
     */
    public function managementAdmin(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::MANAGEMENT_ADMIN,
        ]);
    }

    public function questionCommittee(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::QUESTION_COMMITTEE,
        ]);
    }

    /**
     * ผู้บริหาร
     */
    public function executive(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::EXECUTIVE,
        ]);
    }

    /**
     * บัญชีที่ถูกระงับ
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }

    /**
     * อีเมลยังไม่ได้ยืนยัน
     */
    public function unverified(): static
    {
        return $this->state(fn (): array => [
            'email_verified_at' => null,
        ]);
    }
}
