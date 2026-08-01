<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemModel extends Model
{
    protected $table = 'models';
    public $timestamps = false;
    protected $fillable = ['brand_id', 'name', 'entry_date'];

    protected $casts = [
        'entry_date' => 'datetime',
    ];

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function items()
    {
        return $this->hasMany(Item::class, 'model_id');
    }
}
