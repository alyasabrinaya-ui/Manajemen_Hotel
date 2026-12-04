<?php

namespace App\Support;

use DateTimeInterface;
use RuntimeException;
use ZipArchive;

/**
 * Pembuat file Excel (.xlsx) sederhana tanpa paket tambahan.
 * Hanya membutuhkan ekstensi PHP "zip" (sudah aktif di Laragon).
 *
 * Sel boleh berupa nilai biasa, atau pasangan [nilai, 'nama_gaya'].
 */
class XlsxWriter
{
    /** Nama gaya => nomor gaya di styles.xml. */
    private const GAYA = [
        'normal' => 0,
        'judul' => 1,
        'kepala' => 2,
        'teks' => 3,
        'angka' => 4,
        'rupiah' => 5,
        'tanggal' => 6,
        'waktu' => 7,
        'tebal' => 8,
        'total_label' => 9,
        'total_rupiah' => 10,
        'catatan' => 11,
        'total_angka' => 12,
    ];

    /** @var array<int, array{nama: string, baris: array, lebar: array, beku: int}> */
    private array $sheets = [];

    /**
     * @param  array<int, array<int, mixed>>  $baris  daftar baris, tiap baris daftar sel
     * @param  array<int, float>  $lebar  lebar kolom (karakter), urut dari kolom A
     * @param  int  $bekuBaris  jumlah baris teratas yang dibekukan saat digulir
     */
    public function tambahSheet(string $nama, array $baris, array $lebar = [], int $bekuBaris = 0): static
    {
        $nama = trim(preg_replace('/[\[\]\:\*\?\/\\\\]/', ' ', $nama));
        $nama = mb_substr($nama === '' ? 'Sheet' : $nama, 0, 31);

        $this->sheets[] = ['nama' => $nama, 'baris' => $baris, 'lebar' => $lebar, 'beku' => $bekuBaris];

        return $this;
    }

    public function simpan(string $path): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP "zip" belum aktif, file Excel tidak bisa dibuat.');
        }
        if ($this->sheets === []) {
            throw new RuntimeException('Belum ada sheet yang ditambahkan.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('File Excel gagal dibuat.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->relsUtama());
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->relsWorkbook());
        $zip->addFromString('xl/styles.xml', $this->styles());

        foreach ($this->sheets as $i => $sheet) {
            $zip->addFromString('xl/worksheets/sheet'.($i + 1).'.xml', $this->worksheet($sheet, $i === 0));
        }

        $zip->close();
    }

    private function contentTypes(): string
    {
        $sheets = '';
        foreach ($this->sheets as $i => $_) {
            $sheets .= '<Override PartName="/xl/worksheets/sheet'.($i + 1).'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .$sheets
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function relsUtama(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbook(): string
    {
        $daftar = '';
        foreach ($this->sheets as $i => $sheet) {
            $daftar .= '<sheet name="'.$this->xml($sheet['nama']).'" sheetId="'.($i + 1).'" r:id="rId'.($i + 1).'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$daftar.'</sheets>'
            .'</workbook>';
    }

    private function relsWorkbook(): string
    {
        $rel = '';
        foreach ($this->sheets as $i => $_) {
            $rel .= '<Relationship Id="rId'.($i + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.($i + 1).'.xml"/>';
        }
        $rel .= '<Relationship Id="rId'.(count($this->sheets) + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rel.'</Relationships>';
    }

    private function styles(): string
    {
        $tepi = '<border><left style="thin"><color rgb="FFD9D2C0"/></left><right style="thin"><color rgb="FFD9D2C0"/></right>'
            .'<top style="thin"><color rgb="FFD9D2C0"/></top><bottom style="thin"><color rgb="FFD9D2C0"/></bottom><diagonal/></border>';

        $xf = fn (int $fmt, int $font, int $fill, int $border, string $align = '') => '<xf numFmtId="'.$fmt.'" fontId="'.$font.'" fillId="'.$fill.'" borderId="'.$border.'" xfId="0"'
            .($fmt ? ' applyNumberFormat="1"' : '').($font ? ' applyFont="1"' : '').($fill ? ' applyFill="1"' : '').($border ? ' applyBorder="1"' : '')
            .($align !== '' ? ' applyAlignment="1">'.$align.'</xf>' : '/>');

        $tengah = '<alignment horizontal="center" vertical="center"/>';
        $kanan = '<alignment horizontal="right" vertical="center"/>';
        $kiri = '<alignment horizontal="left" vertical="center" wrapText="1"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="3">'
            .'<numFmt numFmtId="164" formatCode="&quot;Rp&quot;\ #,##0"/>'
            .'<numFmt numFmtId="165" formatCode="dd/mm/yyyy"/>'
            .'<numFmt numFmtId="166" formatCode="dd/mm/yyyy\ hh:mm"/>'
            .'</numFmts>'
            .'<fonts count="5">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="16"/><color rgb="FF14284B"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="10"/><color rgb="FF6B7280"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF14284B"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEFE3C8"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'.$tepi.'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="13">'
            .$xf(0, 0, 0, 0)                                                          // 0 normal
            .$xf(0, 3, 0, 0)                                                          // 1 judul
            .$xf(0, 2, 2, 1, '<alignment horizontal="center" vertical="center" wrapText="1"/>') // 2 kepala
            .$xf(0, 0, 0, 1, $kiri)                                                   // 3 teks
            .$xf(1, 0, 0, 1, $tengah)                                                 // 4 angka
            .$xf(164, 0, 0, 1, $kanan)                                                // 5 rupiah
            .$xf(165, 0, 0, 1, $tengah)                                               // 6 tanggal
            .$xf(166, 0, 0, 1, $tengah)                                               // 7 waktu
            .$xf(0, 1, 0, 0)                                                          // 8 tebal
            .$xf(0, 1, 3, 1, $kiri)                                                   // 9 total_label
            .$xf(164, 1, 3, 1, $kanan)                                                // 10 total_rupiah
            .$xf(0, 4, 0, 0)                                                          // 11 catatan
            .$xf(1, 1, 3, 1, $tengah)                                                 // 12 total_angka
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    /** @param array{nama: string, baris: array, lebar: array, beku: int} $sheet */
    private function worksheet(array $sheet, bool $pertama): string
    {
        $pane = '';
        if ($sheet['beku'] > 0) {
            $pane = '<pane ySplit="'.$sheet['beku'].'" topLeftCell="A'.($sheet['beku'] + 1).'" activePane="bottomLeft" state="frozen"/>'
                .'<selection pane="bottomLeft"/>';
        }

        $kolom = '';
        if ($sheet['lebar'] !== []) {
            $kolom = '<cols>';
            foreach (array_values($sheet['lebar']) as $i => $lebar) {
                $kolom .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.sprintf('%.2F', $lebar).'" customWidth="1"/>';
            }
            $kolom .= '</cols>';
        }

        $data = '';
        foreach (array_values($sheet['baris']) as $r => $baris) {
            $no = $r + 1;
            $sel = '';
            foreach (array_values($baris) as $c => $isi) {
                $sel .= $this->sel($this->kolom($c).$no, $isi);
            }
            $data .= '<row r="'.$no.'">'.$sel.'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            .'<sheetViews><sheetView showGridLines="0" workbookViewId="0"'.($pertama ? ' tabSelected="1"' : '').'>'.$pane.'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .$kolom
            .'<sheetData>'.$data.'</sheetData>'
            .'<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>';
    }

    private function sel(string $alamat, mixed $isi): string
    {
        $gaya = 'normal';
        if (is_array($isi)) {
            [$isi, $gaya] = [$isi[0] ?? null, $isi[1] ?? 'normal'];
        }
        $s = self::GAYA[$gaya] ?? 0;

        if ($isi === null || $isi === '') {
            return '<c r="'.$alamat.'" s="'.$s.'"/>';
        }
        if ($isi instanceof DateTimeInterface) {
            // Waktu dinding (WIB) ke nomor seri tanggal Excel.
            $seri = ($isi->getTimestamp() + $isi->getOffset()) / 86400 + 25569;

            return '<c r="'.$alamat.'" s="'.$s.'"><v>'.sprintf('%.8F', $seri).'</v></c>';
        }
        if (is_int($isi)) {
            return '<c r="'.$alamat.'" s="'.$s.'"><v>'.$isi.'</v></c>';
        }
        if (is_float($isi)) {
            return '<c r="'.$alamat.'" s="'.$s.'"><v>'.sprintf('%.2F', $isi).'</v></c>';
        }

        return '<c r="'.$alamat.'" s="'.$s.'" t="inlineStr"><is><t xml:space="preserve">'.$this->xml((string) $isi).'</t></is></c>';
    }

    /** 0 => A, 25 => Z, 26 => AA ... */
    private function kolom(int $indeks): string
    {
        $huruf = '';
        for ($n = $indeks + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $huruf = chr(65 + ($n - 1) % 26).$huruf;
        }

        return $huruf;
    }

    private function xml(string $teks): string
    {
        $teks = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $teks) ?? '';

        return htmlspecialchars($teks, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}