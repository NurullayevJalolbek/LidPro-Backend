<?php

namespace App\Services\Crm;

use App\Models\EducationCenter;
use App\Models\Position;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PositionService implements PositionContract
{
    public function index(EducationCenter $center): Collection
    {
        return $center->positions()->withCount('staff')->latest('id')->get();
    }

    public function save(EducationCenter $center, array $input, ?int $id = null): Position
    {
        try {
            $position = $id === null ? $center->positions()->make() : $center->positions()->findOrFail($id);
            $position->fill($input)->save();

            return $position->loadCount('staff');
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Bu nomdagi lavozim mavjud.']);
        }
    }

    public function delete(EducationCenter $center, int $id): void
    {
        DB::transaction(function () use ($center, $id): void {
            $position = $center->positions()->lockForUpdate()->findOrFail($id);
            if ($position->staff()->exists()) {
                throw ValidationException::withMessages([
                    'position' => 'Bu lavozim xodimlarga biriktirilgan. Avval ularning lavozimini o‘zgartiring.',
                ]);
            }

            $position->delete();
        });
    }
}
