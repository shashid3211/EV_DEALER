<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class PdfDocumentService
{
    /**
     * Render a trusted Blade document view and persist it on the private local disk.
     */
    public function store(string $view, array $data, string $directory): string
    {
        if (! preg_match('#^generated-documents/[a-z0-9/_-]+$#', $directory)
            || str_contains($directory, '..')) {
            throw new RuntimeException('PDF document storage directory is invalid.');
        }

        $contents = Pdf::loadView($view, $data)
            ->setPaper('a4', 'portrait')
            ->output();

        if (! str_starts_with($contents, '%PDF-')) {
            throw new RuntimeException('The PDF renderer returned an invalid document.');
        }

        $path = trim($directory, '/').'/'.Str::uuid().'.pdf';
        if (! Storage::disk('local')->put($path, $contents)) {
            throw new RuntimeException('The generated PDF could not be stored privately.');
        }

        return $path;
    }
}
