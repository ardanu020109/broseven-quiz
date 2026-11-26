<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionCategory extends Model
{
    // teacher_id selalu diisi dari pengguna login (tidak pernah dari input request).
    protected $fillable = ['teacher_id', 'name'];

    public function packages(): HasMany
    {
        return $this->hasMany(QuestionPackage::class, 'category_id');
    }
}
