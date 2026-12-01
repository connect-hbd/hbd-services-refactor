<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Services\LocationService;

class InquiryController extends Controller
{
    public function index(LocationService $locationService)
    {
         $districts = $locationService->getAllDistricts();
          $countries = Country::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([ 'id','name']);
        return view('frontend.pages.inquiries.index', compact('countries', 'districts'));
    }

    public function store()
    {
        // Implementation for storing inquiry
    }
}

