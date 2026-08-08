<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Location;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index(Request $request)
    {
        return view('locations.index', [
            'locations' => Location::withCount('items')
                ->when($request->input('visibility', 'active') !== 'all', fn ($query) => $query->where('is_active', $request->input('visibility', 'active') !== 'inactive'))
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = $request->string('search');
                    $query->where(fn ($subQuery) => $subQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%"));
                })
                ->orderBy('is_active', 'desc')
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('locations.create');
    }

    public function store(Request $request)
    {
        $location = Location::create($this->validatedData($request));
        AuditLog::record('location.create', 'Lokasi ditambahkan: '.$location->name, $location);

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function edit(Location $location)
    {
        return view('locations.edit', compact('location'));
    }

    public function update(Request $request, Location $location)
    {
        $location->update($this->validatedData($request, $location));
        AuditLog::record('location.update', 'Lokasi diperbarui: '.$location->name, $location);

        return redirect()->route('locations.index')->with('success', 'Lokasi berhasil diperbarui.');
    }

    public function destroy(Location $location)
    {
        $location->update(['is_active' => false]);
        AuditLog::record('location.deactivate', 'Lokasi dinonaktifkan: '.$location->name, $location);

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
