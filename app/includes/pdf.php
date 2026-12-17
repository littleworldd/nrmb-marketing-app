<?php
// © 2026 Juan Pablo Caro Carrasco. Todos los derechos reservados. Prohibida su copia o uso sin autorización. Ver LICENSE.
/* Generador simple de PDF (tablas y texto) sin librerías externas. */

class PdfSimple
{
    private array $paginas = [];
    private int $actual = -1;
    public float $W;
    public float $H;
    public float $y = 0;
    public float $margen = 36;
    private string $pie;

    private const ANCHOS = [
        ' ' => 278, '!' => 278, '"' => 355, '#' => 556, '$' => 556, '%' => 889, '&' => 667, "'" => 191, '(' => 333, ')' => 333,
        '*' => 389, '+' => 584, ',' => 278, '-' => 333, '.' => 278, '/' => 278, ':' => 278, ';' => 278, '<' => 584, '=' => 584,
        '>' => 584, '?' => 556, '@' => 1015, 'A' => 667, 'B' => 667, 'C' => 722, 'D' => 722, 'E' => 667, 'F' => 611, 'G' => 778,
        'H' => 722, 'I' => 278, 'J' => 500, 'K' => 667, 'L' => 556, 'M' => 833, 'N' => 722, 'O' => 778, 'P' => 667, 'Q' => 778,
        'R' => 722, 'S' => 667, 'T' => 611, 'U' => 722, 'V' => 667, 'W' => 944, 'X' => 667, 'Y' => 667, 'Z' => 611, '[' => 278,
        '\\' => 278, ']' => 278, '^' => 469, '_' => 556, '`' => 333, 'a' => 556, 'b' => 556, 'c' => 500, 'd' => 556, 'e' => 556,
        'f' => 278, 'g' => 556, 'h' => 556, 'i' => 222, 'j' => 222, 'k' => 500, 'l' => 222, 'm' => 833, 'n' => 556, 'o' => 556,
        'p' => 556, 'q' => 556, 'r' => 333, 's' => 500, 't' => 278, 'u' => 556, 'v' => 500, 'w' => 722, 'x' => 500, 'y' => 500,
        'z' => 500, '{' => 334, '|' => 260, '}' => 334, '~' => 584,
    ];

    public const COLORES = [
        'azul' => [0.478, 0.353, 0.267], 'verde' => [0.118, 0.482, 0.271], 'rojo' => [0.753, 0.224, 0.169],
        'amarillo' => [0.722, 0.525, 0.043], 'gris' => [0.45, 0.47, 0.5], 'negro' => [0.13, 0.13, 0.15],
        'blanco' => [1, 1, 1], 'fondo' => [0.98, 0.965, 0.945], 'fondo_rojo' => [0.99, 0.92, 0.91], 'fondo_verde' => [0.91, 0.97, 0.93],
    ];

    public function __construct(bool $horizontal = false, string $pie = '')
    {
        [$this->W, $this->H] = $horizontal ? [842, 595] : [595, 842];
        $this->pie = $pie;
        $this->nuevaPagina();
    }

    public function nuevaPagina(): void
    {
        $this->paginas[] = '';
        $this->actual++;
        $this->y = $this->margen;
    }

    private static function enc(string $s): string
    {
        $s = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
        return strtr((string)$s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
    }

    public function ancho(string $s, float $tam, bool $negrita = false): float
    {
        $w = 0;
        foreach (mb_str_split($s) as $ch) $w += self::ANCHOS[$ch] ?? 556;
        return $w * $tam / 1000 * ($negrita ? 1.06 : 1);
    }

    /** Recorta el texto para que quepa en el ancho dado. */
    public function recortar(string $s, float $max, float $tam, bool $negrita = false): string
    {
        if ($this->ancho($s, $tam, $negrita) <= $max) return $s;
        while ($s !== '' && $this->ancho($s . '...', $tam, $negrita) > $max) $s = mb_substr($s, 0, -1);
        return $s . '...';
    }

    private function color(string $c, bool $relleno): string
    {
        [$r, $g, $b] = self::COLORES[$c] ?? self::COLORES['negro'];
        return sprintf('%.3F %.3F %.3F %s ', $r, $g, $b, $relleno ? 'rg' : 'RG');
    }

    public function texto(float $x, float $y, string $t, float $tam = 10, bool $negrita = false, string $color = 'negro'): void
    {
        $this->paginas[$this->actual] .= 'BT ' . $this->color($color, true) . '/F' . ($negrita ? 2 : 1) . ' ' . $tam . ' Tf '
            . sprintf('%.2F %.2F', $x, $this->H - $y) . ' Td (' . self::enc($t) . ') Tj ET' . "\n";
    }

    public function rect(float $x, float $y, float $w, float $h, string $color): void
    {
        $this->paginas[$this->actual] .= $this->color($color, true) . sprintf('%.2F %.2F %.2F %.2F re f', $x, $this->H - $y - $h, $w, $h) . "\n";
    }

    /** Avanza el cursor y salta de página si no hay espacio. */
    public function espacio(float $alto): bool
    {
        if ($this->y + $alto > $this->H - $this->margen - 14) {
            $this->nuevaPagina();
            return true;
        }
        return false;
    }

    public function parrafo(string $t, float $tam = 10, bool $negrita = false, string $color = 'negro'): void
    {
        $max = $this->W - 2 * $this->margen;
        $linea = '';
        foreach (preg_split('/\s+/', $t) as $pal) {
            $prueba = $linea === '' ? $pal : "$linea $pal";
            if ($this->ancho($prueba, $tam, $negrita) > $max && $linea !== '') {
                $this->espacio($tam * 1.4);
                $this->y += $tam * 1.4;
                $this->texto($this->margen, $this->y, $linea, $tam, $negrita, $color);
                $linea = $pal;
            } else {
                $linea = $prueba;
            }
        }
        if ($linea !== '') {
            $this->espacio($tam * 1.4);
            $this->y += $tam * 1.4;
            $this->texto($this->margen, $this->y, $linea, $tam, $negrita, $color);
        }
    }

    /**
     * $cols: [[titulo, ancho_relativo, 'L'|'R'|'C'], ...]
     * $filas: arreglo de filas; una fila puede traer ['_color' => 'rojo'|'verde'] para resaltarla.
     */
    public function tabla(array $cols, array $filas, float $tam = 8.5): void
    {
        $total = array_sum(array_column($cols, 1));
        $disp = $this->W - 2 * $this->margen;
        $anchos = array_map(fn($c) => $c[1] * $disp / $total, $cols);
        $alto = $tam * 2;
        $cab = function () use ($cols, $anchos, $alto, $tam) {
            $this->rect($this->margen, $this->y, $this->W - 2 * $this->margen, $alto, 'azul');
            $x = $this->margen;
            foreach ($cols as $i => $c) {
                $this->celda($x, $anchos[$i], $c[0], $tam, true, 'blanco', $c[2] ?? 'L', $alto);
                $x += $anchos[$i];
            }
            $this->y += $alto;
        };
        $this->espacio($alto * 2);
        $cab();
        foreach (array_values($filas) as $n => $fila) {
            $resalte = $fila['_color'] ?? null;
            unset($fila['_color']);
            if ($this->espacio($alto)) $cab();
            $fondo = $resalte === 'rojo' ? 'fondo_rojo' : ($resalte === 'verde' ? 'fondo_verde' : ($n % 2 ? 'fondo' : null));
            if ($fondo) $this->rect($this->margen, $this->y, $this->W - 2 * $this->margen, $alto, $fondo);
            $x = $this->margen;
            foreach (array_values($fila) as $i => $v) {
                $this->celda($x, $anchos[$i], (string)$v, $tam, false, $resalte === 'rojo' && $i === 0 ? 'rojo' : 'negro', $cols[$i][2] ?? 'L', $alto);
                $x += $anchos[$i];
            }
            $this->y += $alto;
        }
        $this->y += 8;
    }

    private function celda(float $x, float $w, string $t, float $tam, bool $neg, string $color, string $al, float $alto): void
    {
        $t = $this->recortar($t, $w - 6, $tam, $neg);
        $tw = $this->ancho($t, $tam, $neg);
        $tx = $al === 'R' ? $x + $w - 3 - $tw : ($al === 'C' ? $x + ($w - $tw) / 2 : $x + 3);
        $this->texto($tx, $this->y + $alto / 2 + $tam * 0.35, $t, $tam, $neg, $color);
    }

    public function descargar(string $archivo): void
    {
        $n = count($this->paginas);
        foreach ($this->paginas as $i => &$p) {
            $this->actual = $i;
            $pie = trim($this->pie . '   Página ' . ($i + 1) . ' de ' . $n);
            $p .= 'BT ' . $this->color('gris', true) . '/F1 8 Tf ' . sprintf('%.2F %.2F', $this->margen, 18) . ' Td (' . self::enc($pie) . ') Tj ET' . "\n";
        }
        unset($p);
        $obj = [];
        $obj[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $obj[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $obj[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $id = 5;
        foreach ($this->paginas as $p) {
            $cont = gzcompress($p);
            $obj[$id] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $this->W . ' ' . $this->H . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . ($id + 1) . ' 0 R >>';
            $obj[$id + 1] = "<< /Length " . strlen($cont) . " /Filter /FlateDecode >>\nstream\n" . $cont . "\nendstream";
            $kids[] = "$id 0 R";
            $id += 2;
        }
        $obj[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $n . ' >>';
        ksort($obj);
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offs = [];
        foreach ($obj as $k => $v) {
            $offs[$k] = strlen($out);
            $out .= "$k 0 obj\n$v\nendobj\n";
        }
        $x = strlen($out);
        $out .= "xref\n0 " . (count($obj) + 1) . "\n0000000000 65535 f \n";
        foreach ($offs as $o) $out .= sprintf("%010d 00000 n \n", $o);
        $out .= "trailer\n<< /Size " . (count($obj) + 1) . " /Root 1 0 R >>\nstartxref\n$x\n%%EOF";
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $archivo . '"');
        header('Content-Length: ' . strlen($out));
        header('Cache-Control: no-store');
        echo $out;
        exit;
    }
}
