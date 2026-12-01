<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Country;

class InquiryController extends Controller
{
    public function index()
    {
          $countries = Country::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([ 'id','name']);
        return view('frontend.pages.inquiries.index', compact('countries'));
    }

    public function store()
    {
        // Implementation for storing inquiry
    }
}
