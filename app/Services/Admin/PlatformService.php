<?php

namespace App\Services\Admin;

use App\Models\Branch;
use App\Models\EducationCenter;
use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PlatformService implements PlatformContract
{
    private const PAGE_SIZE = 20;

    public function overview(): array
    {
        return [
            'centers' => EducationCenter::count(),
            'active_centers' => EducationCenter::where('is_active', true)->count(),
            'branches' => Branch::count(),
            'students' => Student::whereNull('archived_at')->count(),
        ];
    }

    public function centers(array $filters): LengthAwarePaginator
    {
        $term = trim($filters['q'] ?? '');

        return $this->directory()
            ->when($term !== '', fn (Builder $query) => $query->whereLike('name', '%'.$term.'%')
                ->orWhereHas('owner', fn (Builder $owner) => $owner->whereLike('name', '%'.$term.'%')))
            ->latest('id')->paginate(self::PAGE_SIZE, page: $filters['page'] ?? 1);
    }

    public function center(int $id): EducationCenter
    {
        return $this->directory()->with('branches:id,center_id,name,is_active')->findOrFail($id);
    }

    private function directory(): Builder
    {
        return EducationCenter::with('owner:id,name')->withCount(['branches', 'members']);
    }
}
