<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'password',
        'github_id',
        'github_username',
        'github_token',
        'selected_repo_full_name',
        'selected_repo_branch',
        'staging_branch',
        'production_branch',
        'local_staging_path',
        'local_production_path',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'github_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function ownedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'created_by');
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)
            ->withPivot(['granted_by'])
            ->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    public function isDeveloper(): bool
    {
        return $this->role === 'developer';
    }

    public function isEndUser(): bool
    {
        return $this->role === 'user';
    }

    public function canAccessProject(Project $project): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($project->created_by === $this->id) {
            return true;
        }

        return $this->projects()->whereKey($project->id)->exists();
    }

    public function canManageProject(Project $project): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isStaff()) {
            return $this->canAccessProject($project);
        }

        if ($this->isEndUser()) {
            return $project->created_by === $this->id;
        }

        return false;
    }

    public function canTriggerBuild(Project $project): bool
    {
        return $this->canAccessProject($project);
    }
}
