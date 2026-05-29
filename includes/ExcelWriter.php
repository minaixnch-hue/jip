<?php
/**
 * Export Helper for PT ADJITAMA PERSADA Payroll System
 * Outputs HTML table as .xls to avoid ZipArchive dependency
 */

class ExcelWriter {
    private $sheets = [];
    private $currentSheet = 'Sheet1';
    private $sharedStrings = [];
    private $sharedStringIndex = 0;
    private $colWidths = [];

    public function __construct() {
        $this->addSheet('Sheet1');
    }

    public function addSheet($name) {
        $this->currentSheet = $name;
        $this->sheets[$name] = ['rows' => [], 'merges' => [], 'colWidths' => []];
        $this->colWidths[$name] = [];
        return $this;
    }

    public function getSheetRows() {
        return $this->sheets[$this->currentSheet]['rows'] ?? [];
    }

    public function addMerge($r1, $c1, $r2, $c2) {
        $this->sheets[$this->currentSheet]['merges'][] = [
            'r1' => $r1, 'c1' => $c1, 'r2' => $r2, 'c2' => $c2
        ];
        return $this;
    }

    public function setSheet($name) {
        $this->currentSheet = $name;
        return $this;
    }

    private function getSharedStringIndex($str) {
        $str = (string)$str;
        if (!isset($this->sharedStrings[$str])) {
            $this->sharedStrings[$str] = $this->sharedStringIndex++;
        }
        return $this->sharedStrings[$str];
    }

    public function writeRow($data, $style = 'normal') {
        $rowIndex = count($this->sheets[$this->currentSheet]['rows']);
        $row = ['data' => $data, 'style' => $style];
        $this->sheets[$this->currentSheet]['rows'][] = $row;

        // Track column widths
        foreach ($data as $col => $val) {
            $len = mb_strlen((string)$val) + 2;
            if (!isset($this->colWidths[$this->currentSheet][$col]) || $len > $this->colWidths[$this->currentSheet][$col]) {
                $this->colWidths[$this->currentSheet][$col] = min($len, 40);
            }
        }
        return $this;
    }

    public function writeHeader($data) {
        return $this->writeRow($data, 'header');
    }

    public function writeTitle($text, $colSpan = 1) {
        $row = array_fill(0, $colSpan, '');
        $row[0] = $text;
        $rowIndex = count($this->sheets[$this->currentSheet]['rows']);
        if ($colSpan > 1) {
            $this->sheets[$this->currentSheet]['merges'][] = [
                'r1' => $rowIndex, 'c1' => 0, 'r2' => $rowIndex, 'c2' => $colSpan - 1
            ];
        }
        return $this->writeRow($row, 'title');
    }

    public function writeSubtitle($text, $colSpan = 1) {
        $row = array_fill(0, $colSpan, '');
        $row[0] = $text;
        $rowIndex = count($this->sheets[$this->currentSheet]['rows']);
        if ($colSpan > 1) {
            $this->sheets[$this->currentSheet]['merges'][] = [
                'r1' => $rowIndex, 'c1' => 0, 'r2' => $rowIndex, 'c2' => $colSpan - 1
            ];
        }
        return $this->writeRow($row, 'subtitle');
    }

    public function writeTotalRow($data) {
        return $this->writeRow($data, 'total');
    }

    public function writeEmptyRow($cols = 1, $style = 'none') {
        return $this->writeRow(array_fill(0, $cols, ''), $style);
    }

    public function setColWidth($col, $width) {
        $this->colWidths[$this->currentSheet][$col] = $width;
        return $this;
    }

    private function colLetter($col) {
        $letter = '';
        while ($col >= 0) {
            $letter = chr(65 + ($col % 26)) . $letter;
            $col = intdiv($col, 26) - 1;
        }
        return $letter;
    }

    private function esc($str) {
        return htmlspecialchars((string)$str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    public function download($filename) {
        // HTML table export to .xls (Excel-readable) to avoid ZipArchive dependency
        $lower = strtolower($filename);
        if (substr($lower, -5) === '.xlsx' || substr($lower, -4) === '.csv') {
            $filename = preg_replace('/\.(xlsx|csv)$/i', '.xls', $filename);
        }

        $sheet = $this->sheets[$this->currentSheet] ?? reset($this->sheets);
        
        // Prepare merges lookup
        $merges = [];
        if (!empty($sheet['merges'])) {
            foreach ($sheet['merges'] as $m) {
                $merges[$m['r1']][$m['c1']] = [
                    'colspan' => $m['c2'] - $m['c1'] + 1,
                    'rowspan' => $m['r2'] - $m['r1'] + 1
                ];
                for ($r = $m['r1']; $r <= $m['r2']; $r++) {
                    for ($c = $m['c1']; $c <= $m['c2']; $c++) {
                        if ($r == $m['r1'] && $c == $m['c1']) continue;
                        $merges[$r][$c] = 'skip';
                    }
                }
            }
        }

        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        echo "\xEF\xBB\xBF"; // UTF-8 BOM
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta charset="UTF-8">';
        echo '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>' . htmlspecialchars($this->currentSheet) . '</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
        echo '<style>
            table { border-collapse: collapse; }
            td { padding: 4px 6px; font-family: "Segoe UI", Calibri, Arial, sans-serif; font-size: 10pt; border: 0.5pt solid #ccc; vertical-align: middle; }
            .title { font-size: 16pt; font-weight: bold; text-align: center; border: none; padding: 10px; color: #1a237e; }
            .subtitle { font-size: 11pt; font-weight: bold; text-align: center; border: none; padding-bottom: 5px; color: #3949ab; }
            .header { background-color: #1565c0; color: #ffffff; font-weight: bold; text-align: center; border: 0.5pt solid #0d47a1; }
            .total { background-color: #e8eaf6; font-weight: bold; border-top: 1.5pt solid #1565c0; }
            .number { text-align: right; mso-number-format: "\#\,\#\#0"; }
            .money { text-align: right; mso-number-format: "\#\,\#\#0"; }
            .center { text-align: center; }
            .none { border: none; }
            tr.row-even { background-color: #fcfcfc; }
            tr.row-odd { background-color: #ffffff; }
        </style>';
        echo '</head><body>';
        echo '<table>';
        
        foreach ($sheet['rows'] as $rIdx => $row) {
            $styleClass = $row['style'];
            $rowColorClass = ($rIdx % 2 == 0) ? 'row-even' : 'row-odd';
            if ($styleClass === 'header' || $styleClass === 'title' || $styleClass === 'subtitle') $rowColorClass = '';
            
            echo '<tr class="' . $rowColorClass . '">';
            foreach ($row['data'] as $cIdx => $val) {
                if (isset($merges[$rIdx][$cIdx])) {
                    if ($merges[$rIdx][$cIdx] === 'skip') continue;
                    $m = $merges[$rIdx][$cIdx];
                    $tdAttr = ' colspan="' . $m['colspan'] . '" rowspan="' . $m['rowspan'] . '"';
                } else {
                    $tdAttr = '';
                }
                
                $cellClass = $styleClass;
                // Auto-detect number for formatting
                $isNum = false;
                if (is_numeric($val) && $styleClass !== 'title' && $styleClass !== 'subtitle' && $cIdx > 0) {
                    $cellClass .= ' number';
                    $isNum = true;
                }
                
                if ($styleClass === 'title' || $styleClass === 'subtitle' || $styleClass === 'none') {
                    $tdAttr .= ' style="border:none;"';
                }

                $displayVal = htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
                // If it's a number, we can just output it as raw text and Excel will format it via mso-number-format
                echo '<td class="' . $cellClass . '"' . $tdAttr . '>' . $displayVal . '</td>';
            }
            echo '</tr>';
        }
        echo '</table></body></html>';
        exit;
    }

    private function generateSheetXml($sheetName, $sheet) {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';

        // Column widths
        if (!empty($this->colWidths[$sheetName])) {
            $xml .= '<cols>';
            foreach ($this->colWidths[$sheetName] as $col => $width) {
                $colNum = $col + 1;
                $xml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';

        foreach ($sheet['rows'] as $rowIdx => $row) {
            $rowNum = $rowIdx + 1;
            $xml .= '<row r="' . $rowNum . '">';
            foreach ($row['data'] as $colIdx => $value) {
                $cellRef = $this->colLetter($colIdx) . $rowNum;
                $styleId = $this->getStyleId($row['style']);

                if (is_numeric($value) && $value !== '' && !is_string($value)) {
                    // Number cell
                    $numStyleId = $this->getStyleId($row['style'], true);
                    $xml .= '<c r="' . $cellRef . '" s="' . $numStyleId . '"><v>' . $value . '</v></c>';
                } else {
                    // String cell (shared string)
                    $ssIdx = $this->getSharedStringIndex($value);
                    $xml .= '<c r="' . $cellRef . '" t="s" s="' . $styleId . '"><v>' . $ssIdx . '</v></c>';
                }
            }
            $xml .= '</row>';
        }

        $xml .= '</sheetData>';

        // Merge cells
        if (!empty($sheet['merges'])) {
            $xml .= '<mergeCells>';
            foreach ($sheet['merges'] as $m) {
                $xml .= '<mergeCell ref="' . $this->colLetter($m['c1']) . ($m['r1']+1) . ':' . $this->colLetter($m['c2']) . ($m['r2']+1) . '"/>';
            }
            $xml .= '</mergeCells>';
        }

        $xml .= '</worksheet>';
        return $xml;
    }

    private function getStyleId($style, $isNumber = false) {
        // Style IDs: 0=normal, 1=header, 2=title, 3=subtitle, 4=total, 5=number, 6=header-num, 7=total-num
        return match(true) {
            $style === 'title' => 2,
            $style === 'subtitle' => 3,
            $style === 'header' && $isNumber => 6,
            $style === 'header' => 1,
            $style === 'total' && $isNumber => 7,
            $style === 'total' => 4,
            $isNumber => 5,
            default => 0
        };
    }

    private function generateStylesXml() {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        // Number formats
        $xml .= '<numFmts count="1">';
        $xml .= '<numFmt numFmtId="164" formatCode="#,##0"/>';
        $xml .= '</numFmts>';

        // Fonts: 0=normal, 1=bold, 2=title-bold, 3=subtitle
        $xml .= '<fonts count="4">';
        $xml .= '<font><sz val="10"/><name val="Calibri"/></font>';
        $xml .= '<font><b/><sz val="10"/><name val="Calibri"/></font>';
        $xml .= '<font><b/><sz val="14"/><name val="Calibri"/></font>';
        $xml .= '<font><sz val="11"/><name val="Calibri"/></font>';
        $xml .= '</fonts>';

        // Fills: 0=none, 1=gray125, 2=header-blue, 3=title-dark, 4=total-yellow
        $xml .= '<fills count="5">';
        $xml .= '<fill><patternFill patternType="none"/></fill>';
        $xml .= '<fill><patternFill patternType="gray125"/></fill>';
        $xml .= '<fill><patternFill patternType="solid"><fgColor rgb="FF1565C0"/></patternFill></fill>';
        $xml .= '<fill><patternFill patternType="solid"><fgColor rgb="FFE8EAF6"/></patternFill></fill>';
        $xml .= '<fill><patternFill patternType="solid"><fgColor rgb="FFFFF8E1"/></patternFill></fill>';
        $xml .= '</fills>';

        // Borders: 0=none, 1=thin-all
        $xml .= '<borders count="2">';
        $xml .= '<border><left/><right/><top/><bottom/><diagonal/></border>';
        $xml .= '<border><left style="thin"><color auto="1"/></left><right style="thin"><color auto="1"/></right><top style="thin"><color auto="1"/></top><bottom style="thin"><color auto="1"/></bottom><diagonal/></border>';
        $xml .= '</borders>';

        $xml .= '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>';

        // CellXfs: 0=normal, 1=header, 2=title, 3=subtitle, 4=total, 5=number, 6=header-num, 7=total-num
        $xml .= '<cellXfs count="8">';
        $xml .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>';
        $xml .= '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>';
        $xml .= '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>';
        $xml .= '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>';
        $xml .= '<xf numFmtId="0" fontId="1" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>';
        $xml .= '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>';
        $xml .= '<xf numFmtId="164" fontId="1" fillId="2" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>';
        $xml .= '<xf numFmtId="164" fontId="1" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>';
        $xml .= '</cellXfs>';

        $xml .= '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>';
        $xml .= '</styleSheet>';
        return $xml;
    }

    private function generateSharedStringsXml() {
        $count = count($this->sharedStrings);
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . $count . '" uniqueCount="' . $count . '">';

        // Sort by index
        $sorted = $this->sharedStrings;
        asort($sorted);
        foreach ($sorted as $str => $idx) {
            $xml .= '<si><t>' . $this->esc($str) . '</t></si>';
        }
        $xml .= '</sst>';
        return $xml;
    }

    private function addDirToZip($zip, $dir, $prefix) {
        $files = scandir($dir);
        foreach ($files as $f) {
            if ($f === '.' || $f === '..') continue;
            $path = $dir . '/' . $f;
            $zipPath = $prefix ? $prefix . '/' . $f : $f;
            if (is_dir($path)) {
                $this->addDirToZip($zip, $path, $zipPath);
            } else {
                $zip->addFile($path, $zipPath);
            }
        }
    }

    private function rmdirRecursive($dir) {
        if (!is_dir($dir)) return;
        foreach (scandir($dir) as $f) {
            if ($f === '.' || $f === '..') continue;
            $path = $dir . '/' . $f;
            is_dir($path) ? $this->rmdirRecursive($path) : unlink($path);
        }
        rmdir($dir);
    }
}
