<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    protected $table = 'brand';
    public $timestamps = false;
    protected $fillable = ['name', 'entry_date'];

    protected $casts = [
        'entry_date' => 'datetime',
    ];

    public function models()
    {
        return $this->hasMany(ItemModel::class, 'brand_id');
    }

    public function items()
    {
        return $this->hasMany(Item::class, 'brand_id');
    }
}
