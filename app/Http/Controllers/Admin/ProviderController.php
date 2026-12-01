<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProviderStoreRequest;
use App\Http\Requests\ProviderUpdateRequest;
use App\Models\City;
use App\Models\Country;
use App\Models\Provider;
use App\Models\University;
use App\Repositories\Interfaces\ProviderRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProviderController extends Controller
{
    public function __construct(private readonly ProviderRepositoryInterface $providers) {}

    public function index(Request $request, string $role): View
    {
        abort_unless($request->user()->can('provider.list'), 403);

        $providers = $this->providers->paginate(15);

        return view('backend.pages.providers.index', compact('providers'));
    }

    public function create(Request $request, string $role): View
    {
        abort_unless($request->user()->can('provider.create'), 403);

        return view('backend.pages.providers.create', [
            ...$this->getFormData(),
            'provider' => null,
            'formMode' => 'create',
            'assignedCampusIds' => [],
        ]);
    }

    public function store(ProviderStoreRequest $request, string $role): RedirectResponse
    {
        abort_unless($request->user()->can('provider.create'), 403);

        $validated = $request->validated();
        $campusIds = $validated['campus_ids'] ?? [];
        unset($validated['campus_ids']);

        DB::transaction(function () use ($validated, $campusIds): void {
            $provider = $this->providers->create($validated);
            $provider->campuses()->sync($campusIds);
        });

        return redirect()
            ->route('role.providers.index', ['role' => $role])
            ->with('success', 'Provider created successfully.');
    }

    public function edit(Request $request, string $role, Provider $provider): View
    {
        abort_unless($request->user()->can('provider.edit'), 403);

        $provider->load(['user', 'campuses']);

        return view('backend.pages.providers.edit', [
            ...$this->getFormData($provider),
            'provider' => $provider,
            'formMode' => 'edit',
            'assignedCampusIds' => $provider->campuses
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all(),
        ]);
    }

    public function update(ProviderUpdateRequest $request, string $role, Provider $provider): RedirectResponse
    {
        abort_unless($request->user()->can('provider.edit'), 403);

        $validated = $request->validated();
        $campusIds = $validated['campus_ids'] ?? [];
        unset($validated['campus_ids']);

        DB::transaction(function () use ($provider, $validated, $campusIds): void {
            $this->providers->update($provider, $validated);
            $provider->campuses()->sync($campusIds);
        });

        return redirect()
            ->route('role.providers.index', ['role' => $role])
            ->with('success', 'Provider updated successfully.');
    }

    public function destroy(Request $request, string $role, Provider $provider): RedirectResponse
    {
        abort_unless($request->user()->can('provider.delete'), 403);

        $this->providers->delete($provider);

        return redirect()
            ->route('role.providers.index', ['role' => $role])
            ->with('success', 'Provider deleted successfully.');
    }

    private function getFormData(?Provider $provider = null): array
    {
        $countries = Country::query()
            ->where(fn ($query) => $query->where('is_active', true)
                ->when($provider, fn ($query) => $query->orWhere('id', $provider->country_id)))
            ->orderBy('name')
            ->get(['id', 'name']);

        $cities = City::query()
            ->where(fn ($query) => $query->where('is_active', true)
                ->when($provider, fn ($query) => $query->orWhere('id', $provider->city_id)))
            ->orderBy('name')
            ->get(['id', 'name', 'country_id']);

        $universities = University::query()
            ->with(['campuses' => fn ($query) => $query
                ->orderBy('name')
                ->select('id', 'university_id', 'name')])
            ->orderBy('name')
            ->get(['id', 'name']);

        return compact('countries', 'cities', 'universities');
    }
}
