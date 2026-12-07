<?php

namespace App\Services;

/**
 * Proporción de edición entre el texto original de la IA y el texto editado:
 * distancia de Levenshtein por palabras dividida entre la longitud mayor (0 = igual, 1 = totalmente distinto).
 */
class TextDiff
{
    public static function editRatio(string $original, string $edited): float
    {
        $a = self::words($original);
        $b = self::words($edited);
        $max = max(count($a), count($b));
        if ($max === 0) {
            return 0.0;
        }

        // Levenshtein clásico sobre listas de palabras (programación dinámica de dos filas).
        $prev = range(0, count($b));
        foreach ($a as $i => $wa) {
            $cur = [$i + 1];
            foreach ($b as $j => $wb) {
                $cost = $wa === $wb ? 0 : 1;
                $cur[] = min($prev[$j + 1] + 1, $cur[$j] + 1, $prev[$j] + $cost);
            }
            $prev = $cur;
        }

        return round(min(1, $prev[count($b)] / $max), 4);
    }

    /** @return list<string> */
    private static function words(string $text): array
    {
        $text = mb_strtolower(trim($text));

        return $text === '' ? [] : preg_split('/\s+/u', $text);
    }
}
