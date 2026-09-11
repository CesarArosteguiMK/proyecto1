<?php

namespace Services;

final class AtlasExpedientesReportService
{
    private const HEADERS = [
        'ID credito',
        'Numero de credito',
        'ID cliente',
        'Cliente',
        'ID gestor',
        'Gestor a cargo',
        'PK sucursal',
        'Sucursal',
        'Etapa',
        'Estatus oferta',
        'Activacion S2Credit',
        'Monto a financiar',
        'Estatus expediente',
        'Origen del cambio',
        'Fecha del estado',
    ];

    private const COLUMNS = [
        'A' => 16,
        'B' => 19,
        'C' => 16,
        'D' => 34,
        'E' => 15,
        'F' => 32,
        'G' => 15,
        'H' => 30,
        'I' => 18,
        'J' => 19,
        'K' => 22,
        'L' => 19,
        'M' => 27,
        'N' => 42,
        'O' => 22,
    ];

    public function crear(iterable $rows, array $filters = []): array
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('El servidor no tiene habilitada la extension para generar Excel.');
        }

        $worksheetPath = tempnam(sys_get_temp_dir(), 'atlas_exp_sheet_');
        $xlsxPath = tempnam(sys_get_temp_dir(), 'atlas_exp_report_');
        if ($worksheetPath === false || $xlsxPath === false) {
            if (is_string($worksheetPath)) {
                @unlink($worksheetPath);
            }
            if (is_string($xlsxPath)) {
                @unlink($xlsxPath);
            }
            throw new \RuntimeException('No se pudo preparar el archivo temporal del reporte.');
        }

        $handle = null;
        try {
            $handle = fopen($worksheetPath, 'wb');
            if ($handle === false) {
                throw new \RuntimeException('No se pudo preparar la hoja del reporte.');
            }

            $this->write($handle, $this->worksheetStart());
            $this->writeMergedRow($handle, 1, 'Reporte historico de expedientes Atlas', 1);
            $this->writeMergedRow($handle, 2, $this->filterDescription($filters), 2);
            $this->writeMergedRow(
                $handle,
                3,
                'Generado por Sparta el ' . date('d/m/Y H:i:s'),
                2
            );
            $this->write($handle, '<row r="4" ht="8" customHeight="1"></row>');
            $this->writeHeaderRow($handle);

            $excelRow = 6;
            $rowCount = 0;
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $this->writeDataRow($handle, $excelRow, $row, ($rowCount % 2) === 1);
                $excelRow++;
                $rowCount++;
                if (($rowCount % 2000) === 0) {
                    fflush($handle);
                }
            }

            $lastRow = max(5, $excelRow - 1);
            $this->write($handle, $this->worksheetEnd($lastRow));
            fclose($handle);
            $handle = null;

            @unlink($xlsxPath);
            $zip = new \ZipArchive();
            if ($zip->open($xlsxPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('No se pudo ensamblar el archivo Excel.');
            }

            $this->addXml($zip, '[Content_Types].xml', $this->contentTypes());
            $this->addXml($zip, '_rels/.rels', $this->rootRelationships());
            $this->addXml($zip, 'docProps/app.xml', $this->appProperties());
            $this->addXml($zip, 'docProps/core.xml', $this->coreProperties());
            $this->addXml($zip, 'xl/workbook.xml', $this->workbook());
            $this->addXml($zip, 'xl/_rels/workbook.xml.rels', $this->workbookRelationships());
            $this->addXml($zip, 'xl/styles.xml', $this->styles());
            $this->addXml($zip, 'xl/tables/table1.xml', $this->table($lastRow));
            $this->addXml(
                $zip,
                'xl/worksheets/_rels/sheet1.xml.rels',
                $this->worksheetRelationships()
            );
            if (!$zip->addFile($worksheetPath, 'xl/worksheets/sheet1.xml')) {
                $zip->close();
                throw new \RuntimeException('No se pudo incorporar la informacion al archivo Excel.');
            }
            if (!$zip->close()) {
                throw new \RuntimeException('No se pudo finalizar el archivo Excel.');
            }

            @unlink($worksheetPath);
            return ['path' => $xlsxPath, 'rows' => $rowCount];
        } catch (\Throwable $e) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            @unlink($worksheetPath);
            @unlink($xlsxPath);
            throw $e;
        }
    }

    private function worksheetStart(): string
    {
        $columns = '';
        $index = 1;
        foreach (self::COLUMNS as $width) {
            $columns .= sprintf(
                '<col min="%d" max="%d" width="%s" customWidth="1"/>',
                $index,
                $index,
                $width
            );
            $index++;
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView workbookViewId="0" showGridLines="0">'
            . '<pane ySplit="5" topLeftCell="A6" activePane="bottomLeft" state="frozen"/>'
            . '<selection pane="bottomLeft" activeCell="A6" sqref="A6"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="20"/>'
            . '<cols>' . $columns . '</cols><sheetData>';
    }

    private function worksheetEnd(int $lastRow): string
    {
        return '</sheetData>'
            . '<mergeCells count="3">'
            . '<mergeCell ref="A1:O1"/><mergeCell ref="A2:O2"/><mergeCell ref="A3:O3"/>'
            . '</mergeCells>'
            . '<pageMargins left="0.25" right="0.25" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
            . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0" paperSize="9"/>'
            . '<tableParts count="1"><tablePart r:id="rId1"/></tableParts>'
            . '</worksheet>';
    }

    private function writeMergedRow($handle, int $row, string $text, int $style): void
    {
        $height = $row === 1 ? 30 : 20;
        $xml = sprintf('<row r="%d" ht="%d" customHeight="1">', $row, $height);
        foreach (array_keys(self::COLUMNS) as $index => $column) {
            $xml .= $this->stringCell(
                $column . $row,
                $index === 0 ? $text : '',
                $style
            );
        }
        $this->write($handle, $xml . '</row>');
    }

    private function writeHeaderRow($handle): void
    {
        $xml = '<row r="5" ht="30" customHeight="1">';
        foreach (self::HEADERS as $index => $header) {
            $xml .= $this->stringCell($this->columnName($index + 1) . '5', $header, 3);
        }
        $this->write($handle, $xml . '</row>');
    }

    private function writeDataRow($handle, int $rowNumber, array $row, bool $alternate): void
    {
        $bodyStyle = $alternate ? 5 : 4;
        $currencyStyle = $alternate ? 7 : 6;
        $values = [
            ['number', $row['credito_id'] ?? null, $bodyStyle],
            ['string', $row['numero_credito'] ?? '', $bodyStyle],
            ['string', $row['cliente_id'] ?? '', $bodyStyle],
            ['string', $row['cliente_nombre'] ?? '', $bodyStyle],
            ['number', $row['gestor_persona_id'] ?? null, $bodyStyle],
            ['string', $row['gestor_nombre'] ?? '', $bodyStyle],
            ['number', $row['fk_sucursal'] ?? null, $bodyStyle],
            ['string', $row['sucursal'] ?? '', $bodyStyle],
            ['string', $row['etapa_credito'] ?? '', $bodyStyle],
            ['string', $row['oferta_estatus'] ?? '', $bodyStyle],
            ['string', $this->formatDate($row['fecha_activacion_s2'] ?? null), $bodyStyle],
            ['number', $row['monto_financiar'] ?? 0, $currencyStyle],
            ['string', $this->statusLabel($row), $bodyStyle],
            ['string', $this->originLabel($row['origen_cambio'] ?? null), $bodyStyle],
            ['string', $this->formatDate($row['fecha_estado'] ?? null), $bodyStyle],
        ];

        $xml = sprintf('<row r="%d" ht="24" customHeight="1">', $rowNumber);
        foreach ($values as $index => [$type, $value, $style]) {
            $cell = $this->columnName($index + 1) . $rowNumber;
            $xml .= $type === 'number'
                ? $this->numberCell($cell, $value, $style)
                : $this->stringCell($cell, (string)$value, $style);
        }
        $this->write($handle, $xml . '</row>');
    }

    private function stringCell(string $cell, string $value, int $style): string
    {
        return sprintf(
            '<c r="%s" s="%d" t="inlineStr"><is><t xml:space="preserve">%s</t></is></c>',
            $cell,
            $style,
            $this->xml($value)
        );
    }

    private function numberCell(string $cell, $value, int $style): string
    {
        if ($value === null || $value === '') {
            return $this->stringCell($cell, '', $style);
        }
        $number = is_numeric($value) ? (float)$value : 0.0;
        return sprintf(
            '<c r="%s" s="%d"><v>%s</v></c>',
            $cell,
            $style,
            rtrim(rtrim(sprintf('%.2F', $number), '0'), '.')
        );
    }

    private function filterDescription(array $filters): string
    {
        $parts = [];
        $start = trim((string)($filters['fecha_inicio'] ?? ''));
        $end = trim((string)($filters['fecha_fin'] ?? ''));
        if ($start !== '' || $end !== '') {
            $parts[] = 'Activacion: ' . ($start !== '' ? $start : 'inicio')
                . ' a ' . ($end !== '' ? $end : 'hoy');
        }

        $status = strtolower(trim((string)($filters['estatus'] ?? '')));
        if ($status !== '') {
            $parts[] = 'Estatus: ' . $this->statusLabel(['estatus' => $status]);
        }
        if ((int)($filters['fk_sucursal'] ?? 0) > 0) {
            $parts[] = 'Sucursal PK: ' . (int)$filters['fk_sucursal'];
        }
        if ((int)($filters['gestor_persona_id'] ?? 0) > 0) {
            $parts[] = 'Gestor ID persona: ' . (int)$filters['gestor_persona_id'];
        }

        $origin = strtolower(trim((string)($filters['origen_cambio'] ?? '')));
        if ($origin !== '') {
            $parts[] = 'Origen: ' . $this->originLabel($origin);
        }
        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $parts[] = 'Busqueda: ' . $search;
        }

        return $parts === []
            ? 'Sin filtros: todo el historico consultado'
            : 'Filtros aplicados: ' . implode(' | ', $parts);
    }

    private function statusLabel(array $row): string
    {
        $stored = trim((string)($row['estatus_label'] ?? ''));
        if ($stored !== '') {
            return $stored;
        }
        $labels = [
            'pendiente' => 'Pendiente',
            'entregado' => 'Recolectado',
            'no_entregado' => 'No recolectado',
            'incidencia' => 'Incidencia',
            'en_corporativo' => 'Expediente en corporativo',
        ];
        $status = strtolower(trim((string)($row['estatus'] ?? '')));
        return $labels[$status] ?? ($status !== '' ? $status : 'Pendiente');
    }

    private function originLabel($value): string
    {
        $labels = [
            'sparta_layout' => 'Cambio realizado mediante carga de layout',
            'app_movil' => 'Actualizado desde la app movil',
            'sparta_manual' => 'Actualizado desde Sparta',
            'legacy' => 'Registro historico',
        ];
        $origin = strtolower(trim((string)($value ?? '')));
        if ($origin === '') {
            $origin = 'legacy';
        }
        return $labels[$origin] ?? $origin;
    }

    private function formatDate($value): string
    {
        $text = trim((string)($value ?? ''));
        if ($text === '') {
            return '';
        }
        try {
            return (new \DateTimeImmutable($text))->format('d/m/Y H:i:s');
        } catch (\Throwable $e) {
            return str_replace('T', ' ', $text);
        }
    }

    private function table(int $lastRow): string
    {
        $columns = '';
        foreach (self::HEADERS as $index => $header) {
            $columns .= sprintf(
                '<tableColumn id="%d" name="%s"/>',
                $index + 1,
                $this->xml($header)
            );
        }
        $reference = 'A5:O' . $lastRow;

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<table xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'id="1" name="ExpedientesAtlas" displayName="ExpedientesAtlas" ref="' . $reference . '" totalsRowShown="0">'
            . '<autoFilter ref="' . $reference . '"/>'
            . '<tableColumns count="' . count(self::HEADERS) . '">' . $columns . '</tableColumns>'
            . '<tableStyleInfo name="TableStyleMedium4" showFirstColumn="0" showLastColumn="0" '
            . 'showRowStripes="1" showColumnStripes="0"/>'
            . '</table>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="&quot;$&quot;#,##0.00"/></numFmts>'
            . '<fonts count="4">'
            . '<font><sz val="11"/><name val="Aptos"/><family val="2"/></font>'
            . '<font><b/><sz val="16"/><color rgb="FFFFFFFF"/><name val="Aptos Display"/></font>'
            . '<font><i/><sz val="10"/><color rgb="FF64748B"/><name val="Aptos"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Aptos"/></font>'
            . '</fonts>'
            . '<fills count="5">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF26344E"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF2F8EE"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF70AD47"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFD9EAD3"/></left>'
            . '<right style="thin"><color rgb="FFD9EAD3"/></right>'
            . '<top style="thin"><color rgb="FFD9EAD3"/></top>'
            . '<bottom style="thin"><color rgb="FFD9EAD3"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="8">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '<dxfs count="0"/>'
            . '<tableStyles count="0" defaultTableStyle="TableStyleMedium4" defaultPivotStyle="PivotStyleLight16"/>'
            . '</styleSheet>';
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/tables/table1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.table+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            . '</Types>';
    }

    private function rootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            . '</Relationships>';
    }

    private function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xml:space="preserve" xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<fileVersion appName="xl" lastEdited="4" lowestEdited="4" rupBuild="4505"/>'
            . '<workbookPr codeName="ThisWorkbook"/>'
            . '<bookViews><workbookView activeTab="0" autoFilterDateGrouping="true" firstSheet="0" '
            . 'minimized="false" showHorizontalScroll="true" showSheetTabs="true" '
            . 'showVerticalScroll="true" tabRatio="600" visibility="visible"/></bookViews>'
            . '<sheets><sheet name="Historico expedientes" sheetId="1" r:id="rId1"/></sheets>'
            . '<definedNames/>'
            . '<calcPr calcId="999999" calcMode="auto" calcCompleted="1" '
            . 'fullCalcOnLoad="0" forceFullCalc="0"/></workbook>';
    }

    private function workbookRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function worksheetRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/table" Target="../tables/table1.xml"/>'
            . '</Relationships>';
    }

    private function appProperties(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" '
            . 'xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
            . '<Application>Sparta Atlas</Application><DocSecurity>0</DocSecurity><ScaleCrop>false</ScaleCrop>'
            . '<HeadingPairs><vt:vector size="2" baseType="variant"><vt:variant><vt:lpstr>Hojas de calculo</vt:lpstr></vt:variant>'
            . '<vt:variant><vt:i4>1</vt:i4></vt:variant></vt:vector></HeadingPairs>'
            . '<TitlesOfParts><vt:vector size="1" baseType="lpstr"><vt:lpstr>Historico expedientes</vt:lpstr></vt:vector></TitlesOfParts>'
            . '<Company>Maxikash</Company><LinksUpToDate>false</LinksUpToDate><SharedDoc>false</SharedDoc>'
            . '<HyperlinksChanged>false</HyperlinksChanged><AppVersion>1.0</AppVersion></Properties>';
    }

    private function coreProperties(): string
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" '
            . 'xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" '
            . 'xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            . '<dc:creator>Sparta Atlas</dc:creator><cp:lastModifiedBy>Sparta Atlas</cp:lastModifiedBy>'
            . '<dc:title>Reporte historico de expedientes Atlas</dc:title>'
            . '<dc:subject>Expedientes filtrados en Sparta</dc:subject>'
            . '<dcterms:created xsi:type="dcterms:W3CDTF">' . $now . '</dcterms:created>'
            . '<dcterms:modified xsi:type="dcterms:W3CDTF">' . $now . '</dcterms:modified>'
            . '</cp:coreProperties>';
    }

    private function addXml(\ZipArchive $zip, string $path, string $contents): void
    {
        if (!$zip->addFromString($path, $contents)) {
            throw new \RuntimeException('No se pudo construir el componente ' . $path . ' del Excel.');
        }
    }

    private function write($handle, string $contents): void
    {
        $length = strlen($contents);
        $written = 0;
        while ($written < $length) {
            $result = fwrite($handle, substr($contents, $written));
            if ($result === false || $result === 0) {
                throw new \RuntimeException('No se pudo escribir el reporte de expedientes.');
            }
            $written += $result;
        }
    }

    private function xml(string $value): string
    {
        if (!mb_check_encoding($value, 'UTF-8')) {
            $converted = @iconv('UTF-8', 'UTF-8//IGNORE', $value);
            $value = is_string($converted) ? $converted : '';
        }
        $clean = preg_replace(
            '/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]/u',
            '',
            $value
        );
        return htmlspecialchars((string)$clean, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function columnName(int $index): string
    {
        $name = '';
        while ($index > 0) {
            $index--;
            $name = chr(65 + ($index % 26)) . $name;
            $index = intdiv($index, 26);
        }
        return $name;
    }
}
