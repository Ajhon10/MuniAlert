<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class HazardPhoto extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    public function canPreviewOnMap(): bool
    {
        return $this->photo_type === 'incident'
            && ((! $this->authenticity_review_required && $this->review_verdict === null)
                || ($this->reviewed_at && $this->review_verdict === 'accepted_evidence'
                    && $this->reviewed_assessment_version === $this->assessment_version));
    }

    protected function casts(): array
    {
        return ['authenticity_review_required' => 'boolean', 'ai_probability' => 'float', 'ai_assessed_at' => 'datetime', 'assessment_version' => 'integer', 'reviewed_at' => 'datetime', 'reviewed_assessment_version' => 'integer'];
    }
}
