<?php

namespace App\Http\Controllers;

use App\Enums\PrivacyLanguage;
use App\Http\Requests\PrivacyRequest;
use App\Http\Resources\PrivacyResource;
use App\Models\PrivacyPolicy;
use App\Services\Privacy\PrivacyContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrivacyController
{
    public function __construct(private PrivacyContract $privacy) {}

    public function show(Request $request): Response
    {
        return $this->page($request, $this->privacy->published($request->route('slug')));
    }

    public function settings(PrivacyRequest $request): PrivacyResource
    {
        return new PrivacyResource($this->privacy->settings($request->route('center')));
    }

    public function update(PrivacyRequest $request): PrivacyResource
    {
        return new PrivacyResource($this->privacy->prepare($request->route('center'), $request->validated(), true));
    }

    public function preview(PrivacyRequest $request): JsonResponse
    {
        $policy = $this->privacy->prepare($request->route('center'), $request->validated(), false);

        return response()->json(['data' => $this->page($request, $policy)->getContent()]);
    }

    private function page(Request $request, PrivacyPolicy $policy): Response
    {
        $lang = (PrivacyLanguage::tryFrom($request->query->getString('lang')) ?? PrivacyLanguage::Uzbek)->value;
        $copy = require resource_path("privacy/$lang.php");
        $deletion = $request->route('document') === 'data-deletion';

        return response()->view('privacy', [
            'policy' => $policy, 'copy' => $copy, 'lang' => $lang, 'deletion' => $deletion,
            'texts' => $policy->texts[$lang],
            'suffix' => $policy->center_id ? '/'.$policy->slug : '',
        ])->header('Cache-Control', 'private, no-store')
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'");
    }
}
