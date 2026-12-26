<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveLocationRequest;
use App\Models\Location;

class LocationController extends Controller
{
    public function index()
    {
        $locations = Location::with('parent')->withCount(['advertisements', 'children'])->latest()->get();

        return view('admin.locations.index', compact('locations'));
    }

    public function create()
    {
        $locations = Location::orderBy('name')->get();

        return view('admin.locations.form', compact('locations'));
    }

    public function store(SaveLocationRequest $request)
    {
        Location::create($request->validated());

        return redirect()->route('locations.index')->with('success', 'Location Added Successfully.');
    }

    public function edit(Location $location)
    {
        // An item can't be moved under itself or one of its own children
        $locations = Location::whereNotIn('id', [$location->id, ...$location->descendantIds()])->orderBy('name')->get();

        return view('admin.locations.form', compact('location', 'locations'));
    }

    public function update(SaveLocationRequest $request, Location $location)
    {
        $location->update($request->validated());

        return redirect()->route('locations.index')->with('success', 'Location Updated Successfully.');
    }

    public function destroy(Location $location)
    {
        if ($location->advertisements()->exists() || $location->children()->exists()) {
            return back()->with('error', "\"{$location->name}\" can't be deleted because it still has ads or sub-locations.");
        }

        $location->delete();

        return back()->with('success', 'Location Deleted Successfully.');
    }
}
