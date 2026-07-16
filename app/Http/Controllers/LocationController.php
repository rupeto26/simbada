<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index()
    {
        return view('locations.index', [
            'locations' => Location::withCount('items')->orderBy('is_active', 'desc')->orderBy('name')->paginate(10),
        ]);
    }

    public function create()
    {
        return view('locations.create');
    }

    public function store(Request $request)
    {
        Location::create($this->validatedData($request));

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function edit(Location $location)
    {
        return view('locations.edit', compact('location'));
    }

    public function update(Request $request, Location $location)
    {
        $location->update($this->validatedData($request, $location));

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil diperbarui.');
    }

    public function destroy(Location $location)
    {
        $location->update(['is_active' => false]);

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil dinonaktifkan.');
    }

    private function validatedData(Request $request, ?Location $location = null): array
    {
        $locationId = $location?->id ?? 'NULL';

        return $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:locations,name,'.$locationId],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
