<?php

namespace Database\Seeders;

use App\Models\Equipment;
use DateTimeImmutable;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $types = ['Laptop', 'Monitor', 'Computadora de escritorio', 'Impresora', 'Tablet', 'Proyector'];
        $clients = ['Andes Nube SAC', 'Logística Valle Azul SRL', 'Grupo Sol de Cobre SAC', 'Estudio Río Claro SAC'];
        $states = ['Disponible', 'Alquilado', 'Mantenimiento', 'Alquilado', 'Disponible'];
        $start = new DateTimeImmutable('2026-01-01');
        $rows = [];

        for ($index = 0; $index < 100; $index++) {
            [$code, $type] = match ($index) {
                97 => ['EQ-A12', 'Proyector'],
                98 => ['LAP001', 'Laptop'],
                99 => ['MON001', 'Monitor'],
                default => [sprintf('EQ%03d', $index + 1), $types[$index % count($types)]],
            };
            $state = $states[$index % count($states)];
            $rented = $state === 'Alquilado';

            $rows[] = [
                'codigo' => $code,
                'tipo' => $type,
                'cliente' => $rented ? $clients[intdiv($index, 5) % count($clients)] : null,
                'estado' => $state,
                'fecha_entrega' => $rented ? $start->modify('+'.($index * 3).' days')->format('Y-m-d') : null,
            ];
        }

        Equipment::query()->insertOrIgnore($rows);
    }
}
