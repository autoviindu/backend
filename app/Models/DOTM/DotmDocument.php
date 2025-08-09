<?php

namespace App\Models\DOTM;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DotmDocument extends Model
{
    use HasFactory;

    protected $table = 'dotm_documents';

    protected $fillable = [
        'request_id',
        'document_type',
        'original_filename',
        'stored_filename',
        'file_path',
        'file_size',
        'mime_type',
        'is_verified',
        'verified_by',
        'verified_at',
        'verification_notes',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'file_size' => 'integer',
    ];

    /**
     * Get the service request that owns the document.
     */
    public function request()
    {
        return $this->belongsTo(DotmServiceRequest::class, 'request_id');
    }

    /**
     * Get the user who verified the document.
     */
    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Scope to get only verified documents.
     */
    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    /**
     * Scope to get only unverified documents.
     */
    public function scopeUnverified($query)
    {
        return $query->where('is_verified', false);
    }

    /**
     * Scope to filter by document type.
     */
    public function scopeByType($query, $type)
    {
        return $query->where('document_type', $type);
    }

    /**
     * Get the formatted file size.
     */
    public function getFormattedFileSizeAttribute()
    {
        $bytes = $this->file_size;
        
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' bytes';
        }
    }

    /**
     * Get the document type display name.
     */
    public function getDocumentTypeDisplayAttribute()
    {
        return ucfirst(str_replace('_', ' ', $this->document_type));
    }

    /**
     * Check if document is an image.
     */
    public function isImage()
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    /**
     * Check if document is a PDF.
     */
    public function isPdf()
    {
        return $this->mime_type === 'application/pdf';
    }

    /**
     * Get the download URL.
     */
    public function getDownloadUrlAttribute()
    {
        return route('dotm.documents.download', $this->id);
    }

    /**
     * Get the verification status display.
     */
    public function getVerificationStatusAttribute()
    {
        if ($this->is_verified) {
            return 'Verified';
        } elseif ($this->verified_at && !$this->is_verified) {
            return 'Rejected';
        } else {
            return 'Pending';
        }
    }
}