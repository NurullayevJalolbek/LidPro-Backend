<?php

namespace App\Services\Leads;

use App\Enums\LeadSource;
use App\Enums\LeadStage;
use App\Models\Branch;
use App\Models\EducationCenter;
use App\Models\Lead;
use App\Models\MetaLeadConnection;
use App\Models\MetaLeadDelivery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class MetaLeads
{
    public const MAX_ATTEMPTS = 8;

    public function __construct(private MetaGraph $graph) {}

    public function settings(EducationCenter $center): array
    {
        $connections = MetaLeadConnection::query()->where('center_id', $center->id)
            ->withCount([
                'deliveries as pending_count' => fn ($query) => $query->whereNull('processed_at')->where('attempts', '<', self::MAX_ATTEMPTS),
                'deliveries as failed_count' => fn ($query) => $query->whereNull('processed_at')->where('attempts', '>=', self::MAX_ATTEMPTS),
            ])->orderBy('id')->get();

        return [
            'configured' => $this->graph->configured(),
            'callback_url' => config('services.meta_leads.callback_url') ?: rtrim(config('app.url'), '/').'/api/v1/webhooks/meta/leads',
            'connections' => $connections->map(fn (MetaLeadConnection $connection) => [
                ...$connection->only(['id', 'page_id', 'page_name', 'form_id', 'branch_id', 'pipeline_id', 'enabled',
                    'last_received_at', 'pending_count', 'failed_count']),
                'last_error' => $connection->deliveries()->whereNull('processed_at')->whereNotNull('last_error')
                    ->latest('updated_at')->value('last_error'),
            ]),
        ];
    }

    public function connect(EducationCenter $center, array $input): void
    {
        abort_unless($this->graph->configured(), 503, 'Serverda Meta ilovasi sozlanmagan.');
        $page = $input['page_id'];
        $token = $input['page_token'];
        $form = $input['form_id'] ?? null;

        try {
            $name = $this->graph->verifyPage($page, $token, $form);
        } catch (MetaLeadException $e) {
            throw ValidationException::withMessages(['page_token' => $e->getMessage()]);
        }

        DB::transaction(function () use ($center, $page, $name, $token, $form, $input): void {
            $connection = MetaLeadConnection::query()->firstOrCreate(['page_id' => $page], [
                'center_id' => $center->id, 'page_name' => $name,
                'branch_id' => $input['branch_id'], 'pipeline_id' => $input['pipeline_id'],
            ]);
            $connection = MetaLeadConnection::query()->lockForUpdate()->findOrFail($connection->id);
            if ((int) $connection->center_id !== $center->id) {
                throw ValidationException::withMessages(['page_id' => 'Bu sahifa boshqa ish maydoniga ulangan.']);
            }

            try {
                $this->graph->subscribe($page, $token);
            } catch (MetaLeadException $e) {
                throw ValidationException::withMessages(['page_token' => $e->getMessage()]);
            }

            $connection->update(['page_name' => $name, 'page_token' => $token, 'enabled' => true,
                'form_id' => $form, 'branch_id' => $input['branch_id'], 'pipeline_id' => $input['pipeline_id']]);
        });
    }

    public function disconnect(EducationCenter $center, int $id): void
    {
        MetaLeadConnection::query()->where('center_id', $center->id)->findOrFail($id)
            ->update(['enabled' => false, 'page_token' => null]);
    }

    public function retry(EducationCenter $center, int $id): void
    {
        $connection = MetaLeadConnection::query()->where('center_id', $center->id)->findOrFail($id);
        abort_unless($connection->enabled, 409, 'Avval Meta sahifasini qayta ulang.');
        $connection->deliveries()->whereNull('processed_at')->where(function ($query): void {
            $query->whereNotNull('last_error')->orWhere(fn ($expired) => $expired
                ->where('attempts', '>=', self::MAX_ATTEMPTS)->where('available_at', '<=', now()));
        })
            ->update(['attempts' => 0, 'available_at' => now(), 'last_error' => null]);
    }

    public function verifyChallenge(mixed $mode, mixed $token, mixed $challenge): ?string
    {
        $expected = (string) config('services.meta_leads.verify_token');

        return $expected !== '' && $mode === 'subscribe' && is_string($token) && hash_equals($expected, $token)
            && is_string($challenge) && preg_match('/^[0-9]{1,50}$/D', $challenge)
            ? $challenge : null;
    }

    public function signed(string $body, mixed $signature): bool
    {
        $secret = (string) config('services.meta_leads.app_secret');

        return $secret !== '' && is_string($signature)
            && hash_equals('sha256='.hash_hmac('sha256', $body, $secret), $signature);
    }

    public function receive(array $payload): void
    {
        if (($payload['object'] ?? null) !== 'page' || ! is_array($payload['entry'] ?? null)) {
            return;
        }

        foreach ($payload['entry'] as $entry) {
            $pageId = $this->id(data_get($entry, 'id'));
            $changes = data_get($entry, 'changes', []);
            if (! $pageId || ! is_array($changes)) {
                continue;
            }
            $connection = MetaLeadConnection::query()->where('page_id', $pageId)->where('enabled', true)->first();
            if (! $connection) {
                continue;
            }
            foreach ($changes as $change) {
                $leadId = $this->id(data_get($change, 'value.leadgen_id'));
                $formId = $this->id(data_get($change, 'value.form_id'));
                $eventPage = $this->id(data_get($change, 'value.page_id'));
                if (data_get($change, 'field') !== 'leadgen' || ! $leadId || ($eventPage && $eventPage !== $pageId)
                    || ($connection->form_id && $formId && $connection->form_id !== $formId)) {
                    continue;
                }

                $delivery = MetaLeadDelivery::query()->firstOrCreate(['lead_id' => $leadId], [
                    'connection_id' => $connection->id, 'form_id' => $formId, 'available_at' => now(),
                    'platform' => LeadSource::fromMeta(data_get($change, 'value.platform'))->value,
                ]);
                if ($delivery->wasRecentlyCreated) {
                    $connection->update(['last_received_at' => now()]);
                }
            }
        }
    }

    public function process(): int
    {
        if (! $this->graph->configured()) {
            return 0;
        }

        $ready = MetaLeadDelivery::query()->whereNull('processed_at')->where('attempts', '<', self::MAX_ATTEMPTS)
            ->where('available_at', '<=', now())->whereHas('connection', fn ($query) => $query->where('enabled', true))
            ->orderBy('available_at')->orderBy('id')->limit(20)->get();
        $processed = 0;
        foreach ($ready as $delivery) {
            $processed += (int) $this->processDelivery($delivery);
        }

        return $processed;
    }

    private function processDelivery(MetaLeadDelivery $delivery): bool
    {
        $attempt = (int) $delivery->attempts + 1;
        $claim = MetaLeadDelivery::query()->whereKey($delivery->id)->where('attempts', $delivery->attempts)
            ->whereNull('processed_at')->where('available_at', '<=', now());
        if (! $claim->update(['attempts' => $attempt, 'available_at' => now()->addMinutes(5), 'last_error' => null])) {
            return false;
        }

        $connection = $delivery->connection()->first();
        if (! $connection?->enabled || ! $connection->page_token) {
            return false;
        }

        try {
            $data = $this->graph->lead($delivery->lead_id, $connection->page_token);

            return $this->store($delivery, $connection, $data, $attempt);
        } catch (MetaLeadException $e) {
            MetaLeadDelivery::query()->whereKey($delivery->id)->where('attempts', $attempt)->whereNull('processed_at')->update([
                'last_error' => mb_substr($e->getMessage(), 0, 190),
                'available_at' => now()->addMinutes(min(240, 2 ** $attempt)),
            ]);

            return false;
        }
    }

    private function store(MetaLeadDelivery $delivery, MetaLeadConnection $connection, array $data, int $attempt): bool
    {
        if ($this->id($data['id'] ?? null) !== $delivery->lead_id || ! is_array($data['field_data'] ?? null)) {
            throw new MetaLeadException('Meta kutilgan lid ma’lumotlarini qaytarmadi.');
        }

        $form = $this->id($data['form_id'] ?? null) ?? $delivery->form_id;
        $answers = [];
        foreach (array_slice($data['field_data'], 0, 100) as $field) {
            $name = data_get($field, 'name');
            $values = data_get($field, 'values');
            if (is_string($name) && $name !== '' && is_array($values)) {
                $answers[mb_substr($name, 0, 180)] = array_values(array_map(
                    fn (string $value) => mb_substr($value, 0, 1500), array_filter(array_slice($values, 0, 20), 'is_string')));
            }
        }
        $name = $answers['full_name'][0] ?? trim(($answers['first_name'][0] ?? '').' '.($answers['last_name'][0] ?? ''));
        $source = LeadSource::fromMeta($data['platform'] ?? $delivery->platform);
        $received = now();
        if (is_string($data['created_time'] ?? null)) {
            try {
                $received = CarbonImmutable::parse($data['created_time'])->utc();
            } catch (InvalidArgumentException) {
                // Keep the receipt timestamp if Meta omitted a valid submission time.
            }
        }

        return DB::transaction(function () use ($connection, $delivery, $form, $answers, $name, $source, $received, $data, $attempt): bool {
            $current = MetaLeadConnection::query()->lockForUpdate()->find($connection->id);
            $claimed = MetaLeadDelivery::query()->lockForUpdate()->find($delivery->id);
            if (! $current?->enabled || ! $claimed || (int) $claimed->attempts !== $attempt || $claimed->processed_at !== null) {
                return false;
            }
            if ($current->form_id === null || $current->form_id === $form) {
                if (! Branch::query()->whereKey($current->branch_id)->where('is_active', true)->exists()
                    || ! EducationCenter::query()->whereKey($current->center_id)->where('is_active', true)->exists()) {
                    throw new MetaLeadException('Meta uchun tanlangan filial yoki ish maydoni faol emas.');
                }
                Lead::query()->firstOrCreate(['meta_lead_id' => $delivery->lead_id], [
                    'center_id' => $current->center_id, 'branch_id' => $current->branch_id, 'pipeline_id' => $current->pipeline_id,
                    'stage' => LeadStage::Inbox->value, 'source' => $source, 'meta_form_id' => $form,
                    'meta_ad_id' => $this->id($data['ad_id'] ?? null), 'answers' => $answers,
                    'name' => $name === '' ? null : mb_substr($name, 0, 180),
                    'phone' => mb_substr($answers['phone_number'][0] ?? '', 0, 45) ?: null,
                    'email' => mb_substr($answers['email'][0] ?? '', 0, 255) ?: null,
                    'received_at' => $received,
                ]);
            }
            $claimed->update(['processed_at' => now(), 'last_error' => null]);

            return true;
        });
    }

    private function id(mixed $value): ?string
    {
        return (is_string($value) || is_int($value)) && preg_match('/^[0-9]{1,40}$/D', (string) $value) ? (string) $value : null;
    }
}
