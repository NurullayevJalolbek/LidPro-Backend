<?php

namespace App\Services\Leads;

use App\Enums\LeadSource;
use App\Enums\LeadStage;
use App\Models\Branch;
use App\Models\BranchUser;
use App\Models\EducationCenter;
use App\Models\Lead;
use App\Models\LeadPipeline;
use App\Models\User;
use App\Scopes\BranchScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeadService implements LeadContract
{
    public function options(EducationCenter $center, User $user): array
    {
        $pipelines = LeadPipeline::query()->where('center_id', $center->id);
        if (! (clone $pipelines)->exists()) {
            $pipelines->firstOrCreate(['center_id' => $center->id, 'name' => LeadPipeline::DEFAULT_NAME]);
        }

        $branches = BranchScope::apply(Branch::query(), $center, $user, 'id')->orderBy('name')->get(['id', 'name', 'is_active']);
        $members = $center->members()->wherePivot('is_active', true)->where('users.is_active', true)
            ->get(['users.id', 'users.name'])->map->only(['id', 'name'])->keyBy('id');
        $memberBranches = BranchUser::query()->where('center_id', $center->id)->whereIn('branch_id', $branches->modelKeys())
            ->get(['branch_id', 'user_id'])->groupBy('branch_id');
        $owner = User::query()->whereKey($center->owner_user_id)->where('is_active', true)->first(['id', 'name']);

        return [
            'pipelines' => (clone $pipelines)->orderBy('id')->get(['id', 'name', 'stage_labels']),
            'branches' => $branches->map(function (Branch $branch) use ($owner, $members, $memberBranches): array {
                $options = $memberBranches->get($branch->id, collect())
                    ->map(fn (BranchUser $membership) => $members->get($membership->user_id))->filter();
                if ($owner) {
                    $options->prepend($owner->only(['id', 'name']));
                }

                return [...$branch->only(['id', 'name', 'is_active']), 'assignees' => $options->unique('id')->values()];
            }),
            'stages' => array_map(fn (LeadStage $stage) => ['id' => $stage->value, 'label' => $stage->label()], LeadStage::cases()),
        ];
    }

    public function browse(EducationCenter $center, User $user, array $filters): array
    {
        $pipeline = LeadPipeline::query()->where('center_id', $center->id)->findOrFail($filters['pipeline_id']);
        $query = $this->query($center, $user)->where('pipeline_id', $pipeline->id);
        ($filters['archived'] ?? false) ? $query->whereNotNull('archived_at') : $query->whereNull('archived_at');

        foreach (['source', 'branch_id', 'assignee_id', 'stage'] as $key) {
            if (isset($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }
        if (($search = $filters['search'] ?? '') !== '') {
            $query->where(function (Builder $searchQuery) use ($search): void {
                $literal = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search)).'%';
                foreach (['name', 'phone', 'email'] as $column) {
                    $searchQuery->orWhereRaw("LOWER($column) LIKE ? ESCAPE '!'", [$literal]);
                }
                if (ctype_digit($search) && strlen($search) < 19) {
                    $searchQuery->orWhere('id', $search);
                }
            });
        }

        $query->with(['branch:id,name', 'assignee:id,name'])->latest('received_at')->latest('id');
        if (($filters['view'] ?? 'board') === 'list') {
            return ['list' => $query->paginate($filters['per_page'] ?? 20)];
        }

        $counts = (clone $query)->reorder()->selectRaw('stage, COUNT(*) AS total')->groupBy('stage')->pluck('total', 'stage');
        $columns = [];
        foreach (LeadStage::cases() as $stage) {
            $count = (int) ($counts[$stage->value] ?? 0);
            $columns[] = [
                'stage' => $stage->value,
                'total' => $count,
                'leads' => $count ? (clone $query)->where('stage', $stage)->limit(8)->get() : collect(),
            ];
        }

        return ['columns' => $columns];
    }

    public function find(EducationCenter $center, User $user, int $id): Lead
    {
        return $this->query($center, $user)->with(['branch:id,name', 'assignee:id,name'])->findOrFail($id);
    }

    public function save(EducationCenter $center, User $user, array $input, ?int $id): Lead
    {
        return DB::transaction(function () use ($center, $user, $input, $id): Lead {
            $lead = $id ? $this->query($center, $user)->lockForUpdate()->findOrFail($id) : new Lead([
                'center_id' => $center->id, 'source' => LeadSource::Manual, 'received_at' => now(),
            ]);
            abort_if($lead->archived_at !== null, 409, 'Arxivdagi lidni avval qaytaring.');
            $this->checkBranch($center, $user, $input['branch_id']);
            if (isset($input['assignee_id'])) {
                $this->checkAssignee($center, $input['branch_id'], $input['assignee_id']);
            }

            $lead->fill($input)->save();

            return $lead->load(['branch:id,name', 'assignee:id,name']);
        });
    }

    public function move(EducationCenter $center, User $user, int $id, LeadStage $stage): Lead
    {
        return DB::transaction(function () use ($center, $user, $id, $stage): Lead {
            $lead = $this->query($center, $user)->lockForUpdate()->findOrFail($id);
            abort_if($lead->archived_at !== null, 409, 'Arxivdagi lidni avval qaytaring.');
            $lead->update(['stage' => $stage]);

            return $lead->load(['branch:id,name', 'assignee:id,name']);
        });
    }

    public function accept(EducationCenter $center, User $user, int $id): Lead
    {
        return DB::transaction(function () use ($center, $user, $id): Lead {
            $lead = $this->query($center, $user)->lockForUpdate()->findOrFail($id);
            abort_unless($lead->archived_at === null && $lead->stage === LeadStage::Inbox && $lead->assignee_id === null, 409, 'Bu lid qabul qilib bo‘lingan yoki arxivda.');
            $this->checkBranch($center, $user, $lead->branch_id);
            $this->checkAssignee($center, $lead->branch_id, $user->id);
            $lead->update(['assignee_id' => $user->id, 'stage' => LeadStage::Contact]);

            return $lead->load(['branch:id,name', 'assignee:id,name']);
        });
    }

    public function archive(EducationCenter $center, User $user, int $id, bool $archive): Lead
    {
        return DB::transaction(function () use ($center, $user, $id, $archive): Lead {
            $lead = $this->query($center, $user)->lockForUpdate()->findOrFail($id);
            $lead->update(['archived_at' => $archive ? ($lead->archived_at ?? now()) : null]);

            return $lead->load(['branch:id,name', 'assignee:id,name']);
        });
    }

    public function savePipeline(EducationCenter $center, array $input, ?int $id): LeadPipeline
    {
        return DB::transaction(function () use ($center, $input, $id): LeadPipeline {
            EducationCenter::query()->whereKey($center->id)->lockForUpdate()->firstOrFail();
            $query = LeadPipeline::query()->where('center_id', $center->id);
            $pipeline = $id ? (clone $query)->findOrFail($id) : new LeadPipeline(['center_id' => $center->id]);
            if ($query->where('name', $input['name'])->when($id, fn (Builder $other) => $other->whereKeyNot($id))->exists()) {
                throw ValidationException::withMessages(['name' => 'Bu nomli savdo doskasi mavjud.']);
            }

            $pipeline->fill($input)->save();

            return $pipeline;
        });
    }

    private function query(EducationCenter $center, User $user): Builder
    {
        return BranchScope::apply(Lead::query(), $center, $user);
    }

    private function checkBranch(EducationCenter $center, User $user, int $id): void
    {
        if (! BranchScope::apply(Branch::query(), $center, $user, 'id')->whereKey($id)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['branch_id' => 'Faol va sizga ruxsat berilgan filialni tanlang.']);
        }
    }

    private function checkAssignee(EducationCenter $center, int $branch, int $id): void
    {
        if ($id === (int) $center->owner_user_id && User::query()->whereKey($id)->where('is_active', true)->exists()) {
            return;
        }
        if ($center->members()->whereKey($id)->where('users.is_active', true)->wherePivot('is_active', true)->exists()
            && BranchUser::query()->where(['center_id' => $center->id, 'branch_id' => $branch, 'user_id' => $id])->exists()) {
            return;
        }
        throw ValidationException::withMessages(['assignee_id' => 'Shu filialda ishlaydigan faol xodimni tanlang.']);
    }
}
