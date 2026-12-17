<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    public const ROLES = [
        'owner' => 'Owner',
        'admin_kantor' => 'Admin Kantor',
        'kepala_gudang' => 'Kepala Gudang',
        'sales' => 'Sales',
    ];

    protected $fillable = ['name', 'email', 'password', 'role', 'branch_id', 'is_active', 'must_change_password', 'last_login_at', 'last_login_ip'];

    protected $hidden = ['password', 'remember_token'];

    private int|false|null $employeeId = false;

    protected function casts(): array
    {
        return [
            'password' => 'hashed', 'is_active' => 'boolean', 'must_change_password' => 'boolean',
            'last_login_at' => 'datetime', 'branch_id' => 'integer',
        ];
    }

    /** Karyawan yang tertaut ke akun ini; dasar pembatasan data untuk peran Sales. */
    public function getEmployeeIdAttribute(): ?int
    {
        if ($this->employeeId === false) {
            $this->employeeId = DB::table('employees')->where('user_id', $this->id)->value('id');
        }

        return $this->employeeId;
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role];
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    }
}
