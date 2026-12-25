<?php

namespace App\Services\CareerPassport;

class CareerResumeFileInspector
{
    public function validationError(string $path, string $extension): ?string
    {
        $extension = strtolower($extension);
        if (! in_array($extension, ['pdf', 'docx'], true)) {
            return 'Choose a PDF or DOCX resume.';
        }

        if (! is_file($path) || ! is_readable($path)) {
            return 'The selected resume could not be read. Upload it again.';
        }

        $size = filesize($path);
        $maximumSize = (int) config('ai.resume_max_kb', 10240) * 1024;
        if ($size === false || $size === 0 || $size > $maximumSize) {
            return 'The resume is empty or exceeds the 10 MB analysis limit.';
        }

        if ($extension === 'pdf') {
            return $this->pdfValidationError($path, $size);
        }

        return $this->docxValidationError($path);
    }

    private function pdfValidationError(string $path, int $size): ?string
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return 'The PDF resume could not be read. Upload it again.';
        }

        $header = fread($handle, 5);
        fseek($handle, max(0, $size - 1024));
        $trailer = stream_get_contents($handle);
        fclose($handle);

        if ($header !== '%PDF-' || ! is_string($trailer) || ! str_contains($trailer, '%%EOF')) {
            return 'The PDF appears incomplete or invalid. Export it again and upload a valid PDF.';
        }

        return null;
    }

    private function docxValidationError(string $path): ?string
    {
        if (! class_exists(\ZipArchive::class)) {
            return 'DOCX analysis is unavailable because ZIP support is not enabled on the server.';
        }

        $archive = new \ZipArchive;
        if ($archive->open($path) !== true) {
            return 'The DOCX resume is damaged or invalid. Save it again and upload a valid DOCX.';
        }

        $hasContentTypes = false;
        $hasDocument = false;
        $totalUncompressedSize = 0;
        $validArchive = $archive->numFiles <= 1000;

        for ($index = 0; $validArchive && $index < $archive->numFiles; $index++) {
            $entry = $archive->statIndex($index);
            if ($entry === false || str_contains($entry['name'], '..')) {
                $validArchive = false;
                break;
            }

            $totalUncompressedSize += $entry['size'];
            if ($totalUncompressedSize > 30 * 1024 * 1024) {
                $validArchive = false;
                break;
            }

            $hasContentTypes = $hasContentTypes || $entry['name'] === '[Content_Types].xml';
            $hasDocument = $hasDocument || $entry['name'] === 'word/document.xml';
        }

        $archive->close();

        if (! $validArchive || ! $hasContentTypes || ! $hasDocument) {
            return 'The DOCX resume is damaged or invalid. Save it again and upload a valid DOCX.';
        }

        return null;
    }
}
