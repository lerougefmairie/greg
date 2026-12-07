<?php
declare(strict_types=1);

/** Rendu d'impression autonome : aucune page web ni ressource distante dans le PDF. */
final class CompetitionPdf
{
    public static function sections(EpreuveParser $parser, array $params): array
    {
        $sections = [];
        foreach (['Classement', 'Inscrits', 'Poules', 'Tableau'] as $mode) {
            $data = $parser->parse($mode);
            foreach ($params['metadata'] ?? [] as $key => $value) {
                if (trim((string)($data[$key] ?? '')) === '') $data[$key] = $value;
            }
            $isTeam = $parser->doctype === 'CompetitionParEquipes';
            ob_start();
            require __DIR__ . '/../templates/pdf/section.php';
            $sections[] = ['mode' => $mode, 'format' => in_array($mode, ['Poules', 'Tableau'], true) ? 'L' : 'P', 'html' => ob_get_clean()];
        }
        return $sections;
    }

    /** Le cache depend des donnees et du code de rendu, pas de l'identifiant seul. */
    public static function cacheKey(string $xml, array $params): string
    {
        $versions = '';
        foreach ([__FILE__, __DIR__ . '/../EpreuveParser.php', __DIR__ . '/../EpreuveParserEquipe.php',
                  __DIR__ . '/../templates/pdf/section.php', __DIR__ . '/../templates/_bracket_helpers.php',
                  __DIR__ . '/../css/greg-pdf.css', __DIR__ . '/../composer.lock'] as $file) {
            $versions .= hash_file('sha256', $file);
        }
        return hash('sha256', $xml . json_encode($params, JSON_UNESCAPED_UNICODE) . $versions);
    }

    public static function generate(EpreuveParser $parser, array $params): string
    {
        $sections = self::sections($parser, $params);
        $mpdf = new \Mpdf\Mpdf([
            'tempDir' => __DIR__ . '/../temp/mpdf', 'mode' => 'utf-8', 'format' => 'A4',
            'use_kwt' => true, 'shrink_tables_to_fit' => 1, 'default_font' => 'dejavusans', 'default_font_size' => 9,
            'margin_top' => 14, 'margin_bottom' => 16, 'margin_left' => 12, 'margin_right' => 12,
        ]);
        $mpdf->SetTitle(($parser->parse('Classement')['titreLong'] ?? '') ?: 'Resultats de competition');
        $mpdf->SetAuthor('GREG');
        $mpdf->SetHTMLFooter('<div style="font-size:8pt;color:#718096;border-top:1px solid #dfe7ef;padding-top:5px">GREG - Resultats de competition <span style="float:right">{PAGENO} / {nbpg}</span></div>');
        $mpdf->WriteHTML(file_get_contents(__DIR__ . '/../css/greg-pdf.css'), \Mpdf\HTMLParserMode::HEADER_CSS);
        foreach ($sections as $i => $section) {
            $mpdf->DefOrientation = $section['format'];
            if ($i > 0) $mpdf->AddPage($section['format']);
            $mpdf->WriteHTML($section['html'], \Mpdf\HTMLParserMode::HTML_BODY);
        }
        return $mpdf->Output('', 'S');
    }
}
