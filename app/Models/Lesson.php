<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['center_id', 'branch_id', 'room_id', 'group_id', 'teacher_id', 'subject', 'day', 'start', 'end'])]
class Lesson extends Model
{
    use SoftDeletes;
}
