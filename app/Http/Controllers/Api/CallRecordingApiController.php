<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CallRecording;
use App\Traits\HasApiPermissionCheck;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CallRecordingApiController extends Controller
{
    use HasApiPermissionCheck;

    /**
     * List call recordings scoped by employee/team/branch permissions.
     * GET /api/v1/call-recordings
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'call-recordings.view')) {
            return $this->permissionDeniedResponse('Call Recordings');
        }

        $query = CallRecording::forUser($user)->with([
            'creator:id,name,email',
            'customer:customer_id,name,mobile',
            'lead:lead_id,lead_title,customer_name',
            'dealer:id,name,mobile,dealer_type',
        ]);

        if ($request->filled('lead_id')) {
            $query->where('lead_id', (int) $request->input('lead_id'));
        }
        if ($request->filled('dealer_id')) {
            $query->where('dealer_id', (int) $request->input('dealer_id'));
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', (int) $request->input('customer_id'));
        }
        if ($request->filled('employee_id')) {
            $query->where('created_by', (int) $request->input('employee_id'));
        }
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->input('date'));
        }

        $perPage = (int) $request->input('per_page', 20);
        $recordings = $query->orderByDesc('call_id')->paginate($perPage);

        $items = $recordings->getCollection()->map(function ($rec) {
            $arr = $rec->toArray();
            $arr['stream_url'] = url('/api/v1/call-recordings/' . $rec->call_id . '/play');
            return $arr;
        });

        return response()->json([
            'status'     => true,
            'message'    => 'Call recordings retrieved successfully.',
            'data'       => $items->values(),
            'pagination' => [
                'current_page' => $recordings->currentPage(),
                'last_page'    => $recordings->lastPage(),
                'per_page'     => $recordings->perPage(),
                'total'        => $recordings->total(),
            ],
        ]);
    }

    /**
     * Authorized playback stream for a call recording.
     * GET /api/v1/call-recordings/{id}/play
     */
    public function play(Request $request, $id)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'call-recordings.view')) {
            return $this->permissionDeniedResponse('Call Recordings');
        }

        $recording = CallRecording::forUser($user)->find($id);
        if (!$recording || empty($recording->recording_file)) {
            return response()->json(['status' => false, 'message' => 'Call recording not found.'], 404);
        }

        $relativePath = ltrim(str_replace('\\', '/', (string) $recording->recording_file), '/');
        if ($relativePath === '' || str_contains($relativePath, '..')) {
            return response()->json(['status' => false, 'message' => 'Invalid recording path.'], 403);
        }

        $fullPath = realpath(public_path($relativePath));
        $publicRoot = realpath(public_path());
        if (!$fullPath || !$publicRoot || !str_starts_with($fullPath, $publicRoot) || !is_file($fullPath)) {
            return response()->json(['status' => false, 'message' => 'Recording file not found on server.'], 404);
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mimeMap = [
            'mp3'  => 'audio/mpeg',
            'wav'  => 'audio/wav',
            'm4a'  => 'audio/mp4',
            'aac'  => 'audio/aac',
            'ogg'  => 'audio/ogg',
            'webm' => 'audio/webm',
        ];
        $headers = [
            'Accept-Ranges' => 'bytes',
        ];
        if (isset($mimeMap[$ext])) {
            $headers['Content-Type'] = $mimeMap[$ext];
        }

        return response()->file($fullPath, $headers);
    }
}
