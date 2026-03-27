<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Build extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'triggered_by',
        'environment',
        'provider',
        'status',
        'jenkins_build_number',
        'external_deployment_id',
        'external_project',
        'jenkins_job',
        'jenkins_url',
        'console_output',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function triggerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }
}
