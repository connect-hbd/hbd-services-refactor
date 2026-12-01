<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\University;
use Illuminate\Http\Request;
use App\Repositories\Interfaces\UniversityRepositoryInterface;

class DestinationController extends Controller
{
    public function __construct(private readonly UniversityRepositoryInterface $universities) {}
    public function index(Request $request, string $role)
    {
        abort_unless($request->user()->can('destinations.list'), 403);

        $destinations = Country::query()->withCount('universities')->latest()->paginate(15);

        // return $destinations;

        return view('backend.pages.destinations.index', compact('destinations'));
    }

    public function universityList(Request $request, string $role, Country $country)
    {
        abort_unless($request->user()->can('destinations.list'), 403);

        $filters = $request->only([
            'search',
            'city_id',
            'tag',
            'is_active',
            'is_featured',
        ]);

        // Force selected country
        $filters['country_id'] = $country->id;

        $universities = $this->universities->paginate($filters, 20);

        // return $universities;

        return view(
            'backend.pages.destinations.destinations-university',
            compact('universities', 'country')
        );
    }
}
