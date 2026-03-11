<?php

namespace App\Support;

final class ProductUnitCatalog
{
    /**
     * @var array<int, array{code:string,label:string,allow_decimal:bool}>
     */
    private const CATALOG = [
        ['code' => 'UND', 'label' => 'Unidad (Und)', 'allow_decimal' => false],
        ['code' => 'PAR', 'label' => 'Par', 'allow_decimal' => false],
        ['code' => 'CAJA', 'label' => 'Caja', 'allow_decimal' => false],
        ['code' => 'PAQ', 'label' => 'Paquete', 'allow_decimal' => false],
        ['code' => 'DOC', 'label' => 'Docena', 'allow_decimal' => false],
        ['code' => 'KIT', 'label' => 'Kit', 'allow_decimal' => false],
        ['code' => 'ROLLO', 'label' => 'Rollo', 'allow_decimal' => false],
        ['code' => 'KG', 'label' => 'Kilogramo (Kg)', 'allow_decimal' => true],
        ['code' => 'GR', 'label' => 'Gramo (Gr)', 'allow_decimal' => true],
        ['code' => 'LT', 'label' => 'Litro (Lt)', 'allow_decimal' => true],
        ['code' => 'ML', 'label' => 'Mililitro (Ml)', 'allow_decimal' => true],
        ['code' => 'MT', 'label' => 'Metro (Mt)', 'allow_decimal' => true],
        ['code' => 'CM', 'label' => 'Centimetro (Cm)', 'allow_decimal' => true],
        ['code' => 'M2', 'label' => 'Metro cuadrado (M2)', 'allow_decimal' => true],
        ['code' => 'M3', 'label' => 'Metro cubico (M3)', 'allow_decimal' => true],
        ['code' => 'SERV', 'label' => 'Servicio', 'allow_decimal' => true],
    ];

    /**
     * @var array<string, string>
     */
    private const ALIASES = [
        'UNIDAD' => 'UND',
        'UNIDADES' => 'UND',
        'UNID' => 'UND',
        'UND' => 'UND',
        'U' => 'UND',
        'PARES' => 'PAR',
        'PAQUETE' => 'PAQ',
        'PAQUETES' => 'PAQ',
        'DOCENA' => 'DOC',
        'DOCENAS' => 'DOC',
        'LITRO' => 'LT',
        'LITROS' => 'LT',
        'MILILITRO' => 'ML',
        'MILILITROS' => 'ML',
        'METRO' => 'MT',
        'METROS' => 'MT',
        'CENTIMETRO' => 'CM',
        'CENTIMETROS' => 'CM',
        'METRO2' => 'M2',
        'METRO CUADRADO' => 'M2',
        'METROS CUADRADOS' => 'M2',
        'METRO3' => 'M3',
        'METRO CUBICO' => 'M3',
        'METROS CUBICOS' => 'M3',
        'SERVICIO' => 'SERV',
        'SERVICIOS' => 'SERV',
    ];

    /**
     * @return array<int, array{code:string,label:string,allow_decimal:bool}>
     */
    public static function all(): array
    {
        return self::CATALOG;
    }

    /**
     * @return array<int, string>
     */
    public static function codes(): array
    {
        return array_values(array_map(
            static fn (array $row): string => $row['code'],
            self::CATALOG
        ));
    }

    public static function defaultCode(): string
    {
        return 'UND';
    }

    public static function normalize(?string $unit): ?string
    {
        if ($unit === null) {
            return null;
        }

        $raw = trim($unit);
        if ($raw === '') {
            return null;
        }

        $upper = mb_strtoupper($raw, 'UTF-8');
        $upper = preg_replace('/\s+/', ' ', $upper);
        $upper = is_string($upper) ? trim($upper) : '';
        if ($upper === '') {
            return null;
        }

        if (isset(self::ALIASES[$upper])) {
            return self::ALIASES[$upper];
        }

        return $upper;
    }

    public static function allowsDecimal(?string $unit): bool
    {
        $normalized = self::normalize($unit);
        if ($normalized === null) {
            return false;
        }

        foreach (self::CATALOG as $row) {
            if ($row['code'] === $normalized) {
                return (bool) $row['allow_decimal'];
            }
        }

        return false;
    }
}

