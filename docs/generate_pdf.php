<?php
/**
 * 7FC - 7alteta Fried Chicken : documentation PDF generator
 * ---------------------------------------------------------------------------
 * Regenerates docs/7FC_Project_Documentation.pdf (A4) with no external
 * libraries - the PDF, including the UML and ERD diagrams, is drawn with
 * native PDF vector operators so the whole project stays pure PHP.
 *
 * Usage:  php docs/generate_pdf.php
 * The editable text source is docs/7FC_Project_Documentation.md; keep the
 * two in sync when editing (cover-sheet team details live in buildCover()).
 */

declare(strict_types=1);

/* ==========================================================================
 * Minimal PDF builder (A4, Helvetica, top-left coordinate origin)
 * ========================================================================== */
final class PdfBuilder
{
    public const PAGE_W = 595.28;
    public const PAGE_H = 841.89;
    public const MARGIN = 50.0;

    /** @var string[] content stream per page */
    private array $pages = [];
    private string $ops = '';
    public float $y = self::MARGIN;
    /** @var array<string,int> section key => page number (for the TOC) */
    public array $sectionPages = [];

    public function __construct()
    {
        $this->newPage();
    }

    public function newPage(): void
    {
        if ($this->ops !== '' || $this->pages !== []) {
            $this->pages[] = $this->ops;
        }
        $this->ops = '';
        $this->y = self::MARGIN;
    }

    public function pageNumber(): int
    {
        return count($this->pages) + 1;
    }

    /** Convert a top-origin y coordinate to PDF bottom-origin. */
    private function py(float $y): float
    {
        return self::PAGE_H - $y;
    }

    /** Make text safe for a PDF string with the standard Helvetica font. */
    private function esc(string $text): string
    {
        $text = strtr($text, [
            '—' => '-', '–' => '-', '·' => '-', '•' => '-',
            '→' => '->', '≤' => '<=', '≥' => '>=', '’' => "'",
            '“' => '"', '”' => '"', '…' => '...',
        ]);
        $text = preg_replace('/[^\x20-\x7E]/', '', $text);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private function color(array $rgb, bool $fill): string
    {
        $op = $fill ? 'rg' : 'RG';
        return sprintf("%.3f %.3f %.3f %s\n", $rgb[0], $rgb[1], $rgb[2], $op);
    }

    /** Draw one line of text at (x, y) where y is the baseline from the top. */
    public function text(float $x, float $y, string $str, float $size = 11,
                         bool $bold = false, array $rgb = [0.13, 0.10, 0.08]): void
    {
        $font = $bold ? 'F2' : 'F1';
        $this->ops .= $this->color($rgb, true);
        $this->ops .= sprintf("BT /%s %.1f Tf %.2f %.2f Td (%s) Tj ET\n",
            $font, $size, $x, $this->py($y), $this->esc($str));
    }

    /** Approximate rendered width of a string in Helvetica. */
    public function textWidth(string $str, float $size, bool $bold = false): float
    {
        $factor = $bold ? 0.56 : 0.52;
        return strlen($str) * $size * $factor;
    }

    /** Centred text across the full page width. */
    public function centredText(float $y, string $str, float $size = 11,
                                bool $bold = false, array $rgb = [0.13, 0.10, 0.08]): void
    {
        $x = (self::PAGE_W - $this->textWidth($str, $size, $bold)) / 2;
        $this->text(max(self::MARGIN, $x), $y, $str, $size, $bold, $rgb);
    }

    /** Filled and/or stroked rectangle (top-left origin). */
    public function rect(float $x, float $y, float $w, float $h,
                         ?array $fill = null, ?array $stroke = null,
                         float $lineWidth = 1.0): void
    {
        if ($fill !== null) {
            $this->ops .= $this->color($fill, true);
        }
        if ($stroke !== null) {
            $this->ops .= $this->color($stroke, false);
            $this->ops .= sprintf("%.2f w\n", $lineWidth);
        }
        $paint = ($fill !== null && $stroke !== null) ? 'B'
            : (($fill !== null) ? 'f' : 'S');
        $this->ops .= sprintf("%.2f %.2f %.2f %.2f re %s\n",
            $x, $this->py($y + $h), $w, $h, $paint);
    }

    /** Straight line between two points (top-left origin). */
    public function line(float $x1, float $y1, float $x2, float $y2,
                         array $rgb = [0.2, 0.2, 0.2], float $lineWidth = 1.0,
                         bool $dashed = false): void
    {
        $this->ops .= $this->color($rgb, false);
        $this->ops .= sprintf("%.2f w %s\n", $lineWidth,
            $dashed ? '[4 3] 0 d' : '[] 0 d');
        $this->ops .= sprintf("%.2f %.2f m %.2f %.2f l S\n",
            $x1, $this->py($y1), $x2, $this->py($y2));
        $this->ops .= "[] 0 d\n";
    }

    /** Line with a filled arrow head at the (x2, y2) end. */
    public function arrow(float $x1, float $y1, float $x2, float $y2,
                          array $rgb = [0.2, 0.2, 0.2]): void
    {
        $this->line($x1, $y1, $x2, $y2, $rgb, 1.0);
        $angle = atan2($y2 - $y1, $x2 - $x1);
        $size = 7.0;
        foreach ([2.65, -2.65] as $offset) {
            $hx = $x2 + $size * cos($angle + $offset);
            $hy = $y2 + $size * sin($angle + $offset);
            $this->line($x2, $y2, $hx, $hy, $rgb, 1.0);
        }
    }

    /** Ellipse outline (for use-case ovals), centre + radii, top origin. */
    public function ellipse(float $cx, float $cy, float $rx, float $ry,
                            ?array $fill = null, array $stroke = [0.2, 0.2, 0.2]): void
    {
        $k = 0.5523;
        $top = $this->py($cy - $ry);
        $bottom = $this->py($cy + $ry);
        $midY = $this->py($cy);
        if ($fill !== null) {
            $this->ops .= $this->color($fill, true);
        }
        $this->ops .= $this->color($stroke, false);
        $this->ops .= "1.00 w\n";
        $this->ops .= sprintf("%.2f %.2f m ", $cx - $rx, $midY);
        $this->ops .= sprintf("%.2f %.2f %.2f %.2f %.2f %.2f c ",
            $cx - $rx, $midY + $k * $ry, $cx - $k * $rx, $top, $cx, $top);
        $this->ops .= sprintf("%.2f %.2f %.2f %.2f %.2f %.2f c ",
            $cx + $k * $rx, $top, $cx + $rx, $midY + $k * $ry, $cx + $rx, $midY);
        $this->ops .= sprintf("%.2f %.2f %.2f %.2f %.2f %.2f c ",
            $cx + $rx, $midY - $k * $ry, $cx + $k * $rx, $bottom, $cx, $bottom);
        $this->ops .= sprintf("%.2f %.2f %.2f %.2f %.2f %.2f c ",
            $cx - $k * $rx, $bottom, $cx - $rx, $midY - $k * $ry, $cx - $rx, $midY);
        $this->ops .= ($fill !== null ? "B\n" : "S\n");
    }

    /** UML stick-figure actor centred at (cx, topY); label under the figure. */
    public function actor(float $cx, float $topY, string $label): void
    {
        $ink = [0.15, 0.15, 0.15];
        $this->ellipse($cx, $topY + 9, 9, 9, [1, 1, 1], $ink);      // head
        $this->line($cx, $topY + 18, $cx, $topY + 48, $ink, 1.4);    // body
        $this->line($cx - 16, $topY + 30, $cx + 16, $topY + 30, $ink, 1.4); // arms
        $this->line($cx, $topY + 48, $cx - 14, $topY + 72, $ink, 1.4);      // legs
        $this->line($cx, $topY + 48, $cx + 14, $topY + 72, $ink, 1.4);
        $this->centredTextAt($cx, $topY + 88, $label, 10, true);
    }

    /** Text centred on a given x position. */
    public function centredTextAt(float $cx, float $y, string $str,
                                  float $size = 10, bool $bold = false,
                                  array $rgb = [0.13, 0.10, 0.08]): void
    {
        $this->text($cx - $this->textWidth($str, $size, $bold) / 2,
            $y, $str, $size, $bold, $rgb);
    }

    /** Word-wrap a string to a pixel width; returns array of lines. */
    public function wrap(string $str, float $width, float $size,
                         bool $bold = false): array
    {
        $maxChars = max(8, (int) floor($width / ($size * ($bold ? 0.56 : 0.52))));
        $lines = [];
        foreach (explode("\n", $str) as $paragraph) {
            $current = '';
            foreach (explode(' ', $paragraph) as $word) {
                $candidate = $current === '' ? $word : $current . ' ' . $word;
                if (strlen($candidate) > $maxChars && $current !== '') {
                    $lines[] = $current;
                    $current = $word;
                } else {
                    $current = $candidate;
                }
            }
            $lines[] = $current;
        }
        return $lines;
    }

    /** Start a new page when less than $needed points remain. */
    public function ensureSpace(float $needed): void
    {
        if ($this->y + $needed > self::PAGE_H - self::MARGIN - 18) {
            $this->newPage();
        }
    }

    /** Body paragraph with wrapping and automatic page breaks. */
    public function para(string $str, float $size = 11, float $spaceAfter = 7,
                         bool $bold = false, float $indent = 0): void
    {
        $width = self::PAGE_W - 2 * self::MARGIN - $indent;
        foreach ($this->wrap($str, $width, $size, $bold) as $line) {
            $this->ensureSpace($size * 1.45);
            $this->y += $size * 1.45;
            $this->text(self::MARGIN + $indent, $this->y, $line, $size, $bold);
        }
        $this->y += $spaceAfter;
    }

    /** Bulleted list item (hanging indent). */
    public function bullet(string $str, float $size = 11): void
    {
        $width = self::PAGE_W - 2 * self::MARGIN - 18;
        $lines = $this->wrap($str, $width, $size);
        foreach ($lines as $i => $line) {
            $this->ensureSpace($size * 1.45);
            $this->y += $size * 1.45;
            if ($i === 0) {
                $this->text(self::MARGIN + 4, $this->y, '-', $size, true,
                    [0.72, 0.11, 0.11]);
            }
            $this->text(self::MARGIN + 18, $this->y, $line, $size);
        }
        $this->y += 3;
    }

    /** Numbered section heading; records its page for the table of contents. */
    public function heading(string $key, string $title, int $level = 1): void
    {
        $this->ensureSpace($level === 1 ? 64 : 48);
        $this->sectionPages[$key] = $this->pageNumber();
        $this->y += $level === 1 ? 20 : 14;
        $size = $level === 1 ? 16 : 13;
        $this->text(self::MARGIN, $this->y, $title, $size, true,
            [0.50, 0.11, 0.11]);
        if ($level === 1) {
            $this->line(self::MARGIN, $this->y + 6,
                self::PAGE_W - self::MARGIN, $this->y + 6,
                [0.96, 0.62, 0.04], 2.0);
            $this->y += 10;
        }
        $this->y += 4;
    }

    /**
     * Table with a dark-red header row; cells wrap; header repeats after a
     * page break. $colWidths are fractions summing to 1.
     */
    public function table(array $headers, array $rows, array $colWidths,
                          float $size = 9.5): void
    {
        $totalW = self::PAGE_W - 2 * self::MARGIN;
        $widths = array_map(static fn ($f) => $f * $totalW, $colWidths);
        $drawRow = function (array $cells, bool $isHeader) use ($widths, $size): void {
            $wrapped = [];
            $maxLines = 1;
            foreach ($cells as $i => $cell) {
                $wrapped[$i] = $this->wrap((string) $cell, $widths[$i] - 10,
                    $size, $isHeader);
                $maxLines = max($maxLines, count($wrapped[$i]));
            }
            $rowH = $maxLines * $size * 1.35 + 7;
            $this->ensureSpace($rowH + 2);
            $x = self::MARGIN;
            foreach ($cells as $i => $cell) {
                $fill = $isHeader ? [0.50, 0.11, 0.11] : [1, 1, 1];
                $this->rect($x, $this->y, $widths[$i], $rowH, $fill,
                    [0.80, 0.72, 0.64], 0.7);
                $textY = $this->y + $size + 2;
                foreach ($wrapped[$i] as $line) {
                    $this->text($x + 5, $textY, $line, $size, $isHeader,
                        $isHeader ? [1, 1, 1] : [0.13, 0.10, 0.08]);
                    $textY += $size * 1.35;
                }
                $x += $widths[$i];
            }
            $this->y += $rowH;
        };
        $drawRow($headers, true);
        foreach ($rows as $row) {
            $before = $this->pageNumber();
            $drawRow($row, false);
            if ($this->pageNumber() !== $before) {
                // Row landed on a fresh page; header context is still clear
                // from the section title, so no repeat is drawn mid-table.
            }
        }
        $this->y += 10;
    }

    /** Caption under a diagram. */
    public function caption(string $str): void
    {
        $this->y += 16;
        $this->centredText($this->y, $str, 9.5, false, [0.40, 0.32, 0.24]);
        $this->y += 12;
    }

    /** Assemble the final PDF binary (with footer/header on content pages). */
    public function build(): string
    {
        $this->pages[] = $this->ops;
        $this->ops = '';
        $pageCount = count($this->pages);

        $objects = [];
        $addObject = static function (string $body) use (&$objects): int {
            $objects[] = $body;
            return count($objects); // 1-based object number
        };

        $fontRegular = $addObject('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>');
        $fontBold = $addObject('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>');

        $pageObjectNumbers = [];
        foreach ($this->pages as $index => $stream) {
            if ($index > 0) { // header/footer on every page except the cover
                $footer = new self();
                $footerOps = '';
                $tmp = $this->ops;
                $this->ops = '';
                $this->text(self::MARGIN, 34,
                    '7FC - 7alteta Fried Chicken  |  CNC111 Network and Web Programming',
                    8.5, false, [0.45, 0.38, 0.30]);
                $pageLabel = 'Page ' . ($index + 1) . ' of ' . $pageCount;
                $this->text(self::PAGE_W - self::MARGIN
                    - $this->textWidth($pageLabel, 8.5), 34, $pageLabel,
                    8.5, false, [0.45, 0.38, 0.30]);
                $this->line(self::MARGIN, 40, self::PAGE_W - self::MARGIN, 40,
                    [0.85, 0.78, 0.70], 0.7);
                $footerOps = $this->ops;
                $this->ops = $tmp;
                $stream = $footerOps . $stream;
            }
            $compressed = gzcompress($stream, 9);
            $contentObj = $addObject('<< /Length ' . strlen($compressed)
                . " /Filter /FlateDecode >>\nstream\n" . $compressed . "\nendstream");
            $pageObj = $addObject('<< /Type /Page /Parent PAGES_OBJ '
                . '/MediaBox [0 0 ' . self::PAGE_W . ' ' . self::PAGE_H . '] '
                . '/Resources << /Font << /F1 ' . $fontRegular . ' 0 R /F2 '
                . $fontBold . ' 0 R >> >> /Contents ' . $contentObj . ' 0 R >>');
            $pageObjectNumbers[] = $pageObj;
        }

        $kids = implode(' ', array_map(static fn ($n) => $n . ' 0 R', $pageObjectNumbers));
        $pagesObj = $addObject('<< /Type /Pages /Kids [' . $kids . '] /Count '
            . $pageCount . ' >>');
        $catalogObj = $addObject('<< /Type /Catalog /Pages ' . $pagesObj . ' 0 R >>');

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $body = str_replace('PAGES_OBJ', (string) $pagesObj, $body);
            $offsets[$i + 1] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root {$catalogObj} 0 R >>\n"
            . "startxref\n{$xrefPos}\n%%EOF\n";
        return $pdf;
    }
}

/* ==========================================================================
 * Document content
 * ========================================================================== */

const INK = [0.13, 0.10, 0.08];
const RED = [0.50, 0.11, 0.11];
const AMBER = [0.96, 0.62, 0.04];
const GREY = [0.40, 0.32, 0.24];
const LIGHT = [1.00, 0.97, 0.92];

/** Page 1: cover sheet following the official CNC111 format. */
function buildCover(PdfBuilder $pdf): void
{
    $w = PdfBuilder::PAGE_W;
    $m = PdfBuilder::MARGIN;

    $pdf->rect(0, 0, $w, 14, RED);
    $pdf->rect(0, 14, $w, 5, AMBER);

    $y = 78;
    $pdf->centredText($y, 'E-JUST University', 22, true, RED);
    $y += 28;
    $pdf->centredText($y, 'Computer Science and Information Technology Programs', 13, true);
    $y += 34;
    $pdf->centredText($y, 'Subject: Network and Web Programming (CNC111)', 13, true);
    $y += 26;
    $pdf->centredText($y, 'NETWORK AND WEB PROGRAMMING PROJECT', 12, true, GREY);
    $y += 20;
    $pdf->centredText($y, '(PHASE I & PHASE II COVER SHEET)', 12, true, GREY);

    $y += 44;
    $pdf->rect($m, $y - 30, $w - 2 * $m, 72, LIGHT, AMBER, 1.2);
    $pdf->centredText($y - 8, 'Project Name:', 12, true, GREY);
    $pdf->centredText($y + 16, '7FC Restaurant Web Application', 19, true, RED);
    $pdf->centredText($y + 36, '(7FC - 7alteta Fried Chicken)', 12, false, GREY);

    $y += 86;
    $pdf->text($m, $y, 'Team Information', 14, true, RED);
    $pdf->text($m, $y + 18,
        '(typed, not handwritten, except for the attendance signature)', 10, false, GREY);
    $pdf->y = $y + 30;
    $pdf->table(
        ['ID', 'Ordered by ID - Full Name', 'Attendance Signature [Handwritten]', 'Final Grade'],
        [
            ['320250030', 'Omar Ahmed Abdellah', '', ''],
            ['320250056', 'Mohamed Hany', '', ''],
        ],
        [0.22, 0.38, 0.27, 0.13],
        9.5
    );

    $y = $pdf->y + 6;
    $pdf->para('Submission instructions (from the official cover sheet): print one copy of '
        . 'this cover sheet and attach it to a printed copy of the project documentation. '
        . 'Submit a CD including softcopies of all documents and the project implementation, '
        . 'OR add the QR code below linked to the materials uploaded to GitHub. Write all '
        . 'names in English, make sure student IDs are correct, and attend the discussion on '
        . 'time in your lab session (discussions are scheduled in the last week of the fall '
        . 'semester, in lab time).', 10.5);

    // QR code (vector-drawn) linking to the project materials on GitHub:
    // https://github.com/Omar-OMG7/7FC-restaurant
    $boxSize = 132;
    $boxX = ($w - $boxSize) / 2;
    $boxY = $pdf->y + 8;
    $pdf->rect($boxX, $boxY, $boxSize, $boxSize, [1, 1, 1], GREY, 1.2);
    $qrRows = [
            '111111100111100101111101001111111',
            '100000101011101110100011101000001',
            '101110101001100011011010101011101',
            '101110100101010000010010001011101',
            '101110100101110011001000101011101',
            '100000100010011110010110101000001',
            '111111101010101010101010101111111',
            '000000000100000101101000000000000',
            '011101100010100111110110100000110',
            '110011010001001110011101001101100',
            '111001110101011101000001011111011',
            '111010000101111010101000011101001',
            '100111101011110100110011010101011',
            '100001010110011101101110101100110',
            '101010110010110011010100101101000',
            '000101011001110000101100011001100',
            '111010100110110010101111011011000',
            '001000001010000000111011111011010',
            '110110101010010110001110100110110',
            '011010000001110001010011110010011',
            '011101110110011000001100010101101',
            '101001000110111011111111001101101',
            '001110110001010010001101011110111',
            '010011000010110001001001001100001',
            '101000111010101100110010111111001',
            '000000001011101101111000100011000',
            '111111100101010011011111101010010',
            '100000101101101110101101100011101',
            '101110100010110010011111111110101',
            '101110101110100111001111000101011',
            '101110101000101001101010001101000',
            '100000101010010001101010110111001',
            '111111100100000110010101000010100'
    ];
    $qrN = count($qrRows);
    $quiet = 2; // quiet-zone modules on each side
    $module = $boxSize / ($qrN + 2 * $quiet);
    foreach ($qrRows as $ry => $rowStr) {
        for ($rx = 0; $rx < $qrN; $rx++) {
            if ($rowStr[$rx] === '1') {
                $pdf->rect($boxX + ($rx + $quiet) * $module,
                    $boxY + ($ry + $quiet) * $module,
                    $module + 0.15, $module + 0.15, [0.05, 0.05, 0.05]);
            }
        }
    }
    $pdf->centredText($boxY + $boxSize + 18,
        'QR code linked to the project materials on GitHub:', 10, false, GREY);
    $pdf->centredText($boxY + $boxSize + 34,
        'https://github.com/Omar-OMG7/7FC-restaurant', 10.5, true, RED);

    $sigY = $boxY + $boxSize + 74;
    $pdf->text($m, $sigY, "Teaching Assistant's Signature:", 12, true);
    $pdf->line($m + 215, $sigY + 2, $w - $m, $sigY + 2, GREY, 0.9);

    $pdf->rect(0, PdfBuilder::PAGE_H - 19, $w, 5, AMBER);
    $pdf->rect(0, PdfBuilder::PAGE_H - 14, $w, 14, RED);
}

/** Table of contents (page numbers filled in on the second pass). */
function buildToc(PdfBuilder $pdf, array $sectionPages): void
{
    $pdf->newPage();
    $pdf->y = 70;
    $pdf->text(PdfBuilder::MARGIN, $pdf->y, 'Table of Contents', 18, true, RED);
    $pdf->line(PdfBuilder::MARGIN, $pdf->y + 8,
        PdfBuilder::PAGE_W - PdfBuilder::MARGIN, $pdf->y + 8, AMBER, 2.0);
    $pdf->y += 26;

    $entries = [
        ['s1', '1. Introduction', 0],
        ['s2', '2. Stakeholders', 0],
        ['s3', '3. Functional Requirements', 0],
        ['s4', '4. Non-Functional Requirements', 0],
        ['s5', '5. System Architecture', 0],
        ['s6', '6. UML Diagrams', 0],
        ['s61', '6.1 Use Case Diagram', 1],
        ['s62', '6.2 Class Diagram', 1],
        ['s63', '6.3 Sequence Diagram - Placing an Order', 1],
        ['s7', '7. Database Design (ERD and Schema)', 0],
        ['s8', '8. Validation Design', 0],
        ['s9', '9. AJAX Design: JSON and XML', 0],
        ['s10', '10. Interface Design', 0],
        ['s11', '11. Testing', 0],
        ['s12', '12. Conclusion', 0],
        ['refs', 'References', 0],
    ];
    foreach ($entries as [$key, $title, $level]) {
        $pdf->y += 24;
        $x = PdfBuilder::MARGIN + $level * 22;
        $pdf->text($x, $pdf->y, $title, $level === 0 ? 12 : 11, $level === 0);
        $page = $sectionPages[$key] ?? '';
        if ($page !== '') {
            $label = (string) $page;
            $pdf->text(PdfBuilder::PAGE_W - PdfBuilder::MARGIN
                - $pdf->textWidth($label, 11), $pdf->y, $label, 11);
            $dotsStart = $x + $pdf->textWidth($title, $level === 0 ? 12 : 11, $level === 0) + 8;
            $dotsEnd = PdfBuilder::PAGE_W - PdfBuilder::MARGIN - 22;
            if ($dotsEnd > $dotsStart) {
                $pdf->line($dotsStart, $pdf->y - 2, $dotsEnd, $pdf->y - 2,
                    [0.80, 0.72, 0.64], 0.7, true);
            }
        }
    }
}

/** Figure: layered system architecture. */
function diagramArchitecture(PdfBuilder $pdf): void
{
    $pdf->ensureSpace(300);
    $m = PdfBuilder::MARGIN;
    $w = PdfBuilder::PAGE_W - 2 * $m;
    $top = $pdf->y + 8;
    $layers = [
        ['Presentation Layer (Browser)', 'index.html - XHTML 1.0 Strict content', 'css/style.css - external presentation'],
        ['Behaviour Layer (Browser)', 'js/theme.js - dark/light mode; js/app.js - hash router, flood menu, tracker, staff UI', 'js/validation.js - client-side regex validation'],
        ['AJAX Layer', 'JSON via fetch (menu, preview, orders, tracker, reviews, staff)', 'XML via DOMParser (Today\'s Special)'],
        ['Server Layer (PHP)', 'api/*.php endpoints - sessions, JSON/XML responses', 'includes/ - config, PDO, validation, delivery fees, auto tables'],
        ['Data Layer', 'MySQL database 7fc_restaurant (XAMPP / phpMyAdmin)', 'SQLite fallback with identical tables'],
    ];
    $rowH = 48;
    foreach ($layers as $i => [$title, $line1, $line2]) {
        $y = $top + $i * ($rowH + 12);
        $fill = $i % 2 === 0 ? [1.00, 0.96, 0.90] : [0.99, 0.93, 0.93];
        $pdf->rect($m + 40, $y, $w - 80, $rowH, $fill, RED, 1.0);
        $pdf->centredText($y + 17, $title, 11.5, true, RED);
        $pdf->centredText($y + 32, $line1, 9.5);
        $pdf->centredText($y + 44, $line2, 9.5);
        if ($i < count($layers) - 1) {
            $pdf->arrow($m + $w / 2, $y + $rowH, $m + $w / 2, $y + $rowH + 12, GREY);
        }
    }
    $pdf->y = $top + count($layers) * ($rowH + 12);
    $pdf->caption('Figure 1 - Layered system architecture (separation of concerns).');
}

/** Figure: UML use case diagram. */
function diagramUseCase(PdfBuilder $pdf): void
{
    $pdf->ensureSpace(475);
    $m = PdfBuilder::MARGIN;
    $top = $pdf->y + 8;
    $boxX = $m + 95;
    $boxW = PdfBuilder::PAGE_W - 2 * $m - 190;
    $boxH = 425;
    $pdf->rect($boxX, $top, $boxW, $boxH, [1, 1, 1], RED, 1.2);
    $pdf->centredTextAt($boxX + $boxW / 2, $top + 20,
        '7FC Restaurant Web Application', 11, true, RED);

    $customerCases = ['Browse menu / hover panel', 'View Today\'s Special',
        'Place order (3 types)', 'Auto table assignment',
        'Track order live', 'Write a review'];
    $staffCases = ['Log in (staff)', 'Kitchen Display stages', 'Menu Manager',
        'Confirm/cancel booking', 'Change table status', 'Moderate reviews'];
    $cx = $boxX + $boxW / 2;
    $ys = [];
    foreach ($customerCases as $i => $label) {
        $cy = $top + 62 + $i * 42;
        $ys['c' . $i] = $cy;
        $pdf->ellipse($cx - 76, $cy, 72, 17, [1.00, 0.97, 0.92], RED);
        $pdf->centredTextAt($cx - 76, $cy + 3.5, $label, 8.6);
    }
    foreach ($staffCases as $i => $label) {
        $cy = $top + 62 + $i * 42;
        $ys['s' . $i] = $cy;
        $pdf->ellipse($cx + 76, $cy, 72, 17, [0.94, 0.96, 0.99], [0.12, 0.16, 0.24]);
        $pdf->centredTextAt($cx + 76, $cy + 3.5, $label, 8.6);
    }
    // Validation is shared by checkout, reservation and login (<<include>>).
    $valY = $top + 62 + 6 * 42 + 14;
    $pdf->ellipse($cx, $valY, 100, 17, [0.95, 0.99, 0.95], [0.09, 0.40, 0.20]);
    $pdf->centredTextAt($cx, $valY + 3.5, 'Validate input (client + server)', 8.8);
    $pdf->line($cx - 76, $ys['c3'] + 17, $cx - 30, $valY - 14, GREY, 0.8, true);
    $pdf->line($cx - 76, $ys['c5'] + 17, $cx - 10, $valY - 16, GREY, 0.8, true);
    $pdf->centredTextAt($cx - 66, $valY - 26, '<<include>>', 7.5, false, GREY);

    $pdf->actor($m + 42, $top + 90, 'Customer');
    $pdf->actor(PdfBuilder::PAGE_W - $m - 42, $top + 90, 'Staff Member');
    foreach ($customerCases as $i => $label) {
        $pdf->line($m + 58, $top + 120, $cx - 148, $ys['c' . $i], GREY, 0.8);
    }
    foreach ($staffCases as $i => $label) {
        $pdf->line(PdfBuilder::PAGE_W - $m - 58, $top + 120, $cx + 148, $ys['s' . $i], GREY, 0.8);
    }
    $pdf->y = $top + $boxH;
    $pdf->caption('Figure 2 - UML use case diagram (Customer and Staff Member actors).');
}

/** One UML class box with name, attributes and operations compartments. */
function classBox(PdfBuilder $pdf, float $x, float $y, float $w, string $name,
                  array $attributes, array $operations): float
{
    $size = 8.6;
    $lineH = 12.5;
    $h = 22 + (count($attributes) + count($operations)) * $lineH + 16;
    $pdf->rect($x, $y, $w, $h, [1, 1, 1], [0.12, 0.16, 0.24], 1.1);
    $pdf->rect($x, $y, $w, 22, [0.12, 0.16, 0.24]);
    $pdf->centredTextAt($x + $w / 2, $y + 15, $name, 10.5, true, [1, 1, 1]);
    $ty = $y + 22 + 13;
    foreach ($attributes as $attr) {
        $pdf->text($x + 7, $ty, $attr, $size);
        $ty += $lineH;
    }
    $pdf->line($x, $ty - 9, $x + $w, $ty - 9, [0.12, 0.16, 0.24], 0.8);
    $ty += 3;
    foreach ($operations as $op) {
        $pdf->text($x + 7, $ty, $op, $size);
        $ty += $lineH;
    }
    return $h;
}

/** Figure: UML class diagram (domain classes mirroring the database). */
function diagramClass(PdfBuilder $pdf): void
{
    $pdf->ensureSpace(660);
    $m = PdfBuilder::MARGIN;
    $top = $pdf->y + 8;
    $colW = 152;
    $gap = (PdfBuilder::PAGE_W - 2 * $m - 3 * $colW) / 2;
    $x1 = $m;
    $x2 = $m + $colW + $gap;
    $x3 = $m + 2 * ($colW + $gap);

    classBox($pdf, $x1, $top, $colW, 'User (Staff)',
        ['- id: int', '- username: string', '- passwordHash: string', '- role: string'],
        ['+ login(): bool', '+ logout(): void']);
    classBox($pdf, $x2, $top, $colW, 'MenuItem',
        ['- id: int', '- name: string', '- category: string', '- price: decimal',
         '- story: string', '- ingredients: string', '- isSpecial: bool',
         '- available: bool', '- image: string'],
        ['+ create(): void', '+ update(): void', '+ toggleSoldOut(): void',
         '+ makeSpecial(): void']);
    classBox($pdf, $x3, $top, $colW, 'RestaurantTable',
        ['- id: int', '- name: string (T01-T08)', '- seats: int', '- zone: string',
         '- status: string'],
        ['+ changeStatus(s): void', '+ isAvailable(): bool']);

    $row2 = $top + 205;
    classBox($pdf, $x1, $row2, $colW, 'Order',
        ['- id: int', '- customerName: string', '- phone: string',
         '- orderType: string', '- deliveryFee: decimal',
         '- totalPrice: decimal', '- status: kitchen stage',
         '- chairs: int', '- assignedTables: string'],
        ['+ place(): int', '+ advanceStage(): void', '+ cancel(): void']);
    classBox($pdf, $x2, $row2, $colW, 'OrderItem',
        ['- id: int', '- quantity: int', '- unitPrice: decimal'],
        ['+ lineTotal(): decimal']);
    classBox($pdf, $x3, $row2, $colW, 'Reservation',
        ['- id: int', '- customerName: string', '- phone: string', '- date: date',
         '- time: string', '- guests: int', '- status: string'],
        ['+ book(): int', '+ confirm(): void', '+ cancel(): void']);

    // Associations with multiplicities.
    $pdf->line($x1 + $colW, $row2 + 40, $x2, $row2 + 40, GREY, 1.0);
    $pdf->text($x1 + $colW + 3, $row2 + 34, '1', 9, true);
    $pdf->text($x2 - 26, $row2 + 34, '1..*', 9, true);
    // OrderItem -> MenuItem (vertical, same column).
    $pdf->line($x2 + 76, $row2, $x2 + 76, $top + 163, GREY, 1.0);
    $pdf->text($x2 + 81, $row2 - 6, '*', 9, true);
    $pdf->text($x2 + 81, $top + 177, '1', 9, true);
    // Reservation -> RestaurantTable (vertical, same column).
    $pdf->line($x3 + 110, $row2, $x3 + 110, $top + 150, GREY, 1.0);
    $pdf->text($x3 + 115, $row2 - 6, '*', 9, true);
    $pdf->text($x3 + 115, $top + 164, '1', 9, true);
    // Order -> RestaurantTable (optional): orthogonal route between the rows.
    $midY = $row2 - 22;
    $pdf->line($x1 + 40, $row2, $x1 + 40, $midY, GREY, 0.9);
    $pdf->line($x1 + 40, $midY, $x3 + 30, $midY, GREY, 0.9);
    $pdf->line($x3 + 30, $midY, $x3 + 30, $top + 150, GREY, 0.9);
    $pdf->text($x1 + 45, $row2 - 6, '*', 9, true);
    $pdf->text($x3 + 35, $top + 164, '1', 9, true);
    $pdf->centredTextAt($x2 + $colW / 2, $midY - 6,
        'Order optionally seated at a RestaurantTable', 8.6, false, GREY);

    $row3 = $row2 + 205;
    classBox($pdf, $x1, $row3, $colW, 'CustomerAddress',
        ['- id: int', '- customerName: string', '- phone: string',
         '- label: string', '- area: string (zone)', '- street / building',
         '- isDefault: bool'],
        ['+ save(): int', '+ listByPhone(): array', '+ delete(): void']);
    classBox($pdf, $x2, $row3, $colW, 'Review',
        ['- id: int', '- customerName: string', '- stars: int (0-5)',
         '- comment: string', '- createdAt: datetime'],
        ['+ submit(): int', '+ delete(): void']);
    $pdf->centredTextAt($x3 + $colW / 2, $row3 + 60,
        'Order * -> 1 CustomerAddress (delivery)', 8.6, false, GREY);
    $pdf->centredTextAt($x3 + $colW / 2, $row3 + 78,
        'Staff moderates Review', 8.6, false, GREY);

    $pdf->y = $row3 + 175;
    $pdf->caption('Figure 3 - UML class diagram (domain classes; persisted as database tables).');
}

/** Figure: UML sequence diagram for placing an order. */
function diagramSequence(PdfBuilder $pdf): void
{
    $pdf->ensureSpace(460);
    $m = PdfBuilder::MARGIN;
    $top = $pdf->y + 8;
    $actors = ['Customer', 'Browser (JS)', 'PHP API', 'Database'];
    $xs = [];
    $spacing = (PdfBuilder::PAGE_W - 2 * $m) / 4;
    foreach ($actors as $i => $name) {
        $cx = $m + $spacing * $i + $spacing / 2;
        $xs[] = $cx;
        $pdf->rect($cx - 52, $top, 104, 26, [0.12, 0.16, 0.24]);
        $pdf->centredTextAt($cx, $top + 17, $name, 9.5, true, [1, 1, 1]);
    }
    $lifeTop = $top + 26;
    $lifeBottom = $top + 400;
    foreach ($xs as $cx) {
        $pdf->line($cx, $lifeTop, $cx, $lifeBottom, GREY, 0.9, true);
    }
    $messages = [
        [0, 1, '1. Submit checkout'],
        [1, 1, '2. Validate in JS (regex)'],
        [1, 2, '3. POST api/orders.php (JSON)'],
        [2, 2, '4. Validate in PHP (regex)'],
        [2, 3, '5. SELECT prices (prepared)'],
        [3, 2, '6. Menu prices'],
        [2, 2, '7. Compute total; assign table (dine-in)'],
        [2, 3, '8. INSERT order + items + reservation'],
        [3, 2, '9. New order id'],
        [2, 1, '10. 201 JSON {order_id, total, table}'],
        [1, 0, '11. Confirmation: track / rate actions'],
    ];
    $y = $lifeTop + 26;
    foreach ($messages as [$from, $to, $label]) {
        if ($from === $to) {
            $x = $xs[$from];
            $pdf->line($x, $y, $x + 34, $y, INK, 1.0);
            $pdf->line($x + 34, $y, $x + 34, $y + 12, INK, 1.0);
            $pdf->arrow($x + 34, $y + 12, $x, $y + 12, INK);
            $pdf->text($x + 40, $y + 10, $label, 8.8);
            $y += 30;
        } else {
            $pdf->arrow($xs[$from], $y, $xs[$to], $y, INK);
            $labelX = min($xs[$from], $xs[$to]) + 6;
            $pdf->text($labelX, $y - 5, $label, 8.8);
            $y += 32;
        }
    }
    $pdf->y = $lifeBottom + 4;
    $pdf->caption('Figure 4 - UML sequence diagram: placing an order (checkout).');
}

/** Figure: entity-relationship diagram. */
function diagramErd(PdfBuilder $pdf): void
{
    $pdf->ensureSpace(620);
    $m = PdfBuilder::MARGIN;
    $top = $pdf->y + 8;
    $colW = 152;
    $gap = (PdfBuilder::PAGE_W - 2 * $m - 3 * $colW) / 2;
    $x1 = $m;
    $x2 = $m + $colW + $gap;
    $x3 = $m + 2 * ($colW + $gap);

    $entity = static function (float $x, float $y, string $name, array $fields)
        use ($pdf, $colW): float {
        $h = 22 + count($fields) * 13 + 8;
        $pdf->rect($x, $y, $colW, $h, [1, 1, 1], RED, 1.1);
        $pdf->rect($x, $y, $colW, 22, RED);
        $pdf->centredTextAt($x + $colW / 2, $y + 15, $name, 10.5, true, [1, 1, 1]);
        $ty = $y + 36;
        foreach ($fields as $field) {
            $pdf->text($x + 7, $ty, $field, 8.6);
            $ty += 13;
        }
        return $h;
    };

    $entity($x1, $top, 'users', ['PK id', 'username (unique)', 'password_hash', 'role']);
    $entity($x2, $top, 'menu_items', ['PK id', 'name', 'category', 'price',
        'description', 'story / ingredients', 'is_spicy / is_popular',
        'is_special / available', 'image']);
    $entity($x3, $top, 'restaurant_tables', ['PK id', 'name (T01-T08, unique)',
        'seats', 'zone', 'status']);

    $row2 = $top + 165;
    $entity($x1, $row2, 'orders', ['PK id', 'customer_name', 'phone',
        'FK table_id (+ second)', 'order_type', 'delivery_fee',
        'FK address_id (nullable)', 'delivery address snapshot',
        'chairs / reservation', 'assigned_tables label',
        'notes', 'total_price', 'status (kitchen stage)', 'created_at']);
    $entity($x2, $row2, 'order_items', ['PK id', 'FK order_id', 'FK menu_item_id',
        'quantity', 'unit_price']);
    $entity($x3, $row2, 'reservations', ['PK id', 'customer_name', 'phone',
        'FK table_id', 'reservation_date', 'reservation_time', 'guests', 'status']);

    $row3 = $row2 + 230;
    $entity($x1, $row3, 'customer_addresses', ['PK id', 'customer_name', 'phone',
        'label (Home/Work/Other)', 'area (delivery zone)', 'street', 'building',
        'floor / apartment', 'landmark', 'is_default']);
    $entity($x2, $row3, 'reviews', ['PK id', 'customer_name', 'stars (0-5)',
        'comment', 'created_at']);
    // customer_addresses -> orders (optional, delivery): vertical route.
    $pdf->line($x1 + 125, $row3, $x1 + 125, $row2 + 203, GREY, 0.9);
    $pdf->text($x1 + 130, $row3 - 6, '1', 9, true);
    $pdf->text($x1 + 130, $row2 + 220, 'N', 9, true);
    $pdf->centredTextAt($x3 + $colW / 2, $row3 + 50,
        'orders.address_id ->', 8.6, false, GREY);
    $pdf->centredTextAt($x3 + $colW / 2, $row3 + 66,
        'customer_addresses.id', 8.6, false, GREY);
    $pdf->centredTextAt($x3 + $colW / 2, $row3 + 82,
        '(optional, delivery)', 8.6, false, GREY);

    // Relationships (crow's-foot style labels: 1 and N).
    $pdf->line($x1 + $colW, $row2 + 45, $x2, $row2 + 45, GREY, 1.0);
    $pdf->text($x1 + $colW + 3, $row2 + 39, '1', 9, true);
    $pdf->text($x2 - 13, $row2 + 39, 'N', 9, true);
    $pdf->line($x2 + 70, $row2, $x2 + 70, $top + 147, GREY, 1.0);
    $pdf->text($x2 + 75, $row2 - 6, 'N', 9, true);
    $pdf->text($x2 + 75, $top + 161, '1', 9, true);
    $pdf->line($x3 + $colW / 2, $row2, $x3 + $colW / 2, $top + 96, GREY, 1.0);
    $pdf->text($x3 + $colW / 2 + 5, $row2 - 6, 'N', 9, true);
    $pdf->text($x3 + $colW / 2 + 5, $top + 110, '1', 9, true);
    // orders -> restaurant_tables (optional): orthogonal route between rows.
    $midY = $row2 - 22;
    $pdf->line($x1 + 40, $row2, $x1 + 40, $midY, GREY, 0.9);
    $pdf->line($x1 + 40, $midY, $x3 + 30, $midY, GREY, 0.9);
    $pdf->line($x3 + 30, $midY, $x3 + 30, $top + 96, GREY, 0.9);
    $pdf->text($x1 + 45, $row2 - 6, 'N', 9, true);
    $pdf->text($x3 + 35, $top + 110, '1', 9, true);
    $pdf->centredTextAt($x2 + $colW / 2, $midY - 6,
        'orders.table_id -> restaurant_tables.id (optional)', 8.6, false, GREY);

    $pdf->y = $row3 + 180;
    $pdf->caption('Figure 5 - Entity-relationship diagram (PK = primary key, FK = foreign key).');
}

/** All numbered documentation sections, in academic order. */
function buildSections(PdfBuilder $pdf): void
{
    $pdf->newPage();

    /* 1. Introduction ------------------------------------------------------- */
    $pdf->heading('s1', '1. Introduction');
    $pdf->para('7FC (7alteta Fried Chicken) is a web application for a fried-chicken '
        . 'restaurant, developed for the Network and Web Programming course (CNC111) at '
        . 'E-JUST University. The system replaces phone-only ordering and paper table '
        . 'bookings with a single website that serves two kinds of users: customers, who '
        . 'browse the photo menu (hovering a dish reveals its story and ingredients), '
        . 'place delivery, dine-in or pickup orders through step-by-step checkout '
        . 'pages (with saved delivery addresses, automatic table assignment and a '
        . 'live order tracker), and leave 0-5 star reviews; and staff members, who '
        . 'log in through the "Staff Member?" entry to run the Kitchen Display '
        . 'board, the Menu Manager, reservations, tables and review moderation. '
        . 'The transparent 7alteta logo (no white ring) appears in the header, hero '
        . 'and footer and as the browser-tab favicon, every dish has its own '
        . 'distinct food photograph, and a dark/light mode toggle themes every page.');
    $pdf->para('The project was built with the exact technologies required by the course: '
        . 'well-formed XHTML for content, an external CSS stylesheet for presentation, '
        . 'separate modular JavaScript files for behaviour, client-side and server-side '
        . 'validation with regular expressions, AJAX data interchange in both JSON and '
        . 'XML, PHP on the server side, and a MySQL database of related tables accessed '
        . 'through PDO prepared statements. This document describes the requirements, '
        . 'design (including UML diagrams), database, validation and AJAX design, '
        . 'interface, and the automated testing that verifies the implementation.');

    /* 2. Stakeholders ------------------------------------------------------- */
    $pdf->heading('s2', '2. Stakeholders');
    $pdf->table(['Stakeholder', 'Interest in the system'], [
        ['Customers', 'Browse the photo menu (hover for story/ingredients) and Today\'s Special, order for delivery, dine-in or pickup, save delivery addresses, get a table auto-assigned, track the order live, leave 0-5 star reviews, and receive clear confirmations and validation messages.'],
        ['Delivery drivers', 'See exactly where each delivery order goes (area, street, building, floor, apartment, landmark, phone) and when it is ready to leave.'],
        ['Restaurant staff (cashiers, kitchen, floor staff)', 'See new orders on the Kitchen Display board and advance them through the kitchen stages, confirm or cancel bookings, keep menu prices/availability/special and table status up to date, and moderate reviews.'],
        ['Restaurant manager / owner', 'Accurate revenue and order statistics, a menu that can be changed without editing code, and data that cannot be tampered with from the browser.'],
        ['Course teaching team (CNC111)', 'A project that demonstrably applies XHTML, CSS, JavaScript, validation, AJAX (JSON/XML), PHP and a database, with organised code and documentation for the lab discussion.'],
        ['Development team', 'Maintainable, well-organised code: separated content/presentation/behaviour, grouped folders, commented files and automated tests.'],
    ], [0.32, 0.68]);

    /* 3. Functional requirements -------------------------------------------- */
    $pdf->heading('s3', '3. Functional Requirements');
    $pdf->table(['ID', 'Requirement'], [
        ['FR1', 'Welcome screen and top nav (white in light mode, charcoal-maroon in dark mode) (Menu, Reviews, Track Order, Cart count, distinct "Staff Member?" entry) lead to hash-routed pages (#menu, #reviews, #track, ...) so Back/refresh behave sensibly; hero actions: Explore Menu & Order, See Guest Reviews, Project Docs & UML.'],
        ['FR2', 'Menu filterable by category (Fried Chicken, Burgers, Sides, Drinks) and searchable; hovering/focusing a dish enlarges its photo and floods out a 250px panel with its story, "Made from: ingredients" and "Click to add to cart" (alternating direction; static panel on touch/small screens). Clicking the card or its Add button adds it; sold-out dishes show SOLD OUT and cannot be added.'],
        ['FR3', 'Today\'s Special (staff-chosen, exactly one) with photo/story/ingredients/price and an Add Special button, loaded as XML.'],
        ['FR4', 'Cart drawer with an Amazon-style stepper (minus becomes delete at quantity 1), toast notifications, subtotal and Proceed to Checkout.'],
        ['FR5', 'Checkout in steps: Choose Order Type (summary + Delivery/Dine-In/Pickup choice cards), then the chosen page, then a confirmation page (success badge, order ID/type/customer/total, address or reservation + assigned table, Track Order Live / Rate Your Experience / Order More). Totals and fees computed server-side.'],
        ['FR5a', 'Delivery zones/fees: Borg El Arab EGP 20, New Borg El Arab 25, King Mariout 35, Amreya 40, Agami 50, Alexandria (city) 60; fee looked up server-side, never trusted from the browser.'],
        ['FR5b', 'Saved delivery addresses (label, area, street, building, floor, apartment, landmark) against the phone; at checkout they are listed beside the form, clicking one auto-fills it (default pre-selected); customers can delete their own.'],
        ['FR6', 'Dine-in checkout asks reservation name, chairs, date and time, shows a live preview of the auto-assigned table (server AJAX) and the floor plan T01-T08 highlighting it. The server assigns the best-fit smallest free table, combines two tables for large groups, and answers Host Waitlist when nothing fits - respecting reservations/orders and table status, no silent double-booking; final assignment re-checked at order creation.'],
        ['FR7', 'Customers can also reserve a specific table for a date, time and guest count; double-booking, over-capacity and past-date reservations are rejected.'],
        ['FR8', 'Staff log in via "Staff Member?" with username and password (hashed, session-based, no PIN) before any staff function.'],
        ['FR9', 'Dashboard statistics: revenue, total/new/active orders, reservations, menu items, table occupancy, active delivery orders and review average/count.'],
        ['FR10', 'Kitchen Display board: live tickets with items, type and table/address, one "Mark as <next stage>" button per ticket through New -> Frying -> Packing -> Ready -> Served (delivery: Ready -> Out for Delivery -> Served), or cancel before Ready; illegal transitions rejected (409).'],
        ['FR11', 'Staff can confirm or cancel reservations; cancelling frees the table and its time slot.'],
        ['FR12', 'Menu Manager: inline price editing, Available/Sold Out toggle, Make Special toggle (exactly one special), add/edit/delete with name, category, price, photo, description, story and ingredients (items in past orders hidden, not deleted).'],
        ['FR13', 'Staff can change table status, reflected immediately on the customer floor plan and in auto assignment.'],
        ['FR14', 'Guest reviews with star rendering and average rating; submit with a 0-5 star picker (0 allowed), name and optional comment; seeded Ahmed H. (5) and Salma M. (4).'],
        ['FR15', 'Live Order Tracker by order ID + phone (or from confirmation), kitchen-stage progress refreshed every 5 seconds without reload; wrong phone rejected.'],
        ['FR16', 'In-app Project Docs & UML page summarising architecture, UML/ERD and requirements coverage, linking to this PDF.'],
        ['FR17', 'Staff can delete a guest review for moderation (authenticated).'],
    ], [0.10, 0.90]);

    /* 4. Non-functional requirements ---------------------------------------- */
    $pdf->heading('s4', '4. Non-Functional Requirements');
    $pdf->table(['ID', 'Category', 'Requirement and how it is met'], [
        ['NFR1', 'Usability', 'Friendly inline validation messages under each field; toast confirmations; hash-routed pages with cart drawer and step-by-step checkout; labelled controls, visible focus states, keyboard-reachable hover panels.'],
        ['NFR2', 'Responsiveness + theming', 'Dark/light mode via CSS variables and a persisted header toggle (OS-preference default, applied before first render by js/theme.js). Fluid grids plus CSS media queries; flood panels become static blocks on touch/narrow screens, no horizontal scroll, reduced-motion support; adapts desktop to mobile.'],
        ['NFR3', 'Cross-browser', 'Standard XHTML/CSS/JavaScript with no framework or CDN dependency, so the site works offline and in any modern browser.'],
        ['NFR4', 'Security', 'PDO prepared statements (SQL injection), htmlspecialchars/escapeHtml output encoding (XSS), password_hash/password_verify, hardened session cookies, server-side re-validation and server-side price calculation. Known limitation: saved addresses are keyed by phone without a customer account (coursework scope); production would add customer accounts.'],
        ['NFR5', 'Reliability', 'Order + line items inserted in one database transaction; idempotent schema creation/seeding; JSON error responses with correct HTTP status codes.'],
        ['NFR6', 'Maintainability', 'Separation of concerns (XHTML/CSS/JS), folders grouped by responsibility, commented and consistently named files, shared validation rules mirrored on client and server.'],
        ['NFR7', 'Portability', 'Runs on XAMPP (Apache + MySQL) as documented for the course; a double-click portable package (bundled Windows PHP runtime, SQLite data travelling with the folder) runs it on any lab PC and on a phone over the same Wi-Fi. Staff login for the demo: admin / 7fc-admin-2026 (hashed in the database).'],
        ['NFR8', 'Performance', 'AJAX updates only the needed part of the page; small JSON/XML payloads; indexed primary/foreign keys.'],
    ], [0.10, 0.20, 0.70]);

    /* 5. System architecture -------------------------------------------------- */
    $pdf->heading('s5', '5. System Architecture');
    $pdf->para('The application follows a layered architecture with a strict separation '
        . 'of concerns. index.html contains only XHTML content; css/style.css contains '
        . 'all presentation; js/theme.js (dark/light), js/validation.js and js/app.js contain all behaviour. The '
        . 'browser communicates with PHP endpoints under api/ using AJAX: JSON for the '
        . 'menu, table preview, orders, tracker, reviews, addresses, reservations and '
        . 'staff actions, and XML for Today\'s Special. Pages switch SPA-style with '
        . 'hash routing in js/app.js. PHP endpoints share configuration, database access, validation and '
        . 'helpers from includes/, and persist data in MySQL (primary, for XAMPP) with '
        . 'an automatic SQLite fallback using identical tables.');
    diagramArchitecture($pdf);
    $pdf->para('Project organisation (grouped by responsibility, as delivered): '
        . 'index.html at the root; images/ for logo, favicons, hero and dish photos; '
        . 'css/ for stylesheets; js/ for behaviour and validation; includes/ for '
        . 'shared PHP code (delivery.php zone fees, tables.php auto table assignment); '
        . 'api/ (with api/staff/) for AJAX endpoints; database/ for the MySQL schema; '
        . 'docs/ for this documentation; '
        . 'tests/ for the automated test script; README.md explains every folder and '
        . 'file and maps each rubric item to where it is satisfied.');

    /* 6. UML diagrams --------------------------------------------------------- */
    $pdf->heading('s6', '6. UML Diagrams');
    $pdf->para('Three UML views describe the system: the use case diagram (what each '
        . 'actor can do), the class diagram (the domain model that becomes the '
        . 'database tables), and a sequence diagram for the most important flow, '
        . 'placing an order.');

    $pdf->heading('s61', '6.1 Use Case Diagram', 2);
    diagramUseCase($pdf);
    $pdf->para('The Customer actor browses the menu with its hover flood panel, views '
        . 'Today\'s Special, places delivery/dine-in/pickup orders, receives an '
        . 'auto-assigned table, tracks the order live and writes reviews. The Staff '
        . 'Member actor logs in, runs the Kitchen Display stages and Menu Manager, '
        . 'confirms or cancels bookings, changes table status and moderates '
        . 'reviews. Checkout, reservation, review and login all include input '
        . 'validation, which runs on both the client and the server.');

    $pdf->heading('s62', '6.2 Class Diagram', 2);
    diagramClass($pdf);
    $pdf->para('The domain classes map directly to database tables. An Order has one '
        . 'or more OrderItems; each OrderItem refers to exactly one MenuItem and '
        . 'stores a unit-price snapshot. A Reservation refers to exactly one '
        . 'RestaurantTable; an Order may optionally be seated at a table (dine-in, '
        . 'with a second table combined for large groups) or refer to a '
        . 'CustomerAddress (delivery, with an address snapshot on the order). '
        . 'MenuItem carries the hover story/ingredients and the isSpecial flag; '
        . 'Review holds 0-5 star guest feedback; User represents staff accounts '
        . 'with hashed passwords.');

    $pdf->heading('s63', '6.3 Sequence Diagram - Placing an Order', 2);
    diagramSequence($pdf);
    $pdf->para('Checkout shows the full stack working together: JavaScript validates '
        . 'the form (including any delivery address) with regular expressions, sends '
        . 'JSON to api/orders.php, PHP re-validates server-side, reads authoritative '
        . 'prices from the database with prepared statements, computes the subtotal '
        . 'and delivery fee itself, re-checks auto table assignment for dine-in, '
        . 'inserts the order, its line items and any reservation rows in one '
        . 'transaction, and returns 201 JSON for the confirmation page with its '
        . 'Track Order Live and Rate Your Experience actions.');

    /* 7. Database design ------------------------------------------------------ */
    $pdf->heading('s7', '7. Database Design (ERD and Schema)');
    $pdf->para('The MySQL database 7fc_restaurant (database/schema.sql, importable '
        . 'through phpMyAdmin) contains eight normalised, related tables. Existing '
        . 'databases are migrated in place by includes/db.php (delivery, address, '
        . 'photo, story and reviews columns/tables added, Chicken category renamed '
        . 'to Fried Chicken, old statuses renamed to kitchen stages), so updating '
        . 'never requires '
        . 're-importing or losing orders. Foreign keys '
        . 'enforce the relationships shown in the ERD; order_items is a separate table '
        . '(not a JSON blob) so order history stays queryable and price snapshots are '
        . 'preserved. The same schema is created automatically in SQLite when MySQL '
        . 'is unavailable, so the application runs anywhere.');
    diagramErd($pdf);
    $pdf->table(['Table', 'Fields (type, key)', 'Purpose'], [
        ['users', 'id INT PK; username VARCHAR(50) UNIQUE; password_hash VARCHAR(255); role VARCHAR(20); created_at DATETIME', 'Staff accounts; passwords hashed with password_hash.'],
        ['menu_items', 'id INT PK; name VARCHAR(100); category VARCHAR(30); price DECIMAL(10,2); description, story, ingredients TEXT; is_spicy, is_popular, is_special, available, hidden TINYINT; image VARCHAR(255)', 'Fried Chicken/Burgers/Sides/Drinks; EGP prices, hover story/ingredients, one is_special, sold-out + hidden flags, photo. 21 seeded.'],
        ['customer_addresses', 'id INT PK; customer_name VARCHAR(60); phone VARCHAR(20); label VARCHAR(20); area VARCHAR(60); street VARCHAR(120); building VARCHAR(30); floor, apartment VARCHAR(10) NULL; landmark VARCHAR(120) NULL; notes TEXT; is_default TINYINT; created_at DATETIME', 'Saved delivery addresses keyed by phone; area is a delivery zone (fees in includes/delivery.php).'],
        ['restaurant_tables', 'id INT PK; name VARCHAR(10) UNIQUE (T01-T08); seats INT; zone VARCHAR(30); status VARCHAR(20)', 'Floor-plan tables with seat counts, zones and available/reserved/occupied status.'],
        ['orders', 'id INT PK; customer_name VARCHAR(60); phone VARCHAR(20); table_id, second_table_id INT FK NULL; notes TEXT; total_price DECIMAL(10,2); status VARCHAR(20) kitchen stage; created_at DATETIME; order_type VARCHAR(20); delivery_fee DECIMAL(10,2); address_id INT FK NULL; address snapshot; chairs INT; reservation_date DATE; reservation_time VARCHAR(5); assigned_tables VARCHAR(60)', 'One row per checkout; total = subtotal + server fee; dine-in chairs/date/time + assigned table(s).'],
        ['order_items', 'id INT PK; order_id INT FK; menu_item_id INT FK; quantity INT; unit_price DECIMAL(10,2)', 'Normalised order lines with quantity and unit-price snapshot.'],
        ['reservations', 'id INT PK; customer_name VARCHAR(60); phone VARCHAR(20); table_id INT FK; reservation_date DATE; reservation_time VARCHAR(5); guests INT; status VARCHAR(20); created_at DATETIME', 'Table bookings incl. auto-assigned dine-in tables; double-booking prevented server-side.'],
        ['reviews', 'id INT PK; customer_name VARCHAR(60); stars INT; comment TEXT; created_at DATETIME', 'Guest reviews, stars 0-5; seeded Ahmed H. (5), Salma M. (4); staff delete.'],
    ], [0.20, 0.52, 0.28], 9);

    /* 8. Validation design ---------------------------------------------------- */
    $pdf->heading('s8', '8. Validation Design');
    $pdf->para('Every user input is validated twice with the same regular-expression '
        . 'rules: first in the browser (js/validation.js) for immediate, friendly '
        . 'feedback under each field, and again on the server '
        . '(includes/validation.php) because client-side checks can be bypassed. '
        . 'Server failures return HTTP 422 with a JSON object of per-field messages, '
        . 'which the JavaScript displays in the same places.');
    $pdf->table(['Field', 'Regular expression / rule', 'Friendly message (example)'], [
        ['Full name', "/^[\\p{L}][\\p{L} .'-]{1,59}$/u", 'Please enter a valid name (letters only, 2-60 characters).'],
        ['Egyptian mobile', '/^(?:\\+20|0)?1[0125][0-9]{8}$/', 'Please enter a valid Egyptian mobile number, e.g. 01012345678.'],
        ['Reservation date', '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/ + real date + not in the past', 'The reservation date cannot be in the past.'],
        ['Reservation time', '/^([01][0-9]|2[0-3]):[0-5][0-9]$/ + 10:00-23:30', 'Reservations are taken between 10:00 and 23:30.'],
        ['Guests', '/^[0-9]+$/ + 1 <= guests <= table seats', 'This table seats N guest(s); please choose a larger table.'],
        ['Menu price', '/^[0-9]+(\\.[0-9]{1,2})?$/ + greater than zero', 'Please enter a price greater than zero, e.g. 145 or 145.50.'],
        ['Quantity', '/^[0-9]+$/ + 1-20', 'Quantity must be between 1 and 20 per item.'],
        ['Category', 'One of Fried Chicken, Burgers, Sides, Drinks', 'Category must be one of: Fried Chicken, Burgers, Sides, Drinks.'],
        ['Order type', 'One of dine_in, pickup, delivery', 'Please choose dine-in, pickup or delivery.'],
        ['Delivery area', 'One of the six served zones (fees server-side)', 'Please choose a delivery area we serve: Borg El Arab, ...'],
        ['Street', "/^[\\p{L}0-9][\\p{L}0-9 .,'\\/-]{2,99}$/u", 'Please enter your street name (3-100 characters).'],
        ['Building', '/^[A-Za-z0-9][A-Za-z0-9 \\/-]{0,19}$/', 'Please enter your building number or name.'],
        ['Floor / apartment', 'Optional; /^[0-9]{1,3}[A-Za-z]?$/ when given', 'Please enter the floor as a number, e.g. 3.'],
        ['Address label', 'Home, Work or Other', 'Address label must be Home, Work or Other.'],
        ['Landmark', 'Optional, max 100 characters', 'Landmark must be 100 characters or fewer.'],
        ['Order / delivery notes', 'Optional, max 300 characters', 'Notes must be 300 characters or fewer.'],
        ['Dish name / description', 'Name 2-100 chars; description max 300', 'Please enter an item name (2-100 characters).'],
        ['Menu image', 'Empty or images/menu/<slug>.jpg', 'Image must be a file in images/menu/, e.g. images/menu/classic-crunch-burger.jpg.'],
        ['Chairs', '/^[0-9]+$/ + 1-16', 'Number of chairs must be between 1 and 16.'],
        ['Review stars', 'Whole number 0-5 (0 allowed)', 'Please choose a rating from 0 to 5 stars.'],
        ['Review comment', 'Optional, max 500 characters', 'Your comment must be 500 characters or fewer.'],
        ['Dish story', '10-400 characters', 'Please enter a brief story for the dish (10-400 characters).'],
        ['Ingredients', '3-300 characters', 'Please list the ingredients (3-300 characters).'],
        ['Waitlist', 'No free table seats the group at that date + time (409)', 'Host Waitlist - no free table can seat N guest(s) at that time.'],
    ], [0.20, 0.45, 0.35], 9);

    /* 9. AJAX design ---------------------------------------------------------- */
    $pdf->heading('s9', '9. AJAX Design: JSON and XML');
    $pdf->para('The page never reloads after the first load. JavaScript fetch() calls '
        . 'exchange JSON with the PHP endpoints (serialised with JSON.stringify, '
        . 'parsed with response.json()), while Today\'s Special is delivered as an XML '
        . 'document from api/special.php and parsed with DOMParser - demonstrating '
        . 'both data-interchange formats required by the course. Errors are JSON '
        . 'objects {error, errors} with meaningful HTTP status codes: 201 created, '
        . '401 unauthenticated, 404 not found, 409 conflict, 422 validation failed.');
    $pdf->table(['Method & endpoint', 'Format', 'Purpose'], [
        ['GET api/menu.php?category=&search=', 'JSON', 'Menu incl. sold-out, story, ingredients; filtered/searched.'],
        ['GET api/special.php', 'XML', 'Today\'s Special (staff-flagged, story/ingredients), DOMParser.'],
        ['GET api/table-preview.php', 'JSON', 'Auto-assigned table preview (best-fit/combined/waitlist).'],
        ['GET api/track.php?id=&phone=', 'JSON', 'Live order status + stage list; wrong phone 404.'],
        ['GET/POST api/reviews.php', 'JSON', 'Reviews + average; submit 0-5 star review.'],
        ['GET api/tables.php', 'JSON', 'Floor-plan tables T01-T08 with seats, zone, status.'],
        ['POST api/orders.php', 'JSON', 'Checkout (delivery/dine-in/pickup): validates, prices + fee server-side, auto-assigns table(s), returns 201.'],
        ['GET api/addresses.php?phone=', 'JSON', 'Saved addresses for that phone, plus delivery zones and fees.'],
        ['POST api/addresses.php', 'JSON', 'Save a delivery address (validated; optional default).'],
        ['DELETE api/addresses.php', 'JSON', 'Delete a saved address; owning phone required.'],
        ['GET api/orders.php', 'JSON', 'Staff only: Kitchen Display tickets with items/type/table/stage.'],
        ['POST api/reservations.php', 'JSON', 'Reserve a table with capacity/past-date/double-booking checks.'],
        ['GET api/reservations.php', 'JSON', 'Staff only: all reservations.'],
        ['POST api/login.php / api/logout.php', 'JSON', 'Staff session login (password_verify) and logout.'],
        ['GET api/me.php', 'JSON', 'Current staff session state (restore after refresh).'],
        ['GET api/staff/dashboard.php', 'JSON', 'Staff only: revenue and operational statistics.'],
        ['POST api/staff/order-status.php', 'JSON', 'Staff only: kitchen stages New->Frying->Packing->Ready->(Out for Delivery)->Served (409 illegal).'],
        ['POST api/staff/reservation-status.php', 'JSON', 'Staff only: confirm/cancel reservations, floor plan kept in sync.'],
        ['GET/POST/PUT/DELETE api/staff/menu.php', 'JSON', 'Staff only: menu management incl. story/ingredients.'],
        ['POST api/staff/menu-toggle.php', 'JSON', 'Staff only: Available / Sold Out toggle.'],
        ['POST api/staff/menu-special.php', 'JSON', 'Staff only: Make Special (exactly one; XML reflects it).'],
        ['POST api/staff/menu-price.php', 'JSON', 'Staff only: inline price editing.'],
        ['DELETE api/staff/reviews.php', 'JSON', 'Staff only: delete a review (moderation).'],
        ['POST api/staff/table-status.php', 'JSON', 'Staff only: change table status (floor-plan colour).'],
    ], [0.42, 0.10, 0.48], 9);

    /* 10. Interface design ---------------------------------------------------- */
    $pdf->heading('s10', '10. Interface Design');
    $pdf->para('The interface offers dark and light modes (CSS variables; header '
        . 'toggle persisted in localStorage, OS-preference default, applied before '
        . 'first render by js/theme.js): light is clean white/red/gold, dark is deep '
        . 'charcoal-maroon with warm cream text; both themes were screenshot-checked '
        . 'page by page for readable contrast. The header shows the logo plus one '
        . 'name (7alteta Fried Chicken, no abbreviation badge). Food photography is '
        . 'local (images/, works offline) with a distinct photo per dish. The '
        . 'transparent logo (no white sticker ring) is the browser-tab favicon '
        . '(favicon.ico + PNG sizes + apple-touch-icon, cache-busted) and appears '
        . 'in the header, hero and footer. Layout uses responsive CSS grids '
        . 'with no horizontal scroll: the two-column menu keeps flood panels inside '
        . 'the viewport and stacks with static story panels on narrow screens; the '
        . 'cart is a full-height drawer. The stylesheet demonstrably uses element, '
        . 'class, id, descendant, child, adjacent-sibling and attribute selectors, '
        . ':hover/:focus-within flood reveal, media queries and reduced-motion '
        . 'support.');
    $pdf->bullet('Welcome page: sticky header (logo + name, Menu, Reviews, Track Order, Cart count, dark/light toggle, "Staff Member?"), photo hero with transparent logo, "FRESH - CRISPY - MADE TO ORDER", Explore Menu & Order / See Guest Reviews / Project Docs & UML actions, Customer/Staff entry cards, feature cards.');
    $pdf->bullet('Menu page: Today\'s Special banner (Add Special), category pills and search, two-column photo cards whose 250px flood panel (story, ingredients, "Click to add to cart") alternates direction on hover/focus, SOLD OUT badges, name/price/Add row; static panels on small screens.');
    $pdf->bullet('Cart drawer with Amazon-style stepper (trash at quantity 1) and Proceed to Checkout; checkout steps with big choice cards, saved-address list beside the delivery form, floor plan + live auto-assigned-table preview for dine-in, confirmation page with success badge.');
    $pdf->bullet('Reviews page with 0-5 star picker, average and review cards; Live Order Tracker with stage progress pills; Project Docs & UML page.');
    $pdf->bullet('Staff portal: statistic cards and tabs for Kitchen Board ("Mark as <next stage>" tickets), Menu Manager (inline price, Available/Sold Out, Make Special, add/edit form), Reservations, Tables and Reviews.');
    $pdf->bullet('Feedback everywhere: inline field errors, form result lines, and toast confirmations for every successful action.');

    /* 11. Testing ------------------------------------------------------------- */
    $pdf->heading('s11', '11. Testing');
    $pdf->para('Testing is automated and repeatable: tests/run_tests.sh starts the '
        . 'application on a throwaway database and runs 64 checks (TC1-TC32) against '
        . 'the real HTTP endpoints, including parsing the rendered home page as XML '
        . 'to prove XHTML well-formedness. The JavaScript was additionally '
        . 'syntax-checked with Node.js (node --check), and every PHP file passes '
        . 'php -l. Latest run: 64 passed, 0 failed (PHP 8.3, SQLite fallback with '
        . 'identical tables; the same code paths serve MySQL through PDO).');
    $pdf->table(['ID', 'Test case', 'Expected result', 'Actual'], [
        ['TC1', 'Home page markup and separation of concerns', '200; well-formed XHTML 1.0 Strict (XML parse); external CSS/JS linked; no inline style/handlers', 'Pass'],
        ['TC2', 'Menu JSON, category filter, search', '21 items; Burgers filter excludes drinks; search finds Spicy Volcano Burger', 'Pass'],
        ['TC3', 'Today\'s Special XML', 'Well-formed XML; seeded special with story/ingredients; no discount price', 'Pass'],
        ['TC4', 'Floor-plan tables endpoint', 'Tables T01-T08 with seats, zones and statuses', 'Pass'],
        ['TC5', 'Place order (2x Classic Crunch + fries, fake client total sent)', '201; server total 345 EGP; client total ignored', 'Pass'],
        ['TC6', 'Invalid orders: bad phone, empty cart, bad name/unknown item', 'Each rejected with 422 and field messages', 'Pass'],
        ['TC7', 'Reserve table T03 for a future date/time', '201 with reservation ID', 'Pass'],
        ['TC8', 'Double-book same table/date/time', 'Rejected with 409 conflict', 'Pass'],
        ['TC9', 'Guests exceed seats; reservation in the past', 'Each rejected with 422', 'Pass'],
        ['TC10', 'Staff endpoints without login', 'Dashboard and order list rejected with 401', 'Pass'],
        ['TC11', 'Staff login: wrong password, old PIN 1234, correct password', '401, 401, then 200 + session confirmed by api/me.php', 'Pass'],
        ['TC12', 'Kitchen stages and illegal transition', 'New->Served rejected 409; New->Frying->Packing->Ready->Served succeeds; revenue 345', 'Pass'],
        ['TC13', 'Confirm then cancel reservation', '200; cancelled slot can be booked again', 'Pass'],
        ['TC14', 'Menu CRUD incl. story/ingredients; invalid item', 'CRUD succeeds; sold-out stays visible SOLD OUT; invalid 422', 'Pass'],
        ['TC15', 'Staff table status change', 'T08 becomes available on the floor plan', 'Pass'],
        ['TC16', 'Hash pages, flood menu, Fried Chicken', 'All pages + Staff Member?/Track/Docs; flood + hash router in JS/CSS; story/ingredients x21; one special', 'Pass'],
        ['TC17', 'Favicon, logo, hero and menu photos', 'Files exist, linked in index.html, served; every menu photo exists on disk', 'Pass'],
        ['TC18', 'Pickup order (fake client fee sent)', '201; delivery_fee 0; server total 110; 20-minute estimate', 'Pass'],
        ['TC19', 'Delivery to Agami, save address, fake fee/total', '201; fee 50 server-side; total 195; address + 45-60 min estimate', 'Pass'],
        ['TC20', 'Delivery without address; unserved area', 'Each rejected with 422 and field messages', 'Pass'],
        ['TC21', 'Saved addresses list/save/delete ownership/invalid', 'Listed by phone with zone fees; delete needs owning phone (404 then 200); invalid 422', 'Pass'],
        ['TC22', 'Staff delivery view and stages', 'Type/address/fee shown; Ready->Served 409, Ready->Out for Delivery->Served succeeds', 'Pass'],
        ['TC23', 'Old-schema database migration', 'Photo/story backfilled; Chicken->Fried Chicken; one special; reviews seeded; pending->New; preview+delivery work', 'Pass'],
        ['TC24', 'Guest reviews', 'Seeded average 4.5; 0 stars accepted; 6 stars/invalid name 422', 'Pass'],
        ['TC25', 'Auto table assignment', 'Preview T03; combined for 10; waitlist 16; order matches preview; overlap T04; reservation blocks', 'Pass'],
        ['TC26', 'Live order tracker', 'Id+phone stages incl. Out for Delivery; wrong phone 404; dine-in table shown', 'Pass'],
        ['TC27', 'Staff Make Special', 'Unauthenticated 401; XML special changes; exactly one special', 'Pass'],
        ['TC28', 'Inline price + sold-out order', 'Price edit 200; sold-out visible, order rejected 422', 'Pass'],
        ['TC29', 'Review moderation', 'Unauthenticated delete 401; staff delete removes review', 'Pass'],
        ['TC30', 'Cancel guard + dashboard', 'Cancel New 200; cancelled terminal 409; active orders + review average reported', 'Pass'],
        ['TC31', 'Logout', 'Session ended; staff endpoints reject with 401 again', 'Pass'],
        ['TC32', 'XHTML Strict cleanliness, PWA/portable files, hidden dish', 'No HTML5-only attrs/types or duplicate ids; manifest/icons/launchers present; deleted dish hidden from public menu', 'Pass'],
    ], [0.08, 0.42, 0.40, 0.10], 9);

    /* 12. Conclusion ---------------------------------------------------------- */
    $pdf->para('Portable running: the portable package bundles a Windows PHP runtime; '
        . 'double-click START-7FC-WINDOWS.bat (or start-7fc.sh / start-7fc.command), then '
        . 'open the printed LAN address on a phone on the same Wi-Fi. START-HERE.txt gives '
        . 'the 1-minute guide and REQUIREMENTS-CHECKLIST.md maps every CNC111 rubric item '
        . 'to its evidence. The page links a web-app manifest (manifest.webmanifest, '
        . '192/512 icons, theme colour) for Add to Home Screen; no service worker is used, '
        . 'deliberately, so the assessed demo never serves a stale cache. Static markup '
        . 'validates against the XHTML 1.0 Strict DTD; phone keyboards/pickers (tel, date, '
        . 'time, numeric) are applied at runtime by JavaScript progressive enhancement so '
        . 'the static XHTML stays DTD-valid.');
    $pdf->heading('s12', '12. Conclusion');
    $pdf->para('The 7FC (7alteta Fried Chicken) web application delivers a complete, '
        . 'working restaurant system - welcome screen and hover flood menu, '
        . 'step-by-step delivery/dine-in/pickup checkout with saved addresses and '
        . 'auto table assignment, live order tracking, guest reviews, and a staff '
        . 'Kitchen Display and Menu Manager - using exactly the technologies of '
        . 'the CNC111 course: well-formed XHTML separated from external CSS, modular '
        . 'JavaScript, dual client/server regex validation with friendly messages, '
        . 'AJAX in both JSON and XML, PHP server-side logic with secure sessions and '
        . 'prepared statements, and a related MySQL database. The project is organised '
        . 'into clearly grouped, commented folders so each part can be explained '
        . 'during the lab discussion, and 64 automated tests verify that every feature '
        . 'works as documented. Future enhancements could include online payment, '
        . 'email/SMS confirmations, and a loyalty programme, none of which would '
        . 'require restructuring the current architecture.');

    /* References -------------------------------------------------------------- */
    $pdf->heading('refs', 'References');
    $refs = [
        'W3C, XHTML 1.0: The Extensible HyperText Markup Language (Second Edition), W3C Recommendation, 2002. https://www.w3.org/TR/xhtml1/',
        'W3C, Cascading Style Sheets (CSS) Snapshot and Media Queries. https://www.w3.org/Style/CSS/',
        'MDN Web Docs, JavaScript, Fetch API, DOMParser, and Regular Expressions. https://developer.mozilla.org/',
        'The PHP Group, PHP Manual: PDO, password_hash/password_verify, Sessions. https://www.php.net/manual/en/',
        'Oracle, MySQL 8.0 Reference Manual: InnoDB, Foreign Keys. https://dev.mysql.com/doc/refman/8.0/en/',
        'Apache Friends, XAMPP (Apache + MariaDB/MySQL + PHP + phpMyAdmin). https://www.apachefriends.org/',
        'Food photography downloaded into images/ for offline use; source page for every dish photo listed in README section 6 (hero/banner from Pexels; Family Bucket is the team-branded composite).',
        'Object Management Group, OMG Unified Modeling Language (UML) Specification. https://www.omg.org/spec/UML/',
    ];
    foreach ($refs as $i => $ref) {
        $pdf->para('[' . ($i + 1) . ']  ' . $ref, 10, 4, false, 14);
    }
}

/* ==========================================================================
 * Main: two passes so the table of contents gets real page numbers.
 * ========================================================================== */
function buildDocument(array $tocPages): array
{
    $pdf = new PdfBuilder();
    buildCover($pdf);
    buildToc($pdf, $tocPages);
    buildSections($pdf);
    return [$pdf->build(), $pdf->sectionPages];
}

[, $sectionPages] = buildDocument([]);
[$binary, $sectionPages] = buildDocument($sectionPages);

$output = __DIR__ . '/7FC_Project_Documentation.pdf';
file_put_contents($output, $binary);
echo 'Wrote ' . $output . ' (' . strlen($binary) . " bytes)\n";
