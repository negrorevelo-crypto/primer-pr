<?php
declare(strict_types=1);

/**
 * Código de barras Code 128 (juego B) en SVG. Codifica de verdad el texto (el ASIN):
 * un lector de códigos lo lee igual que en una etiqueta de despacho.
 */
function code128_patterns(): array
{
    return [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];
}

function barcode_svg(string $text, int $height = 34): string
{
    $text = preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
    $patterns = code128_patterns();
    $codes = [104]; // Start B
    foreach (str_split($text) as $char) {
        $codes[] = ord($char) - 32;
    }
    $checksum = 104;
    for ($i = 1, $n = count($codes); $i < $n; $i++) {
        $checksum += $codes[$i] * $i;
    }
    $codes[] = $checksum % 103;
    $codes[] = 106; // Stop

    $x = 10; // zona en blanco
    $bars = '';
    foreach ($codes as $code) {
        $pattern = $patterns[$code];
        foreach (str_split($pattern) as $k => $width) {
            $w = (int) $width;
            if ($k % 2 === 0) {
                $bars .= 'M' . $x . ' 0h' . $w . 'v' . $height . 'h-' . $w . 'z';
            }
            $x += $w;
        }
    }
    $total = $x + 10;
    return '<svg class="barcode" viewBox="0 0 ' . $total . ' ' . $height . '" preserveAspectRatio="none" role="img" aria-label="' . e(t('label.barcode_aria', ['asin' => $text])) . '"><path d="' . $bars . '"/></svg>';
}
