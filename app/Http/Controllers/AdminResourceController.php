<?php

namespace App\Http\Controllers;

use App\Models\ResourceAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AdminResourceController
{
    public function index(Request $request)
    {
        $category = $request->query('category', 'all');
        $search = trim((string) $request->query('search', ''));
        $resources = ResourceAsset::with('uploader')
            ->when(in_array($category, ['image', 'video', 'document', 'other'], true), fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'like', '%' . $search . '%')->orWhere('original_name', 'like', '%' . $search . '%')->orWhere('description', 'like', '%' . $search . '%')))
            ->latest()->paginate(24)->withQueryString();
        $counts = [
            'all' => ResourceAsset::count(),
            'image' => ResourceAsset::where('category', 'image')->count(),
            'video' => ResourceAsset::where('category', 'video')->count(),
            'document' => ResourceAsset::where('category', 'document')->count(),
            'other' => ResourceAsset::where('category', 'other')->count(),
        ];
        return view('admin.resources', compact('resources', 'counts', 'category', 'search'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['required', 'file', 'max:102400', 'mimes:jpg,jpeg,png,gif,webp,avif,svg,mp4,mov,webm,m4v,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip'],
            'name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'alt_text' => ['nullable', 'string', 'max:500'],
        ]);
        $saved = 0;
        foreach ($request->file('files', []) as $file) {
            if (!$file->isValid()) continue;
            $mime = (string) $file->getMimeType();
            $extension = strtolower($file->getClientOriginalExtension());
            $category = match (true) {
                str_starts_with($mime, 'image/') => 'image',
                str_starts_with($mime, 'video/') => 'video',
                $mime === 'application/pdf' || str_starts_with($mime, 'text/') || in_array($extension, ['doc','docx','xls','xlsx','ppt','pptx','csv','zip'], true) => 'document',
                default => 'other',
            };
            $path = $file->store('resources/' . $category, 'public');
            if (!$path) throw ValidationException::withMessages(['files' => 'A file could not be stored. Check public storage configuration.']);
            ResourceAsset::create([
                'uploaded_by' => $request->user()->id,
                'name' => $data['name'] ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'original_name' => $file->getClientOriginalName(),
                'disk' => 'public', 'path' => $path, 'mime_type' => $mime,
                'extension' => $extension, 'size' => $file->getSize(), 'category' => $category,
                'alt_text' => $category === 'image' ? ($data['alt_text'] ?? null) : null,
                'description' => $data['description'] ?? null,
            ]);
            $saved++;
        }
        return redirect()->route('admin.resources')->with('status', $saved . ' resource file(s) uploaded successfully.');
    }

    public function update(Request $request, ResourceAsset $resource)
    {
        $data = $request->validate(['name' => ['required','string','max:255'], 'description' => ['nullable','string','max:2000'], 'alt_text' => ['nullable','string','max:500']]);
        $resource->update($data);
        return back()->with('status', 'Resource details updated.');
    }

    public function destroy(ResourceAsset $resource)
    {
        Storage::disk($resource->disk)->delete($resource->path);
        $resource->delete();
        return back()->with('status', 'Resource permanently deleted.');
    }
}
