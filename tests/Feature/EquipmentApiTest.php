<?php

namespace Tests\Feature;

use App\Models\Equipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EquipmentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->assertSame('db', DB::connection()->getConfig('host'));
        $this->assertSame('leasein_test', DB::scalar('select current_database()'));
    }

    public function test_empty_inventory_returns_an_empty_list(): void
    {
        $this->getJson('/api/equipos')->assertOk()->assertContent('[]');
    }

    public function test_inventory_is_ordered_by_code_and_includes_dates_and_nulls(): void
    {
        $rented = Equipment::create([
            'codigo' => 'MON001',
            'tipo' => 'Monitor',
            'estado' => 'Alquilado',
            'cliente' => 'Estudio Sur SAC',
            'fecha_entrega' => '2026-03-12',
        ]);
        $available = $this->createEquipment('EQ001');

        $this->getJson('/api/equipos')->assertOk()->assertExactJson([
            [
                'id' => $available->id,
                'codigo' => 'EQ001',
                'tipo' => 'Laptop',
                'estado' => 'Disponible',
                'cliente' => null,
                'fecha_entrega' => null,
            ],
            [
                'id' => $rented->id,
                'codigo' => 'MON001',
                'tipo' => 'Monitor',
                'estado' => 'Alquilado',
                'cliente' => 'Estudio Sur SAC',
                'fecha_entrega' => '2026-03-12',
            ],
        ]);
    }

    #[DataProvider('codeLists')]
    public function test_exact_matches_preserve_first_occurrence(array $codes, array $found, array $missing): void
    {
        foreach (['EQ001', 'EQ002', 'EQ-A12'] as $code) {
            $this->createEquipment($code);
        }

        $this->expectsDatabaseQueryCount(1);

        $response = $this->postJson('/api/validar-equipos', ['codigos' => $codes])->assertOk();

        $expected = ['encontrados' => $found, 'no_encontrados' => $missing];
        $actual = json_decode($response->getContent(), flags: JSON_THROW_ON_ERROR);
        $this->assertSame($expected, (array) $actual);
    }

    public static function codeLists(): iterable
    {
        yield 'all found' => [['EQ002', 'EQ001'], ['EQ002', 'EQ001'], []];
        yield 'none found' => [['EQ999', 'EQ998'], [], ['EQ999', 'EQ998']];
        yield 'example' => [['EQ001', 'EQ002', 'EQ999'], ['EQ001', 'EQ002'], ['EQ999']];
        yield 'prefix only' => [['EQ00'], [], ['EQ00']];
        yield 'normalized order' => [
            [' z ', 'eq002', ' Eq-A12 ', 'Z', 'a', 'EQ002', 'eq001', 'eq-a12'],
            ['EQ002', 'EQ-A12', 'EQ001'],
            ['Z', 'A'],
        ];
        yield 'literal symbols' => [['EQ%', 'EQ00_', '0', 'a b'], [], ['EQ%', 'EQ00_', '0', 'A B']];
        yield 'maximum length' => [[str_repeat('a', 50)], [], [str_repeat('A', 50)]];
    }

    #[DataProvider('invalidInputs')]
    public function test_invalid_input_returns_spanish_errors(array $payload, string $field): void
    {
        $response = $this->postJson('/api/validar-equipos', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertStringContainsString('código', $response->json('message'));
    }

    public function test_multiple_errors_are_summarized_in_spanish(): void
    {
        $this->postJson('/api/validar-equipos', ['codigos' => [false, null, []]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['codigos.0', 'codigos.1', 'codigos.2'])
            ->assertJsonPath('message', 'El código de la posición 1 debe ser una cadena de texto. (y 2 errores más)');
    }

    public static function invalidInputs(): iterable
    {
        yield 'missing' => [[], 'codigos'];
        yield 'empty list' => [['codigos' => []], 'codigos'];
        yield 'null list' => [['codigos' => null], 'codigos'];
        yield 'string' => [['codigos' => 'EQ001'], 'codigos'];
        yield 'numeric keys object' => [['codigos' => (object) ['EQ001']], 'codigos'];
        yield 'named keys object' => [['codigos' => ['key' => 'EQ001']], 'codigos'];

        foreach ([null, 123, 1.2, true, (object) ['key' => 'EQ001'], ['EQ001'], '', "  \t ", str_repeat('a', 51)] as $value) {
            yield [['codigos' => ['EQ001', $value]], 'codigos.1'];
        }
    }

    private function createEquipment(string $code): Equipment
    {
        return Equipment::create(['codigo' => $code, 'tipo' => 'Laptop', 'estado' => 'Disponible']);
    }
}
