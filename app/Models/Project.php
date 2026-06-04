<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Project extends Model
{
    protected $fillable = [
        'nama_proyek',
        'customer',
        'pic_customer',
        'alamat_customer',
        'email_customer',
        'deadline',
        'status_proyek',
        'created_by',
    ];

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }
}