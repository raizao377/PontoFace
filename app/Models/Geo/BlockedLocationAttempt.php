<?php

namespace App\Models\Geo;

use Database\Factories\Geo\BlockedLocationAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'terminal_id', 'latitude', 'longitude', 'accuracy_meters', 'distance_meters', 'reason', 'is_mock_location'])]
class BlockedLocationAttempt extends Model
{
    /** @use HasFactory<BlockedLocationAttemptFactory> */
    use HasFactory;
}
