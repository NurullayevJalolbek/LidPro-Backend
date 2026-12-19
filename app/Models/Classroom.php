<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['center_id', 'branch_id', 'name', 'capacity', 'equipment'])]
class Classroom extends Model {}
