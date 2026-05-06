<?php

namespace App\Models;

use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Document extends Model
{
    protected $fillable = [
        'number',
        'type',
        'file_path',
        'emailed',
        'created_by',
        'documentable_id',
        'documentable_type',
        'version',
        'is_latest',
        'generated_reason',
    ];

    protected $casts = [
        'emailed' => 'boolean',
        'is_latest' => 'boolean',
        'version' => 'integer',
    ];

    protected $appends = [
        'url',
        'type_label',
        'is_critical',
        'entity_type',
        'entity_number',
    ];

    public function documentable()
    {
        return $this->morphTo();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getUrlAttribute(): ?string
    {
        if (!$this->file_path) {
            return null;
        }

        return asset('storage/' . $this->file_path);
    }

    public function getTypeLabelAttribute(): string
    {
        $type = DocumentType::tryFrom($this->type);

        return $type ? $type->label() : $this->type;
    }

    public function getIsCriticalAttribute(): bool
    {
        $type = DocumentType::tryFrom($this->type);

        return $type ? $type->isCritical() : false;
    }

  public function getEntityTypeAttribute(): ?string
{
    if (!$this->documentable_type) {
        return null;
    }

    return match (class_basename($this->documentable_type)) {
        'CustomerOrder' => 'Commande client',
        'Package' => 'Colis',
        'Reception' => 'Réception',
        'Inventory' => 'Inventaire',
        'Article' => 'Article',
        default => class_basename($this->documentable_type),
    };
}

    public function getEntityNumberAttribute(): ?string
    {
        if (!$this->documentable) {
            return $this->documentable_id ? '#' . $this->documentable_id : '-';
        }

        return $this->documentable->number
            ?? $this->documentable->code
            ?? $this->documentable->name
            ?? $this->documentable->designation
            ?? $this->documentable->companyName
            ?? ($this->documentable_id ? '#' . $this->documentable_id : '-');
    }

    protected static function booted(): void
    {
        static::deleting(function (Document $document) {
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }
        });
    }
}