<?php

namespace App\Services\Leads;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class MetaGraph
{
    public function configured(): bool
    {
        return preg_match('/^[0-9]+$/D', (string) config('services.meta_leads.app_id')) === 1
            && filled(config('services.meta_leads.app_secret'))
            && filled(config('services.meta_leads.verify_token'))
            && preg_match('/^v[0-9]+\.[0-9]+$/D', (string) config('services.meta_leads.version')) === 1;
    }

    public function verifyPage(string $pageId, string $token, ?string $formId): string
    {
        $appId = (string) config('services.meta_leads.app_id');
        $secret = (string) config('services.meta_leads.app_secret');
        $debug = $this->request('GET', 'debug_token', $appId.'|'.$secret, ['input_token' => $token])['data'] ?? [];
        $scopes = $debug['scopes'] ?? [];
        if (($debug['is_valid'] ?? false) !== true || (string) ($debug['app_id'] ?? '') !== $appId
            || ($debug['type'] ?? null) !== 'PAGE' || ! is_array($scopes)
            || ! in_array('leads_retrieval', $scopes, true) || ! in_array('pages_manage_metadata', $scopes, true)) {
            throw new MetaLeadException('Shu Meta ilovasiga tegishli, lid olish va Page obunasini boshqarish huquqi bor Page token kiriting.');
        }

        $page = $this->request('GET', 'me', $token, ['fields' => 'id,name']);
        if ((string) ($page['id'] ?? '') !== $pageId || ! is_string($page['name'] ?? null)) {
            throw new MetaLeadException('Page ID token tegishli bo‘lgan Facebook sahifasiga mos kelmadi.');
        }
        if ($formId !== null) {
            $form = $this->request('GET', $formId, $token, ['fields' => 'id,page_id']);
            if ((string) ($form['page_id'] ?? '') !== $pageId || (string) ($form['id'] ?? '') !== $formId) {
                throw new MetaLeadException('Instant Form tanlangan Facebook sahifasiga tegishli bo‘lishi kerak.');
            }
        }

        return mb_substr($page['name'], 0, 180);
    }

    public function subscribe(string $pageId, string $token): void
    {
        $success = $this->request('POST', $pageId.'/subscribed_apps', $token, ['subscribed_fields' => 'leadgen'])['success'] ?? false;
        if (! in_array($success, [true, 'true'], true)) {
            throw new MetaLeadException('Meta Page obunasini tasdiqlamadi.');
        }
    }

    public function lead(string $leadId, string $token): array
    {
        $fields = 'id,created_time,form_id,ad_id,field_data';
        try {
            return $this->request('GET', $leadId, $token, ['fields' => $fields.',platform']);
        } catch (MetaGraphException $e) {
            if ($e->providerCode !== 100) {
                throw $e;
            }

            return $this->request('GET', $leadId, $token, ['fields' => $fields]);
        }
    }

    private function request(string $method, string $path, string $token, array $fields): array
    {
        if (! $this->configured()) {
            throw new MetaLeadException('Serverda Meta ilovasi sozlanmagan.');
        }

        $url = 'https://graph.facebook.com/'.config('services.meta_leads.version').'/'.$path;
        $client = Http::acceptJson()->withToken($token)->withOptions(['allow_redirects' => false])
            ->connectTimeout(4)->timeout(10);
        if ($path !== 'debug_token') {
            $fields['appsecret_proof'] = hash_hmac('sha256', $token, (string) config('services.meta_leads.app_secret'));
        }

        try {
            $response = $method === 'GET' ? $client->get($url, $fields) : $client->asForm()->post($url, $fields);
        } catch (ConnectionException) {
            throw new MetaLeadException('Meta serveriga ulanish vaqti tugadi.');
        }

        if ($response->failed() || ! $response->successful() || $response->json('error') !== null || ! is_array($response->json())) {
            throw new MetaGraphException((int) $response->json('error.code', 0), $response->status());
        }

        return $response->json();
    }
}
