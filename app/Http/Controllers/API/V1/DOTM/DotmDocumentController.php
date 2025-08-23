<?php

namespace App\Http\Controllers\API\V1\DOTM;

use App\Http\Controllers\Controller;
use App\Models\DOTM\DotmDocument;
use App\Models\DOTM\DotmServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class DotmDocumentController extends Controller
{
    /**
     * Upload documents for a service request.
     */
    public function uploadDocuments(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'request_id' => 'required|exists:dotm_service_requests,id',
            'documents' => 'required|array|max:10',
            'documents.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx',
            'document_types' => 'required|array',
            'document_types.*' => 'required|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $serviceRequest = DotmServiceRequest::where('id', $request->request_id)
                ->where(function ($query) {
                    // Regular users: only their own requests
                    if (!in_array('view', auth()->user()->allRoleAbilities() ?? []) && !in_array('*', auth()->user()->allRoleAbilities() ?? [])) {
                        $query->where('user_id', auth()->id());
                    }
                    // Admin users: can access all requests
                })
                ->firstOrFail();

            $uploadedDocuments = [];
            $documents = $request->file('documents');
            $documentTypes = $request->document_types;

            foreach ($documents as $index => $file) {
                $documentType = $documentTypes[$index] ?? 'unknown';
                
                // Generate unique filename
                $originalName = $file->getClientOriginalName();
                $extension = $file->getClientOriginalExtension();
                $storedFilename = Str::uuid() . '.' . $extension;
                
                // Store file in dotm documents directory
                $filePath = $file->storeAs(
                    'dotm/documents/' . $serviceRequest->id,
                    $storedFilename,
                    'local'
                );

                // Create database record
                $document = DotmDocument::create([
                    'request_id' => $serviceRequest->id,
                    'document_type' => $documentType,
                    'original_filename' => $originalName,
                    'stored_filename' => $storedFilename,
                    'file_path' => $filePath,
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                ]);

                $uploadedDocuments[] = [
                    'id' => $document->id,
                    'document_type' => $document->document_type,
                    'original_filename' => $document->original_filename,
                    'file_size' => $document->file_size,
                    'formatted_file_size' => $document->formatted_file_size,
                    'mime_type' => $document->mime_type,
                ];
            }

            // Update service request with uploaded documents info
            $existingDocs = $serviceRequest->submitted_documents ?? [];
            $newDocTypes = collect($documentTypes)->unique()->values()->all();
            $serviceRequest->update([
                'submitted_documents' => array_unique(array_merge($existingDocs, $newDocTypes))
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Documents uploaded successfully.',
                'data' => [
                    'uploaded_documents' => $uploadedDocuments,
                    'total_uploaded' => count($uploadedDocuments),
                ],
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload documents.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Download a document.
     */
    public function downloadDocument(int $documentId): mixed
    {
        try {
            // Allow access if user owns the request OR if user has admin abilities
            $document = DotmDocument::where(function ($query) use ($documentId) {
                $query->whereHas('request', function ($subQuery) {
                    $subQuery->where('user_id', auth()->id());
                })
                ->orWhere(function ($subQuery) use ($documentId) {
                    // Allow admin users to download any document
                    if (auth()->user() && (in_array('view', auth()->user()->allRoleAbilities() ?? []) || in_array('*', auth()->user()->allRoleAbilities() ?? []))) {
                        $subQuery->where('id', $documentId); // Allow access to this specific document for admin
                    } else {
                        $subQuery->whereRaw('0 = 1'); // No access for non-admin users
                    }
                });
            })
            ->findOrFail($documentId);

            if (!Storage::disk('local')->exists($document->file_path)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Document file not found.',
                ], 404);
            }

            return Storage::disk('local')->download(
                $document->file_path,
                $document->original_filename
            );

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to download document.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Delete a document.
     */
    public function deleteDocument(int $documentId): JsonResponse
    {
        try {
            $document = DotmDocument::where(function ($query) use ($documentId) {
                $query->whereHas('request', function ($subQuery) {
                    $subQuery->where('user_id', auth()->id())
                             ->whereIn('status', ['draft', 'submitted', 'under_review']);
                })
                ->orWhere(function ($subQuery) use ($documentId) {
                    // Allow admin users to delete documents
                    if (auth()->user() && (in_array('view', auth()->user()->allRoleAbilities() ?? []) || in_array('*', auth()->user()->allRoleAbilities() ?? []))) {
                        $subQuery->where('id', $documentId); // Allow access to this specific document for admin
                    } else {
                        $subQuery->whereRaw('0 = 1'); // No access for non-admin users
                    }
                });
            })
            ->findOrFail($documentId);

            // Delete file from storage
            if (Storage::disk('local')->exists($document->file_path)) {
                Storage::disk('local')->delete($document->file_path);
            }

            // Delete database record
            $document->delete();

            return response()->json([
                'success' => true,
                'message' => 'Document deleted successfully.',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete document.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Upload documents for a service request by request number.
     */
    public function uploadDocumentsByRequestNumber(Request $request, string $requestNumber): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'documents' => 'required|array|max:10',
            'documents.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx',
            'document_types' => 'required|array',
            'document_types.*' => 'required|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $serviceRequest = DotmServiceRequest::where('request_number', $requestNumber)
                ->where(function ($query) {
                    // Regular users: only their own requests
                    if (!in_array('view', auth()->user()->allRoleAbilities() ?? []) && !in_array('*', auth()->user()->allRoleAbilities() ?? [])) {
                        $query->where('user_id', auth()->id());
                    }
                    // Admin users: can access all requests
                })
                ->firstOrFail();

            $uploadedDocuments = [];
            $documents = $request->file('documents');
            $documentTypes = $request->document_types;

            foreach ($documents as $index => $file) {
                $documentType = $documentTypes[$index] ?? 'unknown';
                
                // Generate unique filename
                $originalName = $file->getClientOriginalName();
                $extension = $file->getClientOriginalExtension();
                $storedFilename = Str::uuid() . '.' . $extension;
                
                // Store file in dotm documents directory
                $filePath = $file->storeAs(
                    'dotm/documents/' . $serviceRequest->id,
                    $storedFilename,
                    'local'
                );

                // Create database record
                $document = DotmDocument::create([
                    'request_id' => $serviceRequest->id,
                    'document_type' => $documentType,
                    'original_filename' => $originalName,
                    'stored_filename' => $storedFilename,
                    'file_path' => $filePath,
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                ]);

                $uploadedDocuments[] = [
                    'id' => $document->id,
                    'document_type' => $document->document_type,
                    'original_filename' => $document->original_filename,
                    'file_size' => $document->file_size,
                    'formatted_file_size' => $document->formatted_file_size,
                    'mime_type' => $document->mime_type,
                ];
            }

            // Update service request with uploaded documents info
            $existingDocs = $serviceRequest->submitted_documents ?? [];
            $newDocTypes = collect($documentTypes)->unique()->values()->all();
            $serviceRequest->update([
                'submitted_documents' => array_unique(array_merge($existingDocs, $newDocTypes))
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Documents uploaded successfully.',
                'data' => [
                    'uploaded_documents' => $uploadedDocuments,
                    'total_uploaded' => count($uploadedDocuments),
                ],
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload documents.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get documents for a service request by request number.
     */
    public function getDocumentsByRequestNumber(string $requestNumber): JsonResponse
    {
        try {
            $serviceRequest = DotmServiceRequest::where('request_number', $requestNumber)
                ->where(function ($query) {
                    // Regular users: only their own requests
                    if (!in_array('view', auth()->user()->allRoleAbilities() ?? []) && !in_array('*', auth()->user()->allRoleAbilities() ?? [])) {
                        $query->where('user_id', auth()->id());
                    }
                    // Admin users: can access all requests
                })
                ->with('documents')
                ->firstOrFail();

            $documents = $serviceRequest->documents->map(function ($doc) {
                return [
                    'id' => $doc->id,
                    'document_type' => $doc->document_type,
                    'document_type_display' => $doc->document_type_display,
                    'original_filename' => $doc->original_filename,
                    'is_verified' => $doc->is_verified,
                    'verification_status' => $doc->verification_status,
                    'verified_at' => $doc->verified_at?->format('M j, Y g:i A'),
                    'verification_notes' => $doc->verification_notes,
                    'formatted_file_size' => $doc->formatted_file_size,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'request_id' => $serviceRequest->id,
                    'request_number' => $serviceRequest->request_number,
                    'documents' => $documents,
                    'total_documents' => $documents->count(),
                    'verified_documents' => $documents->where('is_verified', true)->count(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch documents.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get document verification status.
     */
    public function getDocumentStatus(int $requestId): JsonResponse
    {
        try {
            $serviceRequest = DotmServiceRequest::where('id', $requestId)
                ->where(function ($query) {
                    // Regular users: only their own requests
                    if (!in_array('view', auth()->user()->allRoleAbilities() ?? []) && !in_array('*', auth()->user()->allRoleAbilities() ?? [])) {
                        $query->where('user_id', auth()->id());
                    }
                    // Admin users: can access all requests
                })
                ->with('documents')
                ->firstOrFail();

            $documents = $serviceRequest->documents->map(function ($doc) {
                return [
                    'id' => $doc->id,
                    'document_type' => $doc->document_type,
                    'document_type_display' => $doc->document_type_display,
                    'original_filename' => $doc->original_filename,
                    'is_verified' => $doc->is_verified,
                    'verification_status' => $doc->verification_status,
                    'verified_at' => $doc->verified_at?->format('M j, Y g:i A'),
                    'verification_notes' => $doc->verification_notes,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'request_id' => $serviceRequest->id,
                    'request_number' => $serviceRequest->request_number,
                    'documents' => $documents,
                    'total_documents' => $documents->count(),
                    'verified_documents' => $documents->where('is_verified', true)->count(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch document status.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}