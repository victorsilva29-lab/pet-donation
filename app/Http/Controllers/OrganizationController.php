<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\OrganizationSetting;
use App\Rules\GoogleMapsUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function contact(): View
    {
        return view('contact', ['organization' => OrganizationSetting::current()]);
    }

    public function edit(): View
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        return view('admin.organization', ['organization' => OrganizationSetting::current()]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $data = $request->validate([
            'name' => 'required|string|max:255', 'email' => 'nullable|email|max:255',
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+() .-]+$/'],
            'address_street' => 'nullable|string|max:180', 'address_number' => 'nullable|string|max:30',
            'address_neighborhood' => 'nullable|string|max:120', 'address_complement' => 'nullable|string|max:120',
            'address_city' => 'nullable|string|max:120', 'address_state' => ['nullable', 'string', Rule::in(OrganizationSetting::STATES)],
            'address_postal_code' => ['nullable', 'string', 'max:9', 'regex:/^\\d{5}-?\\d{3}$/'],
            'map_url' => ['nullable', 'url', 'max:2048', new GoogleMapsUrl],
            'opening_hours' => 'nullable|string|max:500',
        ], ['name.required' => 'Informe o nome da ONG.', 'phone.regex' => 'Informe um telefone válido, com DDD.']);

        $addressFields = ['address_street', 'address_number', 'address_neighborhood', 'address_complement', 'address_city', 'address_state', 'address_postal_code'];
        if (collect($addressFields)->every(fn (string $field): bool => $request->exists($field))) {
            $data['address'] = null;
        }

        DB::transaction(function () use ($data): void {
            $organization = OrganizationSetting::lockForUpdate()->find(1) ?? new OrganizationSetting;
            $organization->id = 1;
            $organization->fill($data)->save();
            AuditLog::record('organization_updated', 'organization', $organization->id, $organization->name);
        });

        return back()->with('mensagem', 'Cadastro da ONG atualizado. Os dados já estão disponíveis na página de contato.');
    }
}
