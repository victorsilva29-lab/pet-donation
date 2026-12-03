<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\OrganizationSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'address' => 'nullable|string|max:500', 'opening_hours' => 'nullable|string|max:500',
        ], ['name.required' => 'Informe o nome da ONG.', 'phone.regex' => 'Informe um telefone válido, com DDD.']);
        DB::transaction(function () use ($data): void {
            $organization = OrganizationSetting::lockForUpdate()->find(1) ?? new OrganizationSetting;
            $organization->id = 1;
            $organization->fill($data)->save();
            AuditLog::record('organization_updated', 'organization', $organization->id, $organization->name);
        });

        return back()->with('mensagem', 'Cadastro da ONG atualizado. Os dados já estão disponíveis na página de contato.');
    }
}
