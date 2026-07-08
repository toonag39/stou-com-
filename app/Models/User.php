<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;
    use SoftDeletes;

    /**
     * ฟิลด์ที่อนุญาตให้บันทึกผ่าน Mass Assignment
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'is_active',
        'last_login_at',
        'last_login_ip',
    ];

    /**
     * ฟิลด์ที่ไม่ควรถูกส่งออกเป็นข้อมูลทั่วไป
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * กำหนดชนิดข้อมูลอัตโนมัติ
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * ตรวจสอบว่าผู้ใช้มีบทบาทตามที่ระบุหรือไม่
     */
    public function hasRole(UserRole|string $role): bool
    {
        $roleValue = $role instanceof UserRole
            ? $role->value
            : $role;

        return $this->role?->value === $roleValue;
    }

    /**
     * System Admin หรือ Management Admin
     */
    public function canOperateCommandCenter(): bool
    {
        return $this->role?->canOperateCommandCenter() ?? false;
    }

    public function canAnswerQuestions(): bool
    {
        return $this->role?->canAnswerQuestions() ?? false;
    }

    /**
     * เฉพาะ System Admin เท่านั้น
     */
    public function canForceDelete(): bool
    {
        return $this->role?->canForceDelete() ?? false;
    }
}
