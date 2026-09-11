<?php

namespace Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Mpdf\WatermarkImage;
use ZipArchive;

/**
 * Renderizador contractual autónomo: lee el DOCX ya completado y genera PDF
 * con mPDF. No ejecuta Microsoft Word, LibreOffice ni procesos externos.
 */
final class FadRrhhDocxPdfRenderer
{
    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const PAGE_BREAK = '[[[SPARTA_FAD_PAGE_BREAK]]]';
    private const FINAL_SIGNATURE_LINE_ANCHOR = 'sparta_fad_final_signature_line';
    private const FINAL_SIGNATURE_END_ANCHOR = 'sparta_fad_final_signature_end';

    private DOMXPath $xpath;
    private ?DOMXPath $stylesXpath = null;
    private ?DOMXPath $numberingXpath = null;
    private array $numberingCounters = [];

    /**
     * @return array<string, int|float> Posiciones reales de la tabla final en
     *         el PDF. Se usan para alinear FAD aun cuando el contenido variable
     *         desplaza verticalmente las firmas.
     */
    public function render(string $docxPath, string $pdfPath, ?string $watermarkOverridePath = null): array
    {
        if (!is_file($docxPath)) throw new \RuntimeException('No se encontró el contrato DOCX preparado.');
        if (!class_exists(Mpdf::class)) {
            $autoload = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
            if (!is_file($autoload)) throw new \RuntimeException('El proyecto no contiene la librería PDF requerida.');
            require_once $autoload;
        }
        if (!class_exists(ZipArchive::class) || !class_exists(DOMDocument::class)) {
            throw new \RuntimeException('PHP no tiene habilitadas las extensiones ZIP y DOM necesarias para generar el PDF.');
        }

        $zip = new ZipArchive();
        if ($zip->open($docxPath) !== true) throw new \RuntimeException('No fue posible abrir el contrato preparado.');
        try {
            $xml = $zip->getFromName('word/document.xml');
            if (!is_string($xml) || $xml === '') throw new \RuntimeException('El contrato no contiene el documento principal.');
            $stylesXml = $zip->getFromName('word/styles.xml');
            $numberingXml = $zip->getFromName('word/numbering.xml');
            $watermark = $this->watermarkFromArchive($zip);
        } finally {
            $zip->close();
        }
        if ($watermarkOverridePath !== null) {
            $watermark = $this->watermarkFromFile($watermarkOverridePath);
        }

        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = true;
        if (!@$dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) throw new \RuntimeException('El contenido del contrato no es XML válido.');
        $this->xpath = new DOMXPath($dom);
        $this->xpath->registerNamespace('w', self::W);
        $this->stylesXpath = $this->loadStylesXpath(is_string($stylesXml) ? $stylesXml : '');
        $this->numberingXpath = $this->loadStylesXpath(is_string($numberingXml) ? $numberingXml : '');
        $this->numberingCounters = [];
        $body = $this->xpath->query('/w:document/w:body')->item(0);
        if (!$body instanceof DOMElement) throw new \RuntimeException('El contrato no contiene cuerpo imprimible.');

        [$width, $height, $margins] = $this->pageGeometry($body);
        $content = '';
        foreach ($body->childNodes as $child) {
            if (!$child instanceof DOMElement) continue;
            if ($child->localName === 'p') $content .= $this->paragraph($child);
            elseif ($child->localName === 'tbl') $content .= $this->table($child);
        }
        $content = str_replace(self::PAGE_BREAK, '<pagebreak />', $content);
        $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sparta_mpdf';
        if (!is_dir($tempDir) && !mkdir($tempDir, 0700, true) && !is_dir($tempDir)) {
            throw new \RuntimeException('No fue posible crear el área temporal del generador PDF.');
        }
        $watermarkPath = null;
        if ($watermark) {
            $watermarkPath = $tempDir . DIRECTORY_SEPARATOR . 'fad_watermark_'
                . substr(hash('sha256', $watermark['bytes']), 0, 20) . '.' . $watermark['extension'];
            if (file_put_contents($watermarkPath, $watermark['bytes']) === false) {
                throw new \RuntimeException('No fue posible preparar el logotipo de fondo del contrato.');
            }
        }
        [$mpdfConfig, $fontFamily] = $this->mpdfConfig([
            'mode' => 'utf-8',
            'format' => [$width, $height],
            'margin_left' => $margins['left'],
            'margin_right' => $margins['right'],
            'margin_top' => $margins['top'],
            'margin_bottom' => $margins['bottom'],
            'margin_header' => 8,
            'margin_footer' => 8,
            'tempDir' => $tempDir,
            'default_font' => 'dejavusans',
            'default_font_size' => 11,
        ]);
        $css = $this->stylesheet($fontFamily);
        $mpdf = new Mpdf($mpdfConfig);
        $mpdf->SetTitle('Contrato laboral FAD');
        $mpdf->SetAuthor('MaxiKash Capital Humano');
        $mpdf->SetHTMLFooter('<div style="text-align:right;font-family:' . $fontFamily
            . ';font-size:8pt;color:#333;">{PAGENO} de {nbpg}</div>');
        if ($watermarkPath) {
            $mpdf->SetWatermarkImage(new WatermarkImage(
                $watermarkPath,
                [$watermark['width_mm'], $watermark['height_mm']],
                WatermarkImage::POSITION_CENTER_FRAME,
                $watermark['alpha'],
                true
            ));
            $mpdf->showWatermarkImage = true;
        }
        try {
            $mpdf->WriteHTML($css, \Mpdf\HTMLParserMode::HEADER_CSS);
            $mpdf->WriteHTML($content, \Mpdf\HTMLParserMode::HTML_BODY);
            $layout = $this->signatureLayout($mpdf, $height);
            $mpdf->Output($pdfPath, Destination::FILE);
        } finally {
            if ($watermarkPath && is_file($watermarkPath)) @unlink($watermarkPath);
        }
        return $layout;
    }

    private function watermarkFromFile(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new \RuntimeException('No se encontró la marca de agua autorizada para esta empresa.');
        }
        $bytes = file_get_contents($path);
        if (!is_string($bytes) || $bytes === '') {
            throw new \RuntimeException('No fue posible leer la marca de agua autorizada para esta empresa.');
        }
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, ['png', 'jpg', 'jpeg'], true)) {
            throw new \RuntimeException('La marca de agua autorizada no tiene un formato compatible.');
        }
        $image = @getimagesizefromstring($bytes);
        $pixelWidth = is_array($image) ? (int) ($image[0] ?? 0) : 0;
        $pixelHeight = is_array($image) ? (int) ($image[1] ?? 0) : 0;
        if ($pixelWidth <= 0 || $pixelHeight <= 0) {
            throw new \RuntimeException('La marca de agua autorizada no contiene una imagen válida.');
        }

        // Conserva la proporción del logotipo original de Furia Motos y una
        // intensidad tenue para no competir con el contenido contractual.
        $widthMm = 130.0;
        return [
            'bytes' => $bytes,
            'extension' => $extension,
            'width_mm' => $widthMm,
            'height_mm' => round($widthMm * $pixelHeight / $pixelWidth, 2),
            'alpha' => 0.08,
        ];
    }

    private function watermarkFromArchive(ZipArchive $zip): ?array
    {
        $wp = 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing';
        $a = 'http://schemas.openxmlformats.org/drawingml/2006/main';
        $r = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $packageRelationships = 'http://schemas.openxmlformats.org/package/2006/relationships';

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $headerName = $zip->getNameIndex($index);
            if (!is_string($headerName) || !preg_match('~^word/header\d+\.xml$~', $headerName)) continue;
            $headerXml = $zip->getFromName($headerName);
            if (!is_string($headerXml) || $headerXml === '') continue;

            $headerDom = new DOMDocument();
            if (!@$headerDom->loadXML($headerXml, LIBXML_NONET | LIBXML_COMPACT)) continue;
            $headerXpath = new DOMXPath($headerDom);
            $headerXpath->registerNamespace('wp', $wp);
            $headerXpath->registerNamespace('a', $a);
            $headerXpath->registerNamespace('r', $r);
            $anchor = $headerXpath->query('//wp:anchor[@behindDoc="1"]')->item(0);
            if (!$anchor instanceof DOMElement) continue;
            $blip = $headerXpath->query('.//a:blip', $anchor)->item(0);
            $extent = $headerXpath->query('./wp:extent', $anchor)->item(0);
            if (!$blip instanceof DOMElement || !$extent instanceof DOMElement) continue;
            $relationshipId = $blip->getAttributeNS($r, 'embed');
            if ($relationshipId === '') continue;

            $relationsName = dirname($headerName) . DIRECTORY_SEPARATOR . '_rels' . DIRECTORY_SEPARATOR
                . basename($headerName) . '.rels';
            $relationsName = str_replace('\\', '/', $relationsName);
            $relationsXml = $zip->getFromName($relationsName);
            if (!is_string($relationsXml) || $relationsXml === '') continue;
            $relationsDom = new DOMDocument();
            if (!@$relationsDom->loadXML($relationsXml, LIBXML_NONET | LIBXML_COMPACT)) continue;
            $relationsXpath = new DOMXPath($relationsDom);
            $relationsXpath->registerNamespace('pr', $packageRelationships);
            $target = '';
            foreach ($relationsXpath->query('/pr:Relationships/pr:Relationship') as $relationship) {
                if ($relationship instanceof DOMElement && $relationship->getAttribute('Id') === $relationshipId) {
                    $target = $relationship->getAttribute('Target');
                    break;
                }
            }
            if ($target === '') continue;
            $mediaName = str_replace('\\', '/', dirname($headerName) . '/' . ltrim($target, '/'));
            $media = $zip->getFromName($mediaName);
            if (!is_string($media) || $media === '') continue;
            $extension = strtolower(pathinfo($mediaName, PATHINFO_EXTENSION));
            if (!in_array($extension, ['png', 'jpg', 'jpeg'], true)) continue;

            $bright = $headerXpath->query('.//a:lum', $anchor)->item(0);
            $isWashout = $bright instanceof DOMElement
                && (int) $bright->getAttribute('bright') >= 50000;
            return [
                'bytes' => $media,
                'extension' => $extension,
                'width_mm' => round(((float) $extent->getAttribute('cx')) / 36000, 2),
                'height_mm' => round(((float) $extent->getAttribute('cy')) / 36000, 2),
                'alpha' => $isWashout ? 0.10 : 0.18,
            ];
        }
        return null;
    }

    private function mpdfConfig(array $config): array
    {
        $windows = getenv('WINDIR') ?: 'C:\\Windows';
        $fontDir = rtrim($windows, '\\/') . DIRECTORY_SEPARATOR . 'Fonts';
        $files = ['R' => 'GOTHIC.TTF', 'B' => 'GOTHICB.TTF', 'I' => 'GOTHICI.TTF', 'BI' => 'GOTHICBI.TTF'];
        foreach ($files as $file) {
            if (!is_file($fontDir . DIRECTORY_SEPARATOR . $file)) return [$config, 'dejavusans'];
        }

        $fontDirectories = (new ConfigVariables())->getDefaults()['fontDir'];
        $fontData = (new FontVariables())->getDefaults()['fontdata'];
        $config['fontDir'] = array_merge($fontDirectories, [$fontDir]);
        $config['fontdata'] = $fontData + ['centurygothic' => $files];
        $config['default_font'] = 'centurygothic';
        return [$config, 'centurygothic'];
    }

    private function pageGeometry(DOMElement $body): array
    {
        $section = $this->xpath->query('./w:sectPr', $body)->item(0);
        $size = $section instanceof DOMElement ? $this->xpath->query('./w:pgSz', $section)->item(0) : null;
        $margin = $section instanceof DOMElement ? $this->xpath->query('./w:pgMar', $section)->item(0) : null;
        $width = $size instanceof DOMElement ? $this->twipsToMm((float) $size->getAttributeNS(self::W, 'w')) : 215.9;
        $height = $size instanceof DOMElement ? $this->twipsToMm((float) $size->getAttributeNS(self::W, 'h')) : 279.4;
        $readMargin = function (string $name, float $fallback) use ($margin): float {
            if (!$margin instanceof DOMElement) return $fallback;
            $value = (float) $margin->getAttributeNS(self::W, $name);
            return $value > 0 ? $this->twipsToMm($value) : $fallback;
        };
        return [$width, $height, [
            'top' => $readMargin('top', 20), 'right' => $readMargin('right', 20),
            'bottom' => $readMargin('bottom', 20), 'left' => $readMargin('left', 20),
        ]];
    }

    private function paragraph(DOMElement $paragraph): string
    {
        $style = $this->paragraphStyle($paragraph);
        $numbering = $this->numberingForParagraph($paragraph);
        if ($numbering) {
            $listStyle = 'margin-left:' . round($this->twipsToMm($numbering['left']), 2) . 'mm'
                . ';text-indent:-' . round($this->twipsToMm($numbering['hanging']), 2) . 'mm';
            $style = $style === '' ? $listStyle : $style . ';' . $listStyle;
        }
        $content = '';
        foreach ($paragraph->childNodes as $child) {
            if (!$child instanceof DOMElement || $child->localName === 'pPr') continue;
            if ($child->localName === 'r') $content .= $this->run($child);
            elseif (in_array($child->localName, ['hyperlink', 'ins', 'smartTag', 'sdt'], true)) $content .= $this->inlineChildren($child);
        }
        if ($numbering) {
            $content = htmlspecialchars($numbering['marker'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '&nbsp;&nbsp;' . $content;
        }
        if ($content === '') $content = '&nbsp;';
        $open = '<p' . ($style !== '' ? ' style="' . $style . '"' : '') . '>';
        $content = str_replace(self::PAGE_BREAK, '</p>' . self::PAGE_BREAK . $open, $content);
        return $open . $content . '</p>';
    }

    private function inlineChildren(DOMElement $element): string
    {
        $html = '';
        foreach ($element->childNodes as $child) {
            if (!$child instanceof DOMElement) continue;
            if ($child->localName === 'r') $html .= $this->run($child);
            else $html .= $this->inlineChildren($child);
        }
        return $html;
    }

    private function run(DOMElement $run): string
    {
        $style = $this->runStyle($run);
        $segments = [''];
        $walk = function (DOMNode $node) use (&$walk, &$segments): void {
            foreach ($node->childNodes as $child) {
                if (!$child instanceof DOMElement || $child->localName === 'rPr') continue;
                // lastRenderedPageBreak es solamente una huella de la última
                // paginación que hizo Word. Al convertirla en un salto real,
                // mPDF puede paginar naturalmente y volver a saltar, dejando
                // una hoja en blanco. Solo w:br type="page" es intencional.
                if ($child->localName === 'lastRenderedPageBreak') {
                    continue;
                }
                if ($child->localName === 'br' && $child->getAttributeNS(self::W, 'type') === 'page') {
                    $segments[] = self::PAGE_BREAK;
                    $segments[] = '';
                } elseif ($child->localName === 't' || $child->localName === 'delText') {
                    $segments[count($segments) - 1] .= htmlspecialchars($child->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                } elseif ($child->localName === 'tab') {
                    $segments[count($segments) - 1] .= '&emsp;';
                } elseif ($child->localName === 'br' || $child->localName === 'cr') {
                    $segments[count($segments) - 1] .= '<br>';
                } else {
                    $walk($child);
                }
            }
        };
        $walk($run);
        $html = '';
        foreach ($segments as $segment) {
            if ($segment === self::PAGE_BREAK) { $html .= self::PAGE_BREAK; continue; }
            if ($segment !== '') $html .= '<span' . ($style !== '' ? ' style="' . $style . '"' : '') . '>' . $segment . '</span>';
        }
        return $html;
    }

    private function table(DOMElement $table): string
    {
        $hasBorders = $this->tableHasBorders($table);
        $isSignatureTable = $this->isSignatureTable($table);
        $tableStyle = $this->tableCss($table);
        $html = '<table class="contract-table' . ($hasBorders ? ' bordered' : '')
            . ($isSignatureTable ? ' signature-table' : '') . '"'
            . ($tableStyle !== '' ? ' style="' . $tableStyle . '"' : '') . '>';
        $html .= $this->tableColumns($table);
        $rowIndex = 0;
        foreach ($this->xpath->query('./w:tr', $table) as $row) {
            if (!$row instanceof DOMElement) continue;
            $html .= '<tr>';
            $cellIndex = 0;
            foreach ($this->xpath->query('./w:tc', $row) as $cell) {
                if (!$cell instanceof DOMElement) continue;
                $spanNode = $this->xpath->query('./w:tcPr/w:gridSpan', $cell)->item(0);
                $span = $spanNode instanceof DOMElement ? max(1, (int) $spanNode->getAttributeNS(self::W, 'val')) : 1;
                $cellStyle = $this->cellCss($cell);
                $html .= '<td' . ($span > 1 ? ' colspan="' . $span . '"' : '')
                    . ($cellStyle !== '' ? ' style="' . $cellStyle . '"' : '') . '>';
                if ($isSignatureTable && $rowIndex === 0 && $cellIndex === 0) {
                    // El ancla queda en la misma celda que la linea impresa. Al
                    // terminar de paginar, mPDF publica su pagina y coordenada Y.
                    $html .= '<a name="' . self::FINAL_SIGNATURE_LINE_ANCHOR . '"></a>';
                }
                foreach ($cell->childNodes as $child) {
                    if (!$child instanceof DOMElement) continue;
                    if ($child->localName === 'p') $html .= $this->paragraph($child);
                    elseif ($child->localName === 'tbl') $html .= $this->table($child);
                }
                $html .= '</td>';
                $cellIndex++;
            }
            $html .= '</tr>';
            $rowIndex++;
        }
        $html .= '</table>';
        if ($isSignatureTable) {
            // Permite colocar el certificado debajo de los nombres sin asumir
            // cuantas lineas ocuparon el nombre o la razon social.
            $html .= '<a name="' . self::FINAL_SIGNATURE_END_ANCHOR . '"></a>';
        }
        return $html;
    }

    /** @return array<string, int|float> */
    private function signatureLayout(Mpdf $mpdf, float $pageHeight): array
    {
        $line = $mpdf->internallink[self::FINAL_SIGNATURE_LINE_ANCHOR] ?? null;
        $end = $mpdf->internallink[self::FINAL_SIGNATURE_END_ANCHOR] ?? null;
        if (!is_array($line) || !is_array($end)
            || !isset($line['PAGE'], $line['Y'], $end['PAGE'], $end['Y'])
            || (int) $line['PAGE'] !== (int) $end['PAGE']
            || (float) $line['Y'] <= 0
            || (float) $end['Y'] <= (float) $line['Y']
            || $pageHeight <= 0
        ) {
            throw new \RuntimeException('No fue posible medir la seccion final de firmas del contrato.');
        }
        return [
            'signature_page' => (int) $line['PAGE'],
            'page_height_mm' => $pageHeight,
            'signature_line_y_mm' => (float) $line['Y'],
            'signature_table_end_y_mm' => (float) $end['Y'],
        ];
    }

    private function isSignatureTable(DOMElement $table): bool
    {
        $text = mb_strtoupper(preg_replace('/\s+/u', ' ', trim($table->textContent)) ?? '', 'UTF-8');
        $hasEmployer = str_contains($text, 'EL PATRON') || str_contains($text, 'EL PATRÓN');
        return $hasEmployer && str_contains($text, 'EL TRABAJADOR');
    }

    private function loadStylesXpath(string $xml): ?DOMXPath
    {
        if ($xml === '') return null;
        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = true;
        if (!@$dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) return null;
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::W);
        return $xpath;
    }

    /**
     * Recupera la numeracion real del DOCX (vinetas, romanos, letras o
     * decimales). Word la guarda fuera de document.xml, en numbering.xml.
     */
    private function numberingForParagraph(DOMElement $paragraph): ?array
    {
        if (!$this->numberingXpath) return null;
        $numPr = $this->xpath->query('./w:pPr/w:numPr', $paragraph)->item(0);
        if (!$numPr instanceof DOMElement) {
            $styleNode = $this->xpath->query('./w:pPr/w:pStyle', $paragraph)->item(0);
            $styleId = $styleNode instanceof DOMElement ? $styleNode->getAttributeNS(self::W, 'val') : '';
            $style = $styleId !== '' ? $this->findStyle($styleId) : null;
            $numPr = $style && $this->stylesXpath
                ? $this->stylesXpath->query('./w:pPr/w:numPr', $style)->item(0)
                : null;
        }
        if (!$numPr instanceof DOMElement) return null;

        $contextXpath = $numPr->ownerDocument === $paragraph->ownerDocument ? $this->xpath : $this->stylesXpath;
        if (!$contextXpath) return null;
        $numIdNode = $contextXpath->query('./w:numId', $numPr)->item(0);
        $levelNode = $contextXpath->query('./w:ilvl', $numPr)->item(0);
        $numId = $numIdNode instanceof DOMElement ? (int) $numIdNode->getAttributeNS(self::W, 'val') : 0;
        $level = $levelNode instanceof DOMElement ? max(0, (int) $levelNode->getAttributeNS(self::W, 'val')) : 0;
        if ($numId <= 0) return null;

        $number = null;
        foreach ($this->numberingXpath->query('/w:numbering/w:num') as $candidate) {
            if ($candidate instanceof DOMElement && (int) $candidate->getAttributeNS(self::W, 'numId') === $numId) {
                $number = $candidate;
                break;
            }
        }
        if (!$number instanceof DOMElement) return null;
        $abstractIdNode = $this->numberingXpath->query('./w:abstractNumId', $number)->item(0);
        $abstractId = $abstractIdNode instanceof DOMElement
            ? (int) $abstractIdNode->getAttributeNS(self::W, 'val')
            : -1;
        $abstract = null;
        foreach ($this->numberingXpath->query('/w:numbering/w:abstractNum') as $candidate) {
            if ($candidate instanceof DOMElement && (int) $candidate->getAttributeNS(self::W, 'abstractNumId') === $abstractId) {
                $abstract = $candidate;
                break;
            }
        }
        if (!$abstract instanceof DOMElement) return null;
        $definition = null;
        foreach ($this->numberingXpath->query('./w:lvl', $abstract) as $candidate) {
            if ($candidate instanceof DOMElement && (int) $candidate->getAttributeNS(self::W, 'ilvl') === $level) {
                $definition = $candidate;
                break;
            }
        }
        if (!$definition instanceof DOMElement) return null;

        $formatNode = $this->numberingXpath->query('./w:numFmt', $definition)->item(0);
        $textNode = $this->numberingXpath->query('./w:lvlText', $definition)->item(0);
        $startNode = $this->numberingXpath->query('./w:start', $definition)->item(0);
        $format = $formatNode instanceof DOMElement ? $formatNode->getAttributeNS(self::W, 'val') : 'decimal';
        $levelText = $textNode instanceof DOMElement ? $textNode->getAttributeNS(self::W, 'val') : '%' . ($level + 1) . '.';
        $start = $startNode instanceof DOMElement ? max(1, (int) $startNode->getAttributeNS(self::W, 'val')) : 1;
        foreach ($this->numberingXpath->query('./w:lvlOverride', $number) as $override) {
            if (!$override instanceof DOMElement || (int) $override->getAttributeNS(self::W, 'ilvl') !== $level) continue;
            $overrideStart = $this->numberingXpath->query('./w:startOverride', $override)->item(0);
            if ($overrideStart instanceof DOMElement) $start = max(1, (int) $overrideStart->getAttributeNS(self::W, 'val'));
        }

        $counterKey = $numId . ':' . $level;
        $this->numberingCounters[$counterKey] = ($this->numberingCounters[$counterKey] ?? ($start - 1)) + 1;
        $current = $this->numberingCounters[$counterKey];
        $marker = $format === 'bullet'
            ? '•'
            : preg_replace_callback('/%(\d+)/', function (array $match) use ($numId, $level, $current, $format): string {
                $requestedLevel = max(0, ((int) $match[1]) - 1);
                $value = $requestedLevel === $level
                    ? $current
                    : ($this->numberingCounters[$numId . ':' . $requestedLevel] ?? 1);
                return $this->formatListNumber($value, $format);
            }, $levelText);
        if (!is_string($marker) || $marker === '') $marker = $this->formatListNumber($current, $format) . '.';

        $indent = $this->xpath->query('./w:pPr/w:ind', $paragraph)->item(0);
        $definitionIndent = $this->numberingXpath->query('./w:pPr/w:ind', $definition)->item(0);
        $left = $this->numberingIndent($indent, 'left')
            ?? $this->numberingIndent($definitionIndent, 'left')
            ?? 720.0;
        $hanging = $this->numberingIndent($indent, 'hanging')
            ?? $this->numberingIndent($definitionIndent, 'hanging')
            ?? 360.0;
        return ['marker' => $marker, 'left' => $left, 'hanging' => max(180.0, $hanging)];
    }

    private function numberingIndent(?DOMNode $node, string $attribute): ?float
    {
        if (!$node instanceof DOMElement || !$node->hasAttributeNS(self::W, $attribute)) return null;
        return (float) $node->getAttributeNS(self::W, $attribute);
    }

    private function formatListNumber(int $value, string $format): string
    {
        if ($format === 'upperRoman' || $format === 'lowerRoman') {
            $roman = $this->romanNumber(max(1, $value));
            return $format === 'lowerRoman' ? strtolower($roman) : $roman;
        }
        if ($format === 'upperLetter' || $format === 'lowerLetter') {
            $letters = '';
            for ($number = max(1, $value); $number > 0; $number = intdiv($number - 1, 26)) {
                $letters = chr(65 + (($number - 1) % 26)) . $letters;
            }
            return $format === 'lowerLetter' ? strtolower($letters) : $letters;
        }
        return (string) $value;
    }

    private function romanNumber(int $value): string
    {
        $map = [1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD', 100 => 'C', 90 => 'XC',
            50 => 'L', 40 => 'XL', 10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I'];
        $result = '';
        foreach ($map as $number => $roman) {
            while ($value >= $number) { $result .= $roman; $value -= $number; }
        }
        return $result;
    }

    private function tableHasBorders(DOMElement $table): bool
    {
        if ($this->containsActiveBorder($this->xpath, './w:tblPr/w:tblBorders/*', $table)) return true;
        if (!$this->stylesXpath) return false;

        $styleNode = $this->xpath->query('./w:tblPr/w:tblStyle', $table)->item(0);
        $styleId = $styleNode instanceof DOMElement ? $styleNode->getAttributeNS(self::W, 'val') : '';
        $visited = [];
        while ($styleId !== '' && !isset($visited[$styleId])) {
            $visited[$styleId] = true;
            $style = $this->findStyle($styleId);
            if (!$style) break;
            if ($this->containsActiveBorder($this->stylesXpath, './w:tblPr/w:tblBorders/*', $style)) return true;
            $basedOn = $this->stylesXpath->query('./w:basedOn', $style)->item(0);
            $styleId = $basedOn instanceof DOMElement ? $basedOn->getAttributeNS(self::W, 'val') : '';
        }
        return false;
    }

    private function findStyle(string $styleId): ?DOMElement
    {
        if (!$this->stylesXpath) return null;
        foreach ($this->stylesXpath->query('/w:styles/w:style') as $style) {
            if ($style instanceof DOMElement && $style->getAttributeNS(self::W, 'styleId') === $styleId) return $style;
        }
        return null;
    }

    private function containsActiveBorder(DOMXPath $xpath, string $query, DOMElement $context): bool
    {
        foreach ($xpath->query($query, $context) as $border) {
            if (!$border instanceof DOMElement) continue;
            $value = strtolower($border->getAttributeNS(self::W, 'val'));
            if (!in_array($value, ['', 'nil', 'none'], true)) return true;
        }
        return false;
    }

    private function tableCss(DOMElement $table): string
    {
        $styles = [];
        $widthNode = $this->xpath->query('./w:tblPr/w:tblW', $table)->item(0);
        $widthTwips = 0.0;
        if ($widthNode instanceof DOMElement && strtolower($widthNode->getAttributeNS(self::W, 'type')) === 'dxa') {
            $widthTwips = (float) $widthNode->getAttributeNS(self::W, 'w');
        }
        if ($widthTwips <= 0) {
            foreach ($this->xpath->query('./w:tblGrid/w:gridCol', $table) as $column) {
                if ($column instanceof DOMElement) $widthTwips += (float) $column->getAttributeNS(self::W, 'w');
            }
        }
        if ($widthTwips > 0) $styles[] = 'width:' . round($this->twipsToMm($widthTwips), 2) . 'mm';

        $justification = $this->xpath->query('./w:tblPr/w:jc', $table)->item(0);
        $align = $justification instanceof DOMElement
            ? strtolower($justification->getAttributeNS(self::W, 'val'))
            : '';
        if ($align === 'center') {
            $styles[] = 'margin-left:auto';
            $styles[] = 'margin-right:auto';
        } elseif ($align === 'right' || $align === 'end') {
            $styles[] = 'margin-left:auto';
            $styles[] = 'margin-right:0';
        } else {
            $indent = $this->xpath->query('./w:tblPr/w:tblInd', $table)->item(0);
            $indentTwips = $indent instanceof DOMElement ? (float) $indent->getAttributeNS(self::W, 'w') : 0.0;
            $styles[] = 'margin-left:' . round($this->twipsToMm($indentTwips), 2) . 'mm';
            $styles[] = 'margin-right:auto';
        }
        return implode(';', $styles);
    }

    private function tableColumns(DOMElement $table): string
    {
        $columns = [];
        foreach ($this->xpath->query('./w:tblGrid/w:gridCol', $table) as $column) {
            if (!$column instanceof DOMElement) continue;
            $width = (float) $column->getAttributeNS(self::W, 'w');
            $columns[] = '<col' . ($width > 0 ? ' style="width:' . round($this->twipsToMm($width), 2) . 'mm"' : '') . '>';
        }
        return $columns ? '<colgroup>' . implode('', $columns) . '</colgroup>' : '';
    }

    private function cellCss(DOMElement $cell): string
    {
        $vertical = $this->xpath->query('./w:tcPr/w:vAlign', $cell)->item(0);
        if (!$vertical instanceof DOMElement) return '';
        $value = strtolower($vertical->getAttributeNS(self::W, 'val'));
        if ($value === 'center') return 'vertical-align:middle';
        if ($value === 'bottom') return 'vertical-align:bottom';
        return 'vertical-align:top';
    }

    private function paragraphStyle(DOMElement $paragraph): string
    {
        $properties = $this->xpath->query('./w:pPr', $paragraph)->item(0);
        if (!$properties instanceof DOMElement) return '';
        $styles = [];
        $align = $this->xpath->query('./w:jc', $properties)->item(0);
        if ($align instanceof DOMElement) {
            $value = strtolower($align->getAttributeNS(self::W, 'val'));
            $styles[] = 'text-align:' . (in_array($value, ['both', 'distribute'], true) ? 'justify' : $value);
        }
        $indent = $this->xpath->query('./w:ind', $properties)->item(0);
        if ($indent instanceof DOMElement) {
            foreach (['left' => 'margin-left', 'right' => 'margin-right', 'firstLine' => 'text-indent'] as $attr => $css) {
                $value = (float) $indent->getAttributeNS(self::W, $attr);
                if ($value != 0) $styles[] = $css . ':' . round($this->twipsToMm($value), 2) . 'mm';
            }
            $hanging = (float) $indent->getAttributeNS(self::W, 'hanging');
            if ($hanging > 0) $styles[] = 'text-indent:-' . round($this->twipsToMm($hanging), 2) . 'mm';
        }
        $spacing = $this->xpath->query('./w:spacing', $properties)->item(0);
        if ($spacing instanceof DOMElement) {
            $before = (float) $spacing->getAttributeNS(self::W, 'before');
            $after = (float) $spacing->getAttributeNS(self::W, 'after');
            $line = (float) $spacing->getAttributeNS(self::W, 'line');
            if ($before > 0) $styles[] = 'margin-top:' . round($before / 20, 2) . 'pt';
            if ($after >= 0) $styles[] = 'margin-bottom:' . round($after / 20, 2) . 'pt';
            if ($line > 0) $styles[] = 'line-height:' . round($line / 240, 2);
        }
        if ($this->xpath->query('./w:keepNext', $properties)->length) $styles[] = 'page-break-after:avoid';
        return implode(';', $styles);
    }

    private function runStyle(DOMElement $run): string
    {
        $properties = $this->xpath->query('./w:rPr', $run)->item(0);
        if (!$properties instanceof DOMElement) return '';
        $styles = [];
        if ($this->on($properties, 'b')) $styles[] = 'font-weight:bold';
        if ($this->on($properties, 'i')) $styles[] = 'font-style:italic';
        if ($this->on($properties, 'u')) $styles[] = 'text-decoration:underline';
        if ($this->on($properties, 'strike') || $this->on($properties, 'dstrike')) $styles[] = 'text-decoration:line-through';
        $size = $this->xpath->query('./w:sz', $properties)->item(0);
        if ($size instanceof DOMElement) {
            $points = (float) $size->getAttributeNS(self::W, 'val') / 2;
            if ($points > 0) $styles[] = 'font-size:' . $points . 'pt';
        }
        $color = $this->xpath->query('./w:color', $properties)->item(0);
        if ($color instanceof DOMElement) {
            $value = preg_replace('/[^0-9A-F]/i', '', $color->getAttributeNS(self::W, 'val'));
            if (strlen((string) $value) === 6) $styles[] = 'color:#' . $value;
        }
        $vertical = $this->xpath->query('./w:vertAlign', $properties)->item(0);
        if ($vertical instanceof DOMElement) {
            $value = $vertical->getAttributeNS(self::W, 'val');
            if ($value === 'superscript') $styles[] = 'vertical-align:super;font-size:75%';
            elseif ($value === 'subscript') $styles[] = 'vertical-align:sub;font-size:75%';
        }
        return implode(';', $styles);
    }

    private function on(DOMElement $properties, string $name): bool
    {
        $node = $this->xpath->query('./w:' . $name, $properties)->item(0);
        if (!$node instanceof DOMElement) return false;
        return !in_array(strtolower($node->getAttributeNS(self::W, 'val')), ['0', 'false', 'off', 'none', 'nil'], true);
    }

    private function twipsToMm(float $twips): float
    {
        return $twips * 25.4 / 1440;
    }

    private function stylesheet(string $fontFamily): string
    {
        return '<style>
            body { font-family: ' . $fontFamily . ', sans-serif; font-size: 11pt; color: #000; }
            p { margin: 0; padding: 0; line-height: 1.05; }
            .contract-table { border-collapse: collapse; margin-top: 0; margin-bottom: 0; padding: 0; page-break-inside: avoid; }
            .contract-table td { vertical-align: top; padding: 0.35mm 0.8mm; }
            .contract-table.bordered td { border: 0.5pt solid #000; }
            .contract-table p { margin: 0; }
            .contract-table.signature-table td { border: none !important; padding-left: 1.5mm; padding-right: 1.5mm; }
            .contract-table.signature-table tr:first-child td { padding-top: 3mm; padding-bottom: 0.6mm; text-align: center; }
            .contract-table.signature-table tr:last-child td { padding-top: 0.8mm; }
        </style>';
    }
}
