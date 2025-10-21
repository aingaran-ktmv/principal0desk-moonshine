<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class School extends Model
{
  use SoftDeletes;

  protected $fillable = [
    'school_no',
    'school_census_no',
    'school_name_en',
    'school_name_ta',
    'school_name_si',
    'school_type',
    'school_category',
    'division',
    'zone',
    'district',
    'province',
    'address',
    'phone',
    'email',
    'website',
    'established_year',
    'geo_lat',
    'geo_lng',
    'school_map_url',
    'created_by',
    'updated_by',
    'deleted_by',
  ];
}
