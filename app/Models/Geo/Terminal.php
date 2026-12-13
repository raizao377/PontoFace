<?php

namespace App\Models\Geo;

use Database\Factories\Geo\TerminalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'latitude', 'longitude', 'radius_meters', 'maximum_accuracy_meters', 'active'])]
class Terminal extends Model
{
    /** @use HasFactory<TerminalFactory> */
    use HasFactory;
}
