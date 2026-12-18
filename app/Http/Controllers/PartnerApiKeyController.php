<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PartnerApiKey;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PartnerApiKeyController extends Controller
{

    public function index(Request $request): View
    {
        $perPage = min(max((int) $request->query('per_page', 20), 5), 100);

        $keys = PartnerApiKey::query()
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('vendor.voyager.partner-api-keys.index', compact('keys'));
    }

    public function create(): View
    {
        return view('vendor.voyager.partner-api-keys.create-edit', ['record' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'domain' => 'required|string|max:512',
            'app_name' => 'required|string|max:255',
            'app_key' => [
                'nullable',
                'string',
                'max:255',
            ],
            'api_key' => [
                'nullable',
                'string',
                'max:128',
                Rule::unique('partner_api_keys', 'api_key'),
            ],
        ]);

        $apiKey = $validated['api_key'] ?? null;
        if ($apiKey === null || $apiKey === '') {
            $apiKey = $this->generateUniqueApiKey();
        }

        $appKey = $validated['app_key'] ?? null;
        if ($appKey === null || $appKey === '') {
            $appKey = $this->generateUniqueAppKey();
        }

        PartnerApiKey::create([
            'domain' => $validated['domain'],
            'app_name' => $validated['app_name'],
            'app_key' => $appKey,
            'api_key' => $apiKey,
        ]);

        return redirect()
            ->to(url('admin/partner-api-keys'))
            ->with('success', 'Partner API key created.');
    }

    public function edit(int $id)
    {
        return redirect()
        ->to(url('admin/partner-api-keys'))
        ->with('warning', 'Partner API key can not be edited.');
    }

    public function update(Request $request,$id): RedirectResponse
    {
        return redirect()
        ->to(url('admin/partner-api-keys'))
        ->with('warning', 'Partner API key can not be updated.');
    }

    public function destroy(PartnerApiKey $partnerApiKey): RedirectResponse
    {
        $partnerApiKey->delete();

        return redirect()
            ->to(url('admin/partner-api-keys'))
            ->with('success', 'Partner API key removed.');
    }

    private function generateUniqueApiKey(): string
    {
        do {
            $key = 'pk_'.Str::random(48);
        } while (PartnerApiKey::withTrashed()->where('api_key', $key)->exists());

        return $key;
    }

    private function generateUniqueAppKey(): string
    {
        do {
            $key = 'app_'.Str::random(32);
        } while (PartnerApiKey::withTrashed()->where('app_key', $key)->exists());

        return $key;
    }
}
