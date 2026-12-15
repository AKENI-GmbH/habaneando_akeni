<?php

namespace App\Models;

use App\Services\Abo\AboTarif;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipUpgrade extends Model
{
    protected $fillable = ['membership_id', 'von_umfang', 'nach_umfang', 'von_preis_cent', 'nach_preis_cent', 'gilt_ab'];

    protected $casts = ['von_preis_cent' => 'integer', 'nach_preis_cent' => 'integer', 'gilt_ab' => 'date'];

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function getVonPreisAttribute(): string
    {
        return AboTarif::euro($this->von_preis_cent);
    }

    public function getNachPreisAttribute(): string
    {
        return AboTarif::euro($this->nach_preis_cent);
    }
}
