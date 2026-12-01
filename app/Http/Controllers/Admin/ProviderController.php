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
use Illuminate\Http\JsonResponse;

class ProviderController extends Controller
{
    public function __construct(private readonly ProviderRepositoryInterface $providers) {}

public function index(Request $request, string $role): View|JsonResponse
{
    abort_unless($request->user()->can('provider.list'), 403);

    $search = trim((string) $request->input('search', ''));

    $providers = Provider::query()
        ->with(['user', 'campuses.university'])
        ->when($search !== '', function ($query) use ($search) {
            $like = '%' . $search . '%';

            $query->where(function ($q) use ($like) {
                $q->where('short_name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhereHas('user', function ($userQuery) use ($like) {
                        $userQuery->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhere('phone', 'like', $like);
                    });
            });
        })
        ->latest()
        ->paginate(15)
        ->appends($request->query());

    if ($request->ajax() || $request->wantsJson()) {
        $rows = $providers->getCollection()->map(function ($item) {
            return [
                'id' => $item->id,
                'user_id' => $item->user_id,
                'short_name' => $item->short_name,
                'phone' => $item->phone,
                'state' => $item->state,
                'universities' => $item->campuses
                    ->pluck('university.name')
                    ->filter()
                    ->unique()
                    ->implode(', '),
                'campuses' => $item->campuses->pluck('name')->filter()->implode(', '),
                'user_name' => $item->user?->name,
                'email' => $item->user?->email,
                'user_phone' => $item->user?->phone,
                'status' => $item->user?->status ?? 'inactive',
                'created_at' => $item->created_at?->format('d M Y'),
            ];
        })->values();

        return response()->json([
            'rows' => $rows,
            'pagination' => [
                'current_page' => $providers->currentPage(),
                'last_page' => $providers->lastPage(),
                'per_page' => $providers->perPage(),
                'total' => $providers->total(),
                'from' => $providers->firstItem() ?? 0,
                'to' => $providers->lastItem() ?? 0,
                'prev_page_url' => $providers->previousPageUrl(),
                'next_page_url' => $providers->nextPageUrl(),
            ],
        ]);
    }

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
                ->map(fn($id) => (string) $id)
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
            ->where(fn($query) => $query->where('is_active', true)
                ->when($provider, fn($query) => $query->orWhere('id', $provider->country_id)))
            ->orderBy('name')
            ->get(['id', 'name']);

        $cities = City::query()
            ->where(fn($query) => $query->where('is_active', true)
                ->when($provider, fn($query) => $query->orWhere('id', $provider->city_id)))
            ->orderBy('name')
            ->get(['id', 'name', 'country_id']);

        $universities = University::query()
            ->with(['campuses' => fn($query) => $query
                ->orderBy('name')
                ->select('id', 'university_id', 'name')])
            ->orderBy('name')
            ->get(['id', 'name']);

        return compact('countries', 'cities', 'universities');
    }
}
