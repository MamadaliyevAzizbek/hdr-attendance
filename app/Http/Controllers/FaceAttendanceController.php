<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\FaceAttendanceService;
use App\Services\GeofenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FaceAttendanceController extends Controller
{
    public function __construct(
        protected FaceAttendanceService $faceAttendance,
        protected GeofenceService $geofence
    ) {}

    public function index()
    {
        $withFace = Employee::query()->active()->whereNotNull('face_embedding')->count();
        return view('attendance.face', compact('withFace'));
    }

    /**
     * Yuzni bazadagi hodim bilan solishtiradi, yozuv qilmaydi.
     */
    public function identify(Request $request): JsonResponse
    {
        $descriptor = $this->validatedDescriptor($request);
        if ($descriptor === null) {
            return response()->json(['ok' => false, 'message' => 'Yuz vektori noto\'g\'ri (128 son kerak).'], 422);
        }

        $employee = $this->faceAttendance->findMatchingEmployee($descriptor);
        if (!$employee) {
            return response()->json([
                'ok' => false,
                'message' => 'Hodim topilmadi yoki moslik yetarli emas. Avval hodim uchun yuz rasmini saqlang.',
            ]);
        }

        return response()->json([
            'ok' => true,
            'employee' => [
                'id' => $employee->id,
                'full_name' => $employee->full_name,
            ],
        ]);
    }

    /**
     * Tanlangan kirish/chiqishni yozadi (yuz qayta tekshiriladi).
     */
    public function record(Request $request): JsonResponse
    {
        $data = $request->validate([
            'descriptor' => ['required', 'array', 'size:128'],
            'descriptor.*' => ['numeric'],
            'event_type' => ['required', 'string', 'in:entry,exit'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $latitude = isset($data['latitude']) ? (float) $data['latitude'] : null;
        $longitude = isset($data['longitude']) ? (float) $data['longitude'] : null;

        $geo = $this->geofence->check($latitude, $longitude);
        if (! $geo['ok']) {
            return response()->json(['ok' => false, 'message' => $geo['message']], 403);
        }

        $descriptor = array_values(array_map(static fn ($v) => (float) $v, $data['descriptor']));
        $employee = $this->faceAttendance->findMatchingEmployee($descriptor);
        if (!$employee) {
            return response()->json([
                'ok' => false,
                'message' => 'Yuz mosligi yo\'qolgan. Qayta «Davomat qilish» ni bosing.',
            ]);
        }

        $result = $this->faceAttendance->recordExplicit(
            $employee,
            $data['event_type'],
            null,
            [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'distance_m' => $geo['distance_m'] ?? null,
                'radius_m' => $geo['radius_m'] ?? null,
            ]
        );
        if (!$result['ok']) {
            return response()->json(['ok' => false, 'message' => $result['message']]);
        }

        /** @var Employee $emp */
        $emp = $result['employee'];

        $payload = [
            'ok' => true,
            'message' => $result['message'],
            'event_type' => $result['event_type'],
            'employee' => [
                'id' => $emp->id,
                'full_name' => $emp->full_name,
            ],
        ];
        if (! empty($result['extra_pay'])) {
            $payload['extra_pay'] = $result['extra_pay'];
        }

        return response()->json($payload);
    }

    public function storeEmployeeFace(Request $request, Employee $employee): JsonResponse
    {
        $descriptor = $this->validatedDescriptor($request);
        if ($descriptor === null) {
            return response()->json(['ok' => false, 'message' => 'Yuz vektori noto\'g\'ri (128 son kerak).'], 422);
        }

        $floats = array_map(static fn ($v) => (float) $v, $descriptor);
        $employee->update(['face_embedding' => $floats]);

        return response()->json(['ok' => true, 'message' => 'Yuz muvaffaqiyatli saqlandi. Endi kamera davomatidan foydalanish mumkin.']);
    }

    public function destroyEmployeeFace(Employee $employee): JsonResponse
    {
        $employee->update(['face_embedding' => null]);

        return response()->json(['ok' => true, 'message' => 'Yuz ma\'lumoti o\'chirildi.']);
    }

    /**
     * @return array<int, float>|null
     */
    protected function validatedDescriptor(Request $request): ?array
    {
        $data = $request->validate([
            'descriptor' => ['required', 'array', 'size:128'],
            'descriptor.*' => ['numeric'],
        ]);

        return array_values(array_map(static fn ($v) => (float) $v, $data['descriptor']));
    }
}
