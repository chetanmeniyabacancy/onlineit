<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'created_by',
        'name',
        'slug',
        'repository_full_name',
        'staging_branch',
        'production_branch',
        'jenkins_job_staging',
        'jenkins_job_production',
        'description',
        'environments',
    ];

    protected $casts = [
        'environments' => 'array',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['granted_by'])
            ->withTimestamps();
    }

    public function builds(): HasMany
    {
        return $this->hasMany(Build::class);
    }

    public function effectiveEnvironments(): array
    {
        if (is_array($this->environments) && count($this->environments) > 0) {
            return $this->environments;
        }

        return [
            [
                'name' => 'staging',
                'branch' => $this->staging_branch,
                'deploy_provider' => 'jenkins',
                'vercel_project_id' => null,
                'vercel_team_id' => null,
                'render_owner_id' => null,
                'render_service_id' => null,
                'jenkins_job' => $this->jenkins_job_staging,
                'server_host' => null,
                'server_path' => null,
                'deploy_command' => null,
            ],
            [
                'name' => 'production',
                'branch' => $this->production_branch,
                'deploy_provider' => 'jenkins',
                'vercel_project_id' => null,
                'vercel_team_id' => null,
                'render_owner_id' => null,
                'render_service_id' => null,
                'jenkins_job' => $this->jenkins_job_production,
                'server_host' => null,
                'server_path' => null,
                'deploy_command' => null,
            ],
        ];
    }
}
