<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Support\AttendanceLate;
use Carbon\Carbon;
use Illuminate\Support\Str;

class FaceAttendanceService
{
    public function euclideanDistance(array $a, array $b): float
    {
        $n = min(count($a), count($b));
        if ($n === 0) {
            return PHP_FLOAT_MAX;
        }
        $sum = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $d = (float) $a[$i] - (float) $b[$i];
            $sum += $d * $d;
        }
        return sqrt($sum);
    }

    /**
     * @param  array<int, float>  $descriptor  128 o'lchovli vektor
     */
    public function findMatchingEmployee(array $descriptor): ?Employee
    {
        if (count($descriptor) !== 128) {
            return null;
        }

        $threshold = (float) config('face.match_threshold', 0.52);
        $best = null;
        $bestDist = PHP_FLOAT_MAX;

        $employees = Employee::query()
            ->active()
            ->whereNotNull('face_embedding')
            ->get();

        foreach ($employees as $employee) {
            $emb = $employee->face_embedding;
            if (!is_array($emb) || count($emb) !== 128) {
                continue;
            }
            $d = $this->euclideanDistance($descriptor, $emb);
            if ($d < $bestDist) {
                $bestDist = $d;
                $best = $employee;
            }
        }

        if ($best === null || $bestDist > $threshold) {
            return null;
        }

        return $best;
    }

    /**
     * Foydalanuvchi tanlagan kirish yoki chiqishni yozadi.
     *
     * @param  array{latitude?: float|null, longitude?: float|null, distance_m?: float|null, radius_m?: int|null}|null  $location
     * @return array{ok: bool, message: string, event_type?: string, employee?: Employee}
     */
    public function recordExplicit(Employee $employee, string $eventType, ?Carbon $eventTime = null, ?array $location = null): array
    {
        if (!in_array($eventType, ['entry', 'exit'], true)) {
            return ['ok' => false, 'message' => 'Noto\'g\'ri tur.'];
        }

        $eventTime = $eventTime ?? Carbon::now();
        app(AutoExitAtWorkEndService::class)->closeEmployeeIfDue($employee, $eventTime);

        $last = AttendanceLog::query()
            ->where('employee_id', $employee->id)
            ->latest('event_time')
            ->first();

        $lastActual = $last ? $this->actualScanTimeFromLog($last) : null;

        if ($lastActual && $lastActual->diffInSeconds($eventTime, false) < 0) {
            return ['ok' => false, 'message' => 'Vaqt noto\'g\'ri.'];
        }

        $debounce = (int) config('face.debounce_seconds', 5);
        if ($lastActual && abs($lastActual->diffInSeconds($eventTime)) < $debounce) {
            return ['ok' => false, 'message' => 'Bir oz kutib, qayta urinib ko\'ring.'];
        }

        $lastType = $last?->event_type;

        if ($eventType === 'entry') {
            if ($lastType === 'entry') {
                return ['ok' => false, 'message' => 'Oxirgi yozuv — kirish. Avval chiqishni yozing.'];
            }
        } else {
            if ($lastType !== 'entry') {
                return ['ok' => false, 'message' => 'Chiqish mumkin emas: ochiq kirish yozuvi yo\'q.'];
            }
            $diffSeconds = (int) $lastActual->diffInSeconds($eventTime, false);
            if ($diffSeconds >= 0 && $diffSeconds < 60) {
                return ['ok' => false, 'message' => 'Kirishdan keyin juda tez. Chiqishni 1 daqiqadan keyin qiling.'];
            }
        }

        $scannedAt = $eventTime->copy();
        $extraPay = app(ExtraPayService::class);
        $openExtra = $eventType === 'exit' ? $extraPay->openFor($employee) : null;
        $storedTime = $eventType === 'entry'
            ? AttendanceLate::storedEntryTime($employee, $eventTime)
            : ($openExtra ? $eventTime->copy() : AttendanceLate::storedExitTime($employee, $eventTime));

        $raw = [
            'source' => 'face_camera',
            'explicit' => true,
            'scanned_at' => $scannedAt->toIso8601String(),
        ];

        if ($location) {
            if (array_key_exists('latitude', $location) && $location['latitude'] !== null) {
                $raw['latitude'] = $location['latitude'];
            }
            if (array_key_exists('longitude', $location) && $location['longitude'] !== null) {
                $raw['longitude'] = $location['longitude'];
            }
            if (isset($location['distance_m'])) {
                $raw['distance_m'] = round((float) $location['distance_m'], 1);
            }
            if (isset($location['radius_m'])) {
                $raw['radius_m'] = (int) $location['radius_m'];
            }
        }

        $eventId = 'face_' . Str::uuid()->toString();
        $log = new AttendanceLog([
            'employee_id' => $employee->id,
            'event_time' => $storedTime,
            'event_type' => $eventType,
            'door_name' => 'Telefon kamerasi',
            'hikvision_event_id' => $eventId,
            'raw_data' => json_encode($raw, JSON_UNESCAPED_UNICODE),
        ]);
        $log->save();

        $label = $eventType === 'entry' ? 'kirish' : 'chiqish';
        $result = [
            'ok' => true,
            'message' => 'Qayd etildi: ' . $label,
            'event_type' => $eventType,
            'employee' => $employee,
        ];

        if ($eventType === 'exit') {
            $closed = $extraPay->closeIfOpen($employee, $storedTime);
            if ($closed) {
                $result['extra_pay'] = $extraPay->payload($closed);
                $result['message'] = 'Qo‘shimcha haq chiqishi yozildi.';
            }
        }

        return $result;
    }

    private function actualScanTimeFromLog(AttendanceLog $log): Carbon
    {
        if (!empty($log->raw_data)) {
            $raw = json_decode($log->raw_data, true);
            if (is_array($raw) && !empty($raw['scanned_at'])) {
                try {
                    return Carbon::parse($raw['scanned_at']);
                } catch (\Throwable) {
                }
            }
        }

        return $log->event_time->copy();
    }
}
