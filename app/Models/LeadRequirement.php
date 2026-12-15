<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadRequirement extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lead_requirements';
    protected $primaryKey = 'lead_requirements_id';

    protected $fillable = [
        'name',
        'pricing_type',
        'requires_support1_approval',
        'status',
    ];

    protected $casts = [
        'requires_support1_approval' => 'boolean',
    ];

    public function leads()
    {
        return $this->hasMany(Lead::class, 'lead_requirement_id', 'lead_requirements_id');
    }

    public function prices()
    {
        return $this->hasMany(LeadRequirementPrice::class, 'lead_requirement_id', 'lead_requirements_id');
    }
}
