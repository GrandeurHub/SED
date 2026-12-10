<?php

namespace App\Services;

use App\Models\Document;
use Illuminate\Http\UploadedFile;

class DocumentStorage
{
    /**
     * Store an uploaded file on the private disk and record it in the documents table.
     *
     * @param  array<string, mixed>  $attributes  module, category and optional project_code, contractor_name, year, title
     */
    public function store(UploadedFile $file, array $attributes): Document
    {
        $originalName = $file->getClientOriginalName();
        $size = $file->getSize();
        $mime = $file->getClientMimeType();
        $extension = strtolower($file->getClientOriginalExtension());

        $directory = 'documents/'.$attributes['module'].'/'.($attributes['project_code'] ?? $attributes['category']);
        $path = $file->store($directory, 'local');

        $title = filled($attributes['title'] ?? null)
            ? $attributes['title']
            : pathinfo($originalName, PATHINFO_FILENAME);

        return Document::create([
            ...$attributes,
            'title' => $title,
            'original_name' => $originalName,
            'path' => $path,
            'extension' => $extension,
            'mime' => $mime,
            'size' => $size,
            'uploaded_by' => auth()->id(),
        ]);
    }
}
