<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\BonusScan;
use App\Models\Fair;
use App\Models\MapEvent;
use App\Models\MapZone;
use App\Models\ScanPoint;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeriaController extends Controller
{
    public function activeFair(Request $request): JsonResponse
    {
        $fair = Fair::query()->where('is_active', true)->orderByDesc('starts_on')->first();
        return response()->json(['fair' => $fair]);
    }

    public function map(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fair_id' => ['nullable', 'integer', 'exists:fairs,id'],
        ]);

        $fairId = $data['fair_id'] ?? null;
        $activeFair = Fair::query()->where('is_active', true)->orderByDesc('starts_on')->first();
        $resolvedFair = $fairId
            ? Fair::query()->find($fairId)
            : $activeFair;
        $resolvedFairId = $resolvedFair?->id;

        $pavilions = DB::table('pavilions')
            ->when($resolvedFairId, fn ($q) => $q->where('fair_id', $resolvedFairId))
            ->orderBy('name')
            ->get();

        $stands = DB::table('stands')
            ->when($resolvedFairId, fn ($q) => $q->where('fair_id', $resolvedFairId))
            ->orderBy('name')
            ->get();

        $scanPoints = ScanPoint::query()
            ->with(['pavilion:id,name,code', 'stand:id,name,code'])
            ->when($resolvedFairId, fn ($q) => $q->where('fair_id', $resolvedFairId))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return response()->json([
            'fair' => $resolvedFair,
            'pavilions' => $pavilions,
            'stands' => $stands,
            'scan_points' => $scanPoints,
            'agenda' => $this->buildAgenda($resolvedFair),
            'map_meta' => [
                'theme' => [
                    'background' => '#F7F4EF',
                    'accent' => '#8D1D06',
                    'accent_soft' => '#FDE6D7',
                    'ink' => '#1F2937',
                ],
                'nodes' => $this->routeNodes(),
                'routes' => $this->routeGraph(),
                'zones' => $this->mapZones($resolvedFair),
            ],
        ]);
    }

    public function agenda(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fair_id' => ['nullable', 'integer', 'exists:fairs,id'],
            'date' => ['nullable', 'date'],
        ]);

        $resolvedFair = !empty($data['fair_id'])
            ? Fair::query()->find($data['fair_id'])
            : Fair::query()->where('is_active', true)->orderByDesc('starts_on')->first();

        $date = !empty($data['date'])
            ? Carbon::parse($data['date'])
            : Carbon::now();

        return response()->json([
            'fair' => $resolvedFair,
            'date' => $date->toDateString(),
            'agenda' => $this->buildAgenda($resolvedFair, $date),
        ]);
    }

    public function passport(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $recentScans = $user->bonusScans()->with('scanPoint')->latest('scanned_at')->limit(10)->get();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'qr_public_code' => $user->qr_public_code,
                'bonus_status' => $user->bonus_status,
                'bonus_scan_count' => $user->bonus_scan_count,
                'bonus_scans' => $recentScans,
            ],
            'summary' => [
                'accepted_scans' => $user->bonusScans()->where('result', BonusScan::RESULT_ACCEPTED)->count(),
                'last_scan_at' => optional($user->bonusScans()->latest('scanned_at')->first())->scanned_at,
            ],
        ]);
    }

    public function scan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'device_hash' => ['nullable', 'string', 'max:100'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $scanPoint = ScanPoint::query()->where('code', $data['code'])->first();

        if (! $scanPoint) {
            return response()->json(['message' => 'Código no válido.', 'result' => BonusScan::RESULT_REJECTED, 'reason' => 'INVALID_CODE'], 422);
        }

        $result = BonusScan::RESULT_ACCEPTED;
        $reason = null;

        if (! $scanPoint->is_active) {
            $result = BonusScan::RESULT_INACTIVE_POINT;
            $reason = 'POINT_INACTIVE';
        } elseif ($scanPoint->type !== ScanPoint::TYPE_BONUS) {
            // Para MVP móvil mantenemos bono libro sobre puntos BONUS; otros tipos se usarán en misiones/agenda.
            $result = BonusScan::RESULT_REJECTED;
            $reason = 'POINT_TYPE_NOT_BONUS';
        } elseif (BonusScan::query()
            ->where('user_id', $user->id)
            ->where('scan_point_id', $scanPoint->id)
            ->where('result', BonusScan::RESULT_ACCEPTED)
            ->exists()) {
            $result = BonusScan::RESULT_DUPLICATE;
            $reason = 'ALREADY_SCANNED';
        }

        $scan = DB::transaction(function () use ($request, $user, $scanPoint, $data, $result, $reason) {
            $created = BonusScan::create([
                'user_id' => $user->id,
                'scan_point_id' => $scanPoint->id,
                'result' => $result,
                'reason' => $reason,
                'device_hash' => $data['device_hash'] ?? null,
                'ip' => $request->ip(),
                'scanned_at' => now(),
            ]);

            $user->last_seen_at = now();
            if ($result === BonusScan::RESULT_ACCEPTED) {
                $acceptedCount = BonusScan::query()
                    ->where('user_id', $user->id)
                    ->where('result', BonusScan::RESULT_ACCEPTED)
                    ->distinct('scan_point_id')
                    ->count('scan_point_id');

                $user->bonus_scan_count = min(255, $acceptedCount);
                if ($acceptedCount > 0 && $user->bonus_status === 'PENDING') $user->bonus_status = 'IN_PROGRESS';
                if ($acceptedCount >= 3 && $user->bonus_status !== 'APPROVED') {
                    $user->bonus_status = 'APPROVED';
                    $user->bonus_approved_at = now();
                }
            }
            $user->save();

            return $created->load('scanPoint');
        });

        return response()->json([
            'message' => $result === BonusScan::RESULT_ACCEPTED ? 'Escaneo registrado.' : 'Escaneo procesado.',
            'result' => $result,
            'scan' => $scan,
            'user' => [
                'id' => $user->fresh()->id,
                'bonus_status' => $user->fresh()->bonus_status,
                'bonus_scan_count' => $user->fresh()->bonus_scan_count,
            ],
        ], $result === BonusScan::RESULT_ACCEPTED ? 201 : 200);
    }

    private function buildAgenda(?Fair $fair, ?Carbon $date = null): array
    {
        $baseDate = ($date ?: Carbon::parse($fair?->starts_on ?: now()))->toDateString();

        $rows = MapEvent::query()
            ->when($fair?->id, fn ($q) => $q->where('fair_id', $fair->id))
            ->when($date, fn ($q) => $q->whereDate('starts_at', $baseDate))
            ->where('is_active', true)
            ->orderBy('starts_at')
            ->get();

        if ($rows->isNotEmpty()) {
            return $rows->map(fn (MapEvent $event) => [
                'id' => $event->id,
                'title' => $event->title,
                'starts_at' => optional($event->starts_at)->toIso8601String(),
                'ends_at' => optional($event->ends_at)->toIso8601String(),
                'place' => $event->place_label,
                'slot_id' => $event->slot_id,
                'type' => $event->type,
                'description' => $event->description,
            ])->values()->all();
        }

        return [
            [
                'id' => "agenda-{$baseDate}-1",
                'title' => 'Apertura oficial de la feria',
                'starts_at' => "{$baseDate}T09:00:00",
                'ends_at' => "{$baseDate}T09:40:00",
                'place' => 'Tarima principal',
                'slot_id' => 'tarima',
                'type' => 'ceremonia',
            ],
            [
                'id' => "agenda-{$baseDate}-2",
                'title' => 'Ruta editorial del Cibao',
                'starts_at' => "{$baseDate}T10:30:00",
                'ends_at' => "{$baseDate}T11:30:00",
                'place' => 'Pabellon Libros',
                'slot_id' => 'libros',
                'type' => 'charla',
            ],
            [
                'id' => "agenda-{$baseDate}-3",
                'title' => 'Taller infantil de lectura',
                'starts_at' => "{$baseDate}T11:45:00",
                'ends_at' => "{$baseDate}T12:45:00",
                'place' => 'Pabellon Infantil',
                'slot_id' => 'infantil',
                'type' => 'infantil',
            ],
            [
                'id' => "agenda-{$baseDate}-4",
                'title' => 'Firma con autores invitados',
                'starts_at' => "{$baseDate}T13:30:00",
                'ends_at' => "{$baseDate}T14:30:00",
                'place' => 'Pabellon Comics',
                'slot_id' => 'comics',
                'type' => 'firma',
            ],
            [
                'id' => "agenda-{$baseDate}-5",
                'title' => 'Encuentro regional de editoras',
                'starts_at' => "{$baseDate}T16:00:00",
                'ends_at' => "{$baseDate}T17:00:00",
                'place' => 'Pabellon Provincial',
                'slot_id' => 'provincial',
                'type' => 'charla',
            ],
            [
                'id' => "agenda-{$baseDate}-6",
                'title' => 'Concierto de cierre',
                'starts_at' => "{$baseDate}T18:30:00",
                'ends_at' => "{$baseDate}T20:00:00",
                'place' => 'Tarima principal',
                'slot_id' => 'tarima',
                'type' => 'show',
            ],
        ];
    }

    private function routeNodes(): array
    {
        return [
            'entranceWest' => ['x' => 20, 'y' => 39, 'label' => 'Acceso oeste'],
            'entranceNorth' => ['x' => 53, 'y' => 28, 'label' => 'Acceso norte'],
            'entranceEast' => ['x' => 76, 'y' => 27, 'label' => 'Acceso este'],
            'entranceSouth' => ['x' => 90, 'y' => 82, 'label' => 'Acceso de emergencias'],
            'plazaWest' => ['x' => 29, 'y' => 44, 'label' => 'Plaza oeste'],
            'theaterNorth' => ['x' => 51, 'y' => 35, 'label' => 'Frente norte del teatro'],
            'theaterEast' => ['x' => 72, 'y' => 49, 'label' => 'Costado este del teatro'],
            'theaterSouth' => ['x' => 60, 'y' => 64, 'label' => 'Plaza sur del teatro'],
            'bottomWest' => ['x' => 40, 'y' => 76, 'label' => 'Corredor sur oeste'],
            'bottomCenter' => ['x' => 60, 'y' => 78, 'label' => 'Corredor central de pabellones'],
            'bottomEast' => ['x' => 82, 'y' => 80, 'label' => 'Corredor sur este'],
            'abNode' => ['x' => 77, 'y' => 42, 'label' => 'Bloque A y B'],
            'tarimaNode' => ['x' => 80, 'y' => 56, 'label' => 'Tarima principal'],
            'artesaniaNode' => ['x' => 73, 'y' => 58, 'label' => 'Zona de artesania'],
        ];
    }

    private function routeGraph(): array
    {
        return [
            'entranceWest' => ['plazaWest'],
            'plazaWest' => ['entranceWest', 'theaterNorth', 'theaterSouth'],
            'theaterNorth' => ['plazaWest', 'entranceNorth', 'theaterEast'],
            'entranceNorth' => ['theaterNorth', 'entranceEast'],
            'entranceEast' => ['entranceNorth', 'abNode', 'tarimaNode'],
            'abNode' => ['entranceEast', 'theaterEast'],
            'theaterEast' => ['abNode', 'theaterNorth', 'tarimaNode', 'theaterSouth'],
            'tarimaNode' => ['entranceEast', 'theaterEast', 'artesaniaNode', 'bottomEast'],
            'artesaniaNode' => ['tarimaNode', 'theaterSouth'],
            'theaterSouth' => ['plazaWest', 'theaterEast', 'artesaniaNode', 'bottomWest', 'bottomCenter'],
            'bottomWest' => ['theaterSouth', 'bottomCenter'],
            'bottomCenter' => ['bottomWest', 'theaterSouth', 'bottomEast'],
            'bottomEast' => ['bottomCenter', 'tarimaNode', 'entranceSouth'],
            'entranceSouth' => ['bottomEast'],
        ];
    }

    private function mapZones(?Fair $fair = null): array
    {
        $rows = MapZone::query()
            ->when($fair?->id, fn ($q) => $q->where('fair_id', $fair->id))
            ->where('is_active', true)
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        if ($rows->isNotEmpty()) {
            return $rows->map(fn (MapZone $zone) => [
                'id' => $zone->id,
                'name' => $zone->name,
                'code' => $zone->code,
                'type' => $zone->type,
                'icon' => $zone->icon,
                'anchor' => $zone->anchor,
                'tone' => $zone->tone,
                'description' => $zone->description,
                'x' => (float)$zone->x_percent,
                'y' => (float)$zone->y_percent,
            ])->values()->all();
        }

        return [
            ['id' => 'bath-west', 'name' => 'Banos Oeste', 'type' => 'bathrooms', 'x' => 30, 'y' => 56, 'anchor' => 'plazaWest'],
            ['id' => 'bath-east', 'name' => 'Banos Este', 'type' => 'bathrooms', 'x' => 84, 'y' => 31, 'anchor' => 'entranceEast'],
            ['id' => 'food-plaza', 'name' => 'Patio de Comida', 'type' => 'food', 'x' => 68, 'y' => 68, 'anchor' => 'theaterSouth'],
            ['id' => 'info-north', 'name' => 'Punto Informativo Norte', 'type' => 'info', 'x' => 69, 'y' => 24, 'anchor' => 'entranceNorth'],
            ['id' => 'info-south', 'name' => 'Punto Informativo Sur', 'type' => 'info', 'x' => 83, 'y' => 83, 'anchor' => 'bottomEast'],
            ['id' => 'access-west', 'name' => 'Acceso Oeste', 'type' => 'accesses', 'x' => 19, 'y' => 38, 'anchor' => 'entranceWest'],
            ['id' => 'access-north', 'name' => 'Acceso Norte', 'type' => 'accesses', 'x' => 52, 'y' => 26, 'anchor' => 'entranceNorth'],
            ['id' => 'access-east', 'name' => 'Acceso Este', 'type' => 'accesses', 'x' => 76, 'y' => 24, 'anchor' => 'entranceEast'],
            ['id' => 'access-south', 'name' => 'Emergencias', 'type' => 'accesses', 'x' => 92, 'y' => 83, 'anchor' => 'entranceSouth'],
            ['id' => 'stage-main', 'name' => 'Tarima Principal', 'type' => 'stage', 'x' => 82, 'y' => 53, 'anchor' => 'tarimaNode'],
        ];
    }
}
