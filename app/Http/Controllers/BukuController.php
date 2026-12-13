<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Genre;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BukuController extends Controller
{
    public function index(): View
    {
        return view('buku.index', [
            'bukuList' => Buku::with('genre')->latest()->get(),
        ]);
    }

    public function create(): View
    {
        return view('buku.create', [
            'genres' => Genre::all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'integer', 'min:0'],
            'deskripsi' => ['required', 'string', 'max:255'],
            'genre_id' => ['required', 'exists:genres,id'],
            'gambar_cover' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ], [
            'genre_id.required' => 'Genre wajib dipilih.',
            'genre_id.exists' => 'Genre yang dipilih tidak valid.',
            'gambar_cover.required' => 'Cover buku wajib diunggah.',
            'gambar_cover.image' => 'File cover harus berupa gambar.',
            'gambar_cover.mimes' => 'Format cover harus JPEG, JPG, PNG, atau WebP.',
            'gambar_cover.max' => 'Ukuran cover maksimal 2 MB.',
        ]);

        $data['gambar_cover'] = $request->file('gambar_cover')->store('buku/cover', 'public');

        Buku::create($data);

        return redirect()->route('buku');
    }

    public function edit(Buku $buku): View
    {
        return view('buku.edit', [
            'buku' => $buku,
            'genres' => Genre::all(),
        ]);
    }

    public function update(Request $request, Buku $buku): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'integer', 'min:0'],
            'deskripsi' => ['required', 'string', 'max:255'],
            'genre_id' => ['required', 'exists:genres,id'],
            'gambar_cover' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ], [
            'genre_id.required' => 'Genre wajib dipilih.',
            'genre_id.exists' => 'Genre yang dipilih tidak valid.',
            'gambar_cover.image' => 'File cover harus berupa gambar.',
            'gambar_cover.mimes' => 'Format cover harus JPEG, JPG, PNG, atau WebP.',
            'gambar_cover.max' => 'Ukuran cover maksimal 2 MB.',
        ]);

        $coverLama = $buku->gambar_cover;
        $coverBaru = null;

        if ($request->hasFile('gambar_cover')) {
            $coverBaru = $request->file('gambar_cover')->store('buku/cover', 'public');
            $data['gambar_cover'] = $coverBaru;
        } else {
            unset($data['gambar_cover']);
        }

        $buku->update($data);

        if ($coverBaru && $coverLama && Storage::disk('public')->exists($coverLama)) {
            Storage::disk('public')->delete($coverLama);
        }

        return redirect()->route('buku');
    }

    public function downloadCover(Buku $buku): StreamedResponse
    {
        if (! $buku->gambar_cover || ! Storage::disk('public')->exists($buku->gambar_cover)) {
            abort(404);
        }

        $extension = pathinfo($buku->gambar_cover, PATHINFO_EXTENSION);
        $slugJudul = Str::slug($buku->judul) ?: 'buku-' . $buku->id;
        $namaFile = $slugJudul . '-cover' . ($extension ? '.' . $extension : '');

        return Storage::disk('public')->download($buku->gambar_cover, $namaFile);
    }

    public function buku(): View
    {
        return $this->index();
    }
}