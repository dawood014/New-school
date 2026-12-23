<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'school_id',
        'name',
        'email',
        'phone',
        'photo_path',
        'password',
        'status',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function parentGuardian(): HasOne
    {
        return $this->hasOne(ParentGuardian::class);
    }

    public function hasRole(string|array $roles): bool
    {
        $slugs = is_array($roles) ? $roles : [$roles];

        return in_array($this->role?->slug, $slugs, true);
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        return $this->role?->permissions->contains('slug', $permission) ?? false;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function photoPath(): ?string
    {
        if ($this->photo_path) {
            return $this->photo_path;
        }

        $this->loadMissing(['student', 'teacher']);

        return $this->student?->photo_path ?: $this->teacher?->photo_path;
    }

    public function photoUrl(): ?string
    {
        $path = $this->photoPath();

        return $path ? asset('storage/'.$path) : null;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $letters = collect($parts)
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $letters !== '' ? $letters : 'U';
    }
}
