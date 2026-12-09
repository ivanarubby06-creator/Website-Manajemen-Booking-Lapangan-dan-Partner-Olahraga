<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Court;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

// CRUD data lapangan oleh admin
class CourtController extends Controller
{
    public function index()
    {
        $courts = Court::orderBy('type')->orderBy('name')->get();

        return view('admin.courts.index', compact('courts'));
    }

    public function create()
    {
        return view('admin.courts.form', ['court' => new Court(['open_hour' => 8, 'close_hour' => 22, 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('courts', 'public');
        }

        Court::create($data);

        return redirect()->route('admin.courts.index')->with('success', 'Lapangan ditambahkan.');
    }

    public function edit(Court $court)
    {
        return view('admin.courts.form', compact('court'));
    }

    public function update(Request $request, Court $court)
    {
        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            // Foto baru menggantikan foto lama: hapus berkas lama
            if ($court->image) {
                Storage::disk('public')->delete($court->image);
            }
            $data['image'] = $request->file('image')->store('courts', 'public');
        } elseif ($request->boolean('remove_image') && $court->image) {
            Storage::disk('public')->delete($court->image);
            $data['image'] = null;
        }

        $court->update($data);

        return redirect()->route('admin.courts.index')->with('success', 'Data lapangan diperbarui.');
    }

    public function destroy(Court $court)
    {
        if ($court->image) {
            Storage::disk('public')->delete($court->image);
        }

        $court->delete();

        return redirect()->route('admin.courts.index')->with('success', 'Lapangan dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'           => ['required', 'string', 'max:80'],
            'type'           => ['required', 'in:futsal,badminton'],
            'description'    => ['nullable', 'string', 'max:500'],
            'price_per_hour' => ['required', 'integer', 'min:0'],
            'open_hour'      => ['required', 'integer', 'between:0,23'],
            'close_hour'     => ['required', 'integer', 'between:1,24', 'gt:open_hour'],
            'image'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'image.image' => 'Berkas harus berupa gambar.',
            'image.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'image.max'   => 'Ukuran foto maksimal 3 MB.',
        ]);

        unset($data['image']); // berkas ditangani terpisah di store/update

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
