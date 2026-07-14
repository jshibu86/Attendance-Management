<?php

namespace App\cms\configuration\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $fillable = [
        'company_name',
        'email',
        'phone',
        'website',
        'address_line_1',
        'address_line_2',
        'city',
        'state',
        'country',
        'postal_code',
        'about',
        'logo_path',
    ];

    public static function current(): self
    {
        return static::firstOrCreate([], ['company_name' => config('app.name', 'Attendance CMS')]);
    }
}
