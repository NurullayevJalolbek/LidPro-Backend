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
    private const COLUMN_SIZE = 8;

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
            'pipelines' => (clone $pipelines)->with(['inboxUsers' => fn ($users) => $users->select('users.id')
                ->when(! $center->isOwnedBy($user), fn ($query) => $query->where('users.id', $user->id))])
                ->orderBy('id')->get(['id', 'name', 'stage_labels', 'layout'])
                ->map(fn (LeadPipeline $pipeline) => [
                    ...$pipeline->only(['id', 'name', 'layout']),
                    'stage_labels' => array_replace($pipeline->stage_labels ?? [], [LeadStage::Inbox->value => LeadStage::Inbox->label()]),
                    'can_view_inbox' => $center->isOwnedBy($user) || $pipeline->inboxUsers->isNotEmpty(),
                    'inbox_user_ids' => $center->isOwnedBy($user) ? $pipeline->inboxUsers->modelKeys() : null,
                ]),
            'inbox_owner_id' => $center->isOwnedBy($user) ? $user->id : null,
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
        if (isset($filters['stage'])) {
            $this->checkStage($pipeline, $filters['stage']);
        }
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

        $stages = $pipeline->stageIds();
        if (isset($filters['only_stages'])) {
            if (array_diff($filters['only_stages'], $stages)) {
                throw ValidationException::withMessages(['only_stages' => 'Doska bosqichlarini tekshiring.']);
            }
            $stages = array_intersect($stages, $filters['only_stages']);
            $query->whereIn('stage', $stages);
        }

        $counts = (clone $query)->reorder()->selectRaw('stage, COUNT(*) AS total')->groupBy('stage')->pluck('total', 'stage');
        $columns = [];
        foreach ($stages as $stage) {
            $count = (int) ($counts[$stage] ?? 0);
            $last = max(1, (int) ceil($count / self::COLUMN_SIZE));
            $page = min($last, (int) ($filters['column_pages'][$stage] ?? 1));
            $columns[] = [
                'page' => $page,
                'last_page' => $last,
                'stage' => $stage,
                'total' => $count,
                'leads' => $count ? (clone $query)->where('stage', $stage)->forPage($page, self::COLUMN_SIZE)->get() : collect(),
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

            $this->checkDestination($center, $user, $this->pipeline($center, $input['pipeline_id']), $input['stage']);
            $lead->fill($input)->save();

            return $lead->load(['branch:id,name', 'assignee:id,name']);
        });
    }

    public function move(EducationCenter $center, User $user, int $id, string $stage): Lead
    {
        return DB::transaction(function () use ($center, $user, $id, $stage): Lead {
            $lead = $this->query($center, $user)->lockForUpdate()->findOrFail($id);
            abort_if($lead->archived_at !== null, 409, 'Arxivdagi lidni avval qaytaring.');
            $this->checkDestination($center, $user, $this->pipeline($center, $lead->pipeline_id), $stage);
            $lead->update(['stage' => $stage]);

            return $lead->load(['branch:id,name', 'assignee:id,name']);
        });
    }

    public function accept(EducationCenter $center, User $user, int $id): Lead
    {
        return DB::transaction(function () use ($center, $user, $id): Lead {
            $lead = $this->query($center, $user)->lockForUpdate()->findOrFail($id);
            abort_unless($lead->archived_at === null && $lead->stage === LeadStage::Inbox->value && $lead->assignee_id === null, 409, 'Bu lid qabul qilib bo‘lingan yoki arxivda.');
            $this->checkBranch($center, $user, $lead->branch_id);
            $this->checkAssignee($center, $lead->branch_id, $user->id);
            $lead->update(['assignee_id' => $user->id, 'stage' => $this->pipeline($center, $lead->pipeline_id)->acceptanceStage()]);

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

            $order = $input['layout']['order'] ?? $pipeline->stageIds();
            $target = $input['layout']['accept'] ?? $pipeline->acceptanceStage();
            $labels = array_replace($pipeline->stage_labels ?? [], $input['stage_labels'] ?? []);
            if (array_diff($pipeline->stageIds(), $order) || ($order[0] ?? null) !== LeadStage::Inbox->value
                || ! in_array($target, $order, true) || $target === LeadStage::Inbox->value
                || array_diff(array_keys($labels), $order) || array_diff(array_keys($input['layout']['colors'] ?? []), $order)) {
                throw ValidationException::withMessages(['layout' => 'Doska o‘zgargan yoki tartib noto‘g‘ri. Sahifani yangilang.']);
            }
            foreach ($order as $key) {
                if (! LeadStage::tryFrom($key) && (! preg_match('/^s_[a-f0-9]{16}$/D', $key) || trim($labels[$key] ?? '') === '')) {
                    throw ValidationException::withMessages(['stage_labels' => 'Yangi voronka nomini kiriting.']);
                }
            }
            $labels[LeadStage::Inbox->value] = LeadStage::Inbox->label();
            $input['stage_labels'] = $labels;
            $ids = $input['inbox_user_ids'] ?? null;
            unset($input['inbox_user_ids']);
            $pipeline->fill($input)->save();

            if ($ids !== null) {
                $eligible = $center->members()->wherePivot('is_active', true)->where('users.is_active', true)
                    ->where('users.id', '!=', $center->owner_user_id)->whereIn('users.id', $ids)
                    ->whereIn('users.id', BranchUser::query()->select('user_id')->where('center_id', $center->id)
                        ->whereHas('branch', fn (Builder $branches) => $branches->where('is_active', true)));
                if ($eligible->count() !== count($ids)) {
                    throw ValidationException::withMessages(['inbox_user_ids' => 'Shu markazning faol filialidagi xodimlarni tanlang.']);
                }
                $pipeline->inboxUsers()->sync($ids);
            }

            return $pipeline;
        });
    }

    public function assign(EducationCenter $center, User $user, array $input): int
    {
        return DB::transaction(function () use ($center, $user, $input): int {
            $pipeline = $this->pipeline($center, $input['pipeline_id']);
            $leads = $this->query($center, $user)->where('pipeline_id', $pipeline->id)
                ->whereKey($input['ids'])->orderBy('id')->lockForUpdate()->get();
            abort_unless($leads->count() === count($input['ids']), 404);
            foreach ($leads->pluck('branch_id')->unique() as $branch) {
                $this->checkBranch($center, $user, $branch);
                $this->checkAssignee($center, $branch, $input['assignee_id']);
            }
            foreach ($leads as $lead) {
                abort_if($lead->archived_at || $lead->assignee_id || $lead->stage !== LeadStage::Inbox->value, 409, 'Lid holati o‘zgardi. Doskani yangilang.');
                $lead->update(['assignee_id' => $input['assignee_id'], 'stage' => $pipeline->acceptanceStage()]);
            }

            return $leads->count();
        });
    }

    private function pipeline(EducationCenter $center, int $id): LeadPipeline
    {
        return LeadPipeline::query()->where('center_id', $center->id)->findOrFail($id);
    }

    private function checkStage(LeadPipeline $pipeline, string $stage): void
    {
        if (! in_array($stage, $pipeline->stageIds(), true)) {
            throw ValidationException::withMessages(['stage' => 'Ushbu doskadagi voronkani tanlang.']);
        }
    }

    private function query(EducationCenter $center, User $user): Builder
    {
        $query = BranchScope::apply(Lead::query(), $center, $user);
        if (! $center->isOwnedBy($user)) {
            $query->where(fn (Builder $visible) => $visible->where('stage', '!=', LeadStage::Inbox->value)
                ->orWhereIn('pipeline_id', DB::table('lead_inbox_users')->select('pipeline_id')->where('user_id', $user->id)));
        }

        return $query;
    }

    private function checkDestination(EducationCenter $center, User $user, LeadPipeline $pipeline, string $stage): void
    {
        $this->checkStage($pipeline, $stage);
        if ($stage === LeadStage::Inbox->value && ! $center->isOwnedBy($user)) {
            abort_unless($pipeline->inboxUsers()->whereKey($user->id)->exists(), 403);
        }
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
