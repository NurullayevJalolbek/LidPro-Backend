<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\Leads\MetaLeads;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use JsonException;

class MetaLeadWebhookController
{
    public function __construct(private MetaLeads $meta) {}

    public function verify(Request $request): Response
    {
        $challenge = $this->meta->verifyChallenge(
            $request->query('hub_mode'),
            $request->query('hub_verify_token'),
            $request->query('hub_challenge'),
        );
        abort_if($challenge === null, 403);

        return response($challenge, 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }

    public function receive(Request $request): Response
    {
        $body = $request->getContent();
        abort_if(strlen($body) > 1048576, 413);
        abort_unless($this->meta->signed($body, $request->header('X-Hub-Signature-256')), 403);

        try {
            $payload = json_decode($body, true, 64, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (JsonException) {
            abort(400);
        }
        abort_unless(is_array($payload), 400);
        $this->meta->receive($payload);

        return response('EVENT_RECEIVED', 200, ['Content-Type' => 'text/plain']);
    }
}
