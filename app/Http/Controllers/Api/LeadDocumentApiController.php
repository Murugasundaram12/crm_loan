<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadDocument;
use App\Traits\HasApiPermissionCheck;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class LeadDocumentApiController extends Controller
{
    use HasApiPermissionCheck;

    /**
     * List lead documents scoped by user access.
     * GET /api/v1/lead-documents
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'lead-documents.view')) {
            return $this->permissionDeniedResponse('Lead Documents');
        }

        $query = LeadDocument::forUser($user)->with([
            'lead:lead_id,lead_title,customer_id',
            'lead.customer:customer_id,name',
            'uploader:id,name',
        ]);

        if ($request->filled('lead_id')) {
            $query->where('lead_id', (int) $request->input('lead_id'));
        }

        $documents = $query->orderByDesc('lead_documents_id')->get()->map(function ($doc) {
            $arr = $doc->toArray();
            $arr['download_url'] = url('/api/v1/lead-documents/' . $doc->lead_documents_id . '/download');
            return $arr;
        });

        return response()->json([
            'status'  => true,
            'message' => 'Lead documents retrieved successfully.',
            'data'    => $documents->values(),
        ]);
    }

    /**
     * Upload a lead document securely.
     * POST /api/v1/lead-documents
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'lead-documents.create')) {
            return $this->permissionDeniedResponse('upload Lead Document');
        }

        $validator = Validator::make($request->all(), [
            'lead_id'       => ['required', 'integer', 'exists:leads,lead_id'],
            'document_type' => ['required', 'string', 'max:100'],
            'document_file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,zip,rar'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $lead = Lead::forUser($user)->find((int) $request->input('lead_id'));
        if (!$lead) {
            return response()->json([
                'status'  => false,
                'message' => 'Lead not found or access denied.',
            ], 403);
        }

        $file = $request->file('document_file');
        $originalName = $file->getClientOriginalName();
        $fileName = time() . '_' . str_replace(' ', '_', $originalName);
        $destinationPath = public_path('uploads/lead_documents');

        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0777, true);
        }

        $file->move($destinationPath, $fileName);
        $filePath = 'uploads/lead_documents/' . $fileName;

        $document = LeadDocument::create([
            'lead_id'       => $lead->lead_id,
            'document_type' => trim((string) $request->input('document_type')),
            'file_name'     => $originalName,
            'file_path'     => $filePath,
            'uploaded_by'   => $user->id,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Document uploaded successfully.',
            'data'    => $document,
        ], 201);
    }

    /**
     * Show single lead document metadata.
     * GET /api/v1/lead-documents/{id}
     */
    public function show(Request $request, $id): JsonResponse
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'lead-documents.view')) {
            return $this->permissionDeniedResponse('Lead Documents');
        }

        $document = LeadDocument::forUser($user)->with(['lead:lead_id,lead_title', 'uploader:id,name'])->find($id);
        if (!$document) {
            return response()->json(['status' => false, 'message' => 'Document not found.'], 404);
        }

        $data = $document->toArray();
        $data['download_url'] = url('/api/v1/lead-documents/' . $document->lead_documents_id . '/download');

        return response()->json([
            'status' => true,
            'data'   => $data,
        ]);
    }

    /**
     * Securely download/stream a lead document.
     * GET /api/v1/lead-documents/{id}/download
     */
    public function download(Request $request, $id)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'lead-documents.view')) {
            return $this->permissionDeniedResponse('Lead Documents');
        }

        $document = LeadDocument::forUser($user)->find($id);
        if (!$document || empty($document->file_path)) {
            return response()->json(['status' => false, 'message' => 'Document not found.'], 404);
        }

        $relativePath = ltrim(str_replace('\\', '/', (string) $document->file_path), '/');
        if ($relativePath === '' || str_contains($relativePath, '..')) {
            return response()->json(['status' => false, 'message' => 'Invalid document path.'], 403);
        }

        $fullPath = realpath(public_path($relativePath));
        $publicRoot = realpath(public_path());
        if (!$fullPath || !$publicRoot || !str_starts_with($fullPath, $publicRoot) || !is_file($fullPath)) {
            return response()->json(['status' => false, 'message' => 'Document file not found on server.'], 404);
        }

        return response()->download($fullPath, $document->file_name ?: basename($fullPath));
    }
}
