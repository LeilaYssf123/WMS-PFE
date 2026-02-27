<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'companyName',
        'deliveryAddress',
        'billingAddress',
        'email',
        'phone',
    ];
    public function orders()
{
    return $this->hasMany(CustomerOrder::class);
}
}
