<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Services\Attendance\AttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Marcacion de asistencia y su reporte. La logica esta en
 * AttendanceService, que comparte con las vistas Blade.
 */
class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendances) {}

    /**
     * Terminal de marcacion. Es publico a proposito: el terminal no tiene navegacion
     * lateral, es un punto de fichaje compartido donde cada trabajador se
     * identifica con su DNI y su clave, como pide el informe.
     */
    public function mark(Request $request): JsonResponse
    {
        $data = $request->validate([
            'dni' => ['required', 'digits:8'],
            'password' => ['required', 'string'],
            // Entrada o salida del turno. Sin indicarlo es una entrada, como antes.
            'type' => ['sometimes', 'in:entrada,salida'],
        ], [
            'dni.digits' => 'El DNI debe tener 8 dígitos.',
        ]);

        $result = $this->attendances->mark($data['dni'], $data['password'], $data['type'] ?? 'entrada');

        return match ($result['status']) {
            'out_of_hours' => response()->json([
                'type' => $result['kind'],
                'message' => $result['message'],
                'windows' => $result['windows'],
            ], 422),
            'rejected' => response()->json([
                'type' => $result['kind'],
                'message' => $result['message'],
            ], 422),
            'already_marked' => response()->json([
                'type' => $result['kind'],
                'already_marked' => true,
                'message' => $result['message'],
                'attendance' => $result['attendance'],
            ]),
            default => response()->json([
                'type' => $result['kind'],
                'already_marked' => false,
                'message' => $result['message'],
                'attendance' => $result['attendance'],
            ], $result['status'] === 'created' ? 201 : 200),
        };
    }

    /** Ventanas de marcacion de hoy, para que el terminal las muestre. */
    public function windows(): JsonResponse
    {
        return response()->json([
            'now' => CarbonImmutable::now()->format('H:i'),
            'windows' => Schedule::markingWindows(CarbonImmutable::now()),
        ]);
    }

    /** Reporte por persona en un rango de fechas (pestaña "Por persona" del reporte de asistencias). */
    public function byPerson(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'status' => ['nullable', 'in:presente,tarde,falta'],
        ]);

        return response()->json($this->attendances->byPerson(
            (int) $data['user_id'], $data['from'], $data['to'], $data['status'] ?? null,
        ));
    }

    /** Reporte de un dia concreto para todo el personal (pestaña "Por fecha"). */
    public function byDate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'status' => ['nullable', 'in:presente,tarde,falta'],
        ]);

        return response()->json($this->attendances->byDate($data['date'], $data['status'] ?? null));
    }
}
