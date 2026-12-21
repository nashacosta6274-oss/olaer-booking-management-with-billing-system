<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    protected $table = 'tbl_inventory_item';

    protected $guarded = ['id'];
}
