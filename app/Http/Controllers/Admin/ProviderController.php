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
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProviderController extends Controller
{
    public function __construct(private readonly ProviderRepositoryInterface $providers) {}

    /**
     * Display providers.
     */
    public function index(Request $request, string $role)
    {
        abort_unless($request->user()->can('provider.list'), 403);

        $providers = $this->providers->paginate(15);

        // return $providers;

        return view('backend.pages.providers.index', compact('providers'));
    }

    /**
     * Show create provider form.
     */
    public function create(Request $request, string $role): View
    {
        abort_unless($request->user()->can('provider.create'), 403);
        $countries = Country::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $cities = City::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'country_id']);

        return view('backend.pages.providers.create', [
            'provider' => null,
            'countries' => $countries,
            'cities' => $cities,
            'formMode' => 'create',
        ]);
    }

    /**
     * Store provider.
     */
    public function store(ProviderStoreRequest $request, string $role): RedirectResponse
    {
        $this->providers->create($request->validated());

        return redirect()
            ->route('role.providers.index', [
                'role' => $role,
            ])
            ->with('success', 'Provider created successfully.');
    }

    /**
     * Display provider details.
     */
public function show(Request $request, string $role, Provider $provider)
{
    abort_unless($request->user()->can('provider.view'), 403);

    // Load provider and assigned campus relationships.
    $provider->load([
        'user',
        'campuses.university',
    ]);

    // Get all universities with their campuses.
    $universities = University::query()
        ->with([
            'campuses' => function ($query) {
                $query->select('id', 'university_id', 'name')->orderBy('name');
            },
        ])
        ->orderBy('name')
        ->get([
            'id',
            'name',
        ]);

    // Group assigned campus scopes by university.
    $assignedCampuses = $provider->campuses
        ->groupBy('university_id');

    return view('backend.pages.providers.show', [
        'provider' => $provider,
        'universities' => $universities,
        'assignedCampuses' => $assignedCampuses,
    ]);
}

    /** Add or replace campus assignments for one university. */
    public function addNewScope(Request $request, string $role, Provider $provider): RedirectResponse
    {
        abort_unless($request->user()->can('provider.edit'), 403);

        $validated = $request->validate([
            'university_id' => ['required', 'uuid', 'exists:universities,id'],
            'campus_ids' => ['required', 'array', 'min:1'],
            'campus_ids.*' => [
                'required', 'uuid', 'distinct',
                Rule::exists('university_campuses', 'id')->where('university_id', $request->input('university_id')),
            ],
        ]);

        $this->syncUniversityCampuses($provider, $validated['university_id'], $validated['campus_ids']);

        return back()->with('success', 'Agent/Provider Scope saved successfully.');
    }

    public function editScope(Request $request, string $role, Provider $provider, string $scope): RedirectResponse
    {
        abort_unless($request->user()->can('provider.edit'), 403);
        abort_unless(University::whereKey($scope)->exists(), 404);

        $validated = $request->validate([
            'university_id' => ['required', 'uuid', Rule::in([$scope])],
            'campus_ids' => ['required', 'array', 'min:1'],
            'campus_ids.*' => [
                'required', 'uuid', 'distinct',
                Rule::exists('university_campuses', 'id')->where('university_id', $scope),
            ],
        ]);

        $this->syncUniversityCampuses($provider, $scope, $validated['campus_ids']);

        return back()->with('success', 'Agent/Provider Scope updated successfully.');
    }

    public function deleteScope(Request $request, string $role, Provider $provider, string $scope): RedirectResponse
    {
        abort_unless($request->user()->can('provider.edit'), 403);
        abort_unless(University::whereKey($scope)->exists(), 404);

        $campusIds = $provider->campuses()
            ->where('university_id', $scope)
            ->pluck('university_campuses.id');

        $provider->campuses()->detach($campusIds);

        return back()->with('success', 'Agent/Provider Scope removed successfully.');
    }

    private function syncUniversityCampuses(Provider $provider, string $universityId, array $campusIds): void
    {
        $otherCampusIds = $provider->campuses()
            ->where('university_id', '!=', $universityId)
            ->pluck('university_campuses.id')
            ->all();

        $provider->campuses()->sync(array_values(array_unique([...$otherCampusIds, ...$campusIds])));
    }

    /**
     * Show edit provider form.
     */
    public function edit(Request $request, string $role, Provider $provider): View
    {
        abort_unless($request->user()->can('provider.edit'), 403);
        $countries = Country::query()
            ->where(function ($query) use ($provider) {
                $query->where('is_active', true)->orWhere('id', $provider->country_id);
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        $cities = City::query()
            ->where(function ($query) use ($provider) {
                $query->where('is_active', true)->orWhere('id', $provider->city_id);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'country_id']);

        return view('backend.pages.providers.edit', [
            'provider' => $provider,
            'countries' => $countries,
            'cities' => $cities,
            'formMode' => 'edit',
        ]);
    }

    /**
     * Update provider.
     */
    public function update(ProviderUpdateRequest $request, string $role, Provider $provider): RedirectResponse
    {
        $this->providers->update($provider, $request->validated());

        return redirect()
            ->route('role.providers.index', [
                'role' => $role,
            ])
            ->with('success', 'Provider updated successfully.');
    }

    /**
     * Delete provider.
     */
    public function destroy(Request $request, string $role, Provider $provider): RedirectResponse
    {
        abort_unless($request->user()->can('provider.delete'), 403);

        $this->providers->delete($provider);

        return redirect()
            ->route('role.providers.index', [
                'role' => $role,
            ])
            ->with('success', 'Provider deleted successfully.');
    }
}
