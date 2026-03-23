<?php

namespace Database\Seeders;

use App\Models\Fair;
use App\Models\MapEvent;
use App\Models\MapZone;
use App\Models\Pavilion;
use App\Models\Stand;
use Illuminate\Database\Seeder;

class FeriaBaseSeeder extends Seeder
{
    public function run(): void
    {
        $fair = Fair::query()->updateOrCreate(
            ['code' => 'FLC-2026'],
            [
                'name' => 'Feria del Libro del Cibao 2026',
                'starts_on' => '2026-09-20',
                'ends_on' => '2026-09-29',
                'is_active' => true,
            ]
        );

        $pavilions = [
            [
                'code' => 'PAB-PRINCIPAL',
                'name' => 'Pabellón Principal',
                'description' => 'Actividades centrales, actos y circulación principal.',
            ],
            [
                'code' => 'PAB-INFANTIL',
                'name' => 'Pabellón Infantil y Juvenil',
                'description' => 'Programación infantil, cuentacuentos y talleres.',
            ],
            [
                'code' => 'PAB-EDITORIAL',
                'name' => 'Pabellón Editorial',
                'description' => 'Editoriales, librerías e instituciones culturales.',
            ],
        ];

        $pavilionMap = [];
        foreach ($pavilions as $row) {
            $pavilion = Pavilion::query()->updateOrCreate(
                ['fair_id' => $fair->id, 'code' => $row['code']],
                [
                    'name' => $row['name'],
                    'description' => $row['description'],
                ]
            );
            $pavilionMap[$row['code']] = $pavilion;
        }

        $stands = [
            [
                'code' => 'STD-MINCULTURA',
                'name' => 'Ministerio de Cultura',
                'type' => 'INSTITUCION',
                'pavilion_code' => 'PAB-PRINCIPAL',
                'description' => 'Información institucional y programas culturales.',
            ],
            [
                'code' => 'STD-DTIC',
                'name' => 'DTIC Cultura',
                'type' => 'INSTITUCION',
                'pavilion_code' => 'PAB-PRINCIPAL',
                'description' => 'Tecnología, registro y soporte digital de la feria.',
            ],
            [
                'code' => 'STD-CUENTOS',
                'name' => 'Rincón de Cuentos',
                'type' => 'ACTIVIDAD',
                'pavilion_code' => 'PAB-INFANTIL',
                'description' => 'Actividades infantiles y lectura guiada.',
            ],
            [
                'code' => 'STD-EDITORIAL-01',
                'name' => 'Editorial Cibao Letras',
                'type' => 'EDITORIAL',
                'pavilion_code' => 'PAB-EDITORIAL',
                'description' => 'Catálogo de narrativa, ensayo y poesía.',
            ],
        ];

        foreach ($stands as $row) {
            $pavilion = $pavilionMap[$row['pavilion_code']] ?? null;

            Stand::query()->updateOrCreate(
                ['fair_id' => $fair->id, 'code' => $row['code']],
                [
                    'pavilion_id' => $pavilion?->id,
                    'name' => $row['name'],
                    'type' => $row['type'],
                    'description' => $row['description'],
                ]
            );
        }

        $zones = [
            ['code' => 'ZONE-BATH-W', 'name' => 'Baños Oeste', 'type' => 'bathrooms', 'icon' => 'pi pi-building', 'anchor' => 'plazaWest', 'tone' => 'slate', 'x_percent' => 30, 'y_percent' => 56],
            ['code' => 'ZONE-BATH-E', 'name' => 'Baños Este', 'type' => 'bathrooms', 'icon' => 'pi pi-building', 'anchor' => 'entranceEast', 'tone' => 'slate', 'x_percent' => 84, 'y_percent' => 31],
            ['code' => 'ZONE-FOOD', 'name' => 'Patio de Comida', 'type' => 'food', 'icon' => 'pi pi-shopping-bag', 'anchor' => 'theaterSouth', 'tone' => 'amber', 'x_percent' => 68, 'y_percent' => 68],
            ['code' => 'ZONE-INFO-N', 'name' => 'Punto Informativo Norte', 'type' => 'info', 'icon' => 'pi pi-info-circle', 'anchor' => 'entranceNorth', 'tone' => 'cyan', 'x_percent' => 69, 'y_percent' => 24],
            ['code' => 'ZONE-STAGE', 'name' => 'Tarima Principal', 'type' => 'stage', 'icon' => 'pi pi-microphone', 'anchor' => 'tarimaNode', 'tone' => 'sky', 'x_percent' => 82, 'y_percent' => 53],
        ];

        foreach ($zones as $row) {
            MapZone::query()->updateOrCreate(
                ['fair_id' => $fair->id, 'code' => $row['code']],
                [
                    'name' => $row['name'],
                    'type' => $row['type'],
                    'icon' => $row['icon'],
                    'anchor' => $row['anchor'],
                    'tone' => $row['tone'],
                    'description' => $row['name'],
                    'x_percent' => $row['x_percent'],
                    'y_percent' => $row['y_percent'],
                    'is_active' => true,
                ]
            );
        }

        $events = [
            ['title' => 'Apertura oficial de la feria', 'type' => 'ceremonia', 'slot_id' => 'tarima', 'place_label' => 'Tarima principal', 'starts_at' => '2026-09-20 09:00:00', 'ends_at' => '2026-09-20 09:40:00'],
            ['title' => 'Ruta editorial del Cibao', 'type' => 'charla', 'slot_id' => 'libros', 'place_label' => 'Pabellón Libros', 'starts_at' => '2026-09-20 10:30:00', 'ends_at' => '2026-09-20 11:30:00'],
            ['title' => 'Taller infantil de lectura', 'type' => 'infantil', 'slot_id' => 'infantil', 'place_label' => 'Pabellón Infantil', 'starts_at' => '2026-09-20 11:45:00', 'ends_at' => '2026-09-20 12:45:00'],
        ];

        foreach ($events as $row) {
            MapEvent::query()->updateOrCreate(
                ['fair_id' => $fair->id, 'title' => $row['title'], 'starts_at' => $row['starts_at']],
                [
                    'type' => $row['type'],
                    'slot_id' => $row['slot_id'],
                    'place_label' => $row['place_label'],
                    'description' => $row['title'],
                    'ends_at' => $row['ends_at'],
                    'is_active' => true,
                ]
            );
        }
    }
}
