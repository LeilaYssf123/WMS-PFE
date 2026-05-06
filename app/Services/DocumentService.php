<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Models\Document;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DocumentService
{
    public function nextNumber(string $prefix = 'DOC'): string
    {
        $nextId = (Document::max('id') ?? 0) + 1;

        return $prefix . '-' . str_pad((string) $nextId, 5, '0', STR_PAD_LEFT);
    }

    public function createForEntity(
        Model $entity,
        DocumentType $type,
        ?string $filePath = null,
        ?string $number = null,
        ?string $generatedReason = null,
        bool $markAsLatest = true
    ): Document {
        $version = $this->nextVersion($entity, $type);

        if ($markAsLatest) {
            $this->markOldVersionsAsNotLatest($entity, $type);
        }

        return $entity->documents()->create([
            'number' => $number ?? $this->nextNumber(),
            'type' => $type->value,
            'file_path' => $filePath,
            'emailed' => false,
            'version' => $version,
            'is_latest' => $markAsLatest,
            'generated_reason' => $generatedReason,
            'created_by' => auth()->id(),
        ]);
    }

    public function getExistingDocument(Model $entity, DocumentType $type): ?Document
    {
        return $entity->documents()
            ->where('type', $type->value)
            ->where('is_latest', true)
            ->latest()
            ->first();
    }

    public function getLatestDocument(Model $entity, DocumentType $type): ?Document
    {
        return $this->getExistingDocument($entity, $type);
    }

    public function nextVersion(Model $entity, DocumentType $type): int
    {
        $latestVersion = $entity->documents()
            ->where('type', $type->value)
            ->max('version');

        return ((int) $latestVersion) + 1;
    }

    public function markOldVersionsAsNotLatest(Model $entity, DocumentType $type): void
    {
        $entity->documents()
            ->where('type', $type->value)
            ->update([
                'is_latest' => false,
            ]);
    }

    public function uploadForEntity(
        Model $entity,
        UploadedFile $file,
        DocumentType $type
    ): Document {
        $folder = $this->folderForType($type);

        $fileName = $this->nextNumber() . '.' . $file->getClientOriginalExtension();

        $path = $file->storeAs($folder, $fileName, 'public');

        return $this->createForEntity(
            $entity,
            $type,
            $path,
            null,
            'Upload manuel'
        );
    }

    public function storePdf(
        string $folder,
        string $number,
        string $pdfContent
    ): string {
        $fileName = $folder . '/' . $number . '.pdf';

        Storage::disk('public')->put($fileName, $pdfContent);

        return $fileName;
    }

    public function canDelete(Document $document): bool
    {
        $type = DocumentType::tryFrom($document->type);

        if ($type && method_exists($type, 'isCritical') && $type->isCritical()) {
            return false;
        }

        if ((bool) $document->is_latest === true) {
            return false;
        }

        return true;
    }

    public function deletePhysicalFile(Document $document): void
    {
        if (!$document->file_path) {
            return;
        }

        if (Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }
    }

    public function fileExists(?string $filePath): bool
    {
        if (!$filePath) {
            return false;
        }

        return Storage::disk('public')->exists($filePath);
    }

    public function publicUrl(?string $filePath): ?string
    {
        if (!$filePath) {
            return null;
        }

        return asset('storage/' . $filePath);
    }

    private function folderForType(DocumentType $type): string
    {
        return match ($type) {
            DocumentType::PACKAGE_LABEL => 'labels',
            DocumentType::BON_LIVRAISON => 'delivery-notes',
            DocumentType::PICKING_LIST => 'picking-lists',
            DocumentType::BON_RECEPTION => 'reception-notes',
            DocumentType::INVENTORY_REPORT => 'inventory-reports',
            DocumentType::STOCK_ADJUSTMENT => 'stock-adjustments',
            DocumentType::ARTICLE_LABEL => 'article-labels',
            default => 'documents',
        };
    }
}