<?php
declare(strict_types=1);

class Renderer
{
    private const ALLOWED_MODES = [
        'Classement',
        'Parcours',
        'FicheTireur',
        'Poules',
        'Tableau',
        'Tableaux',
        'Inscrits',
        'Arbitres',
        'Medailles',
        'fff',
    ];

    /**
     * Mappe le doctype XML vers le dossier de templates correspondant.
     */
    private const DOCTYPE_TO_FOLDER = [
        'CompetitionIndividuelle' => 'CompetitionIndividuelle',
        'CompetitionParEquipes'   => 'CompetitionEquipe',
    ];

    public function render(string $doctype, string $mode, array $data, array $params = []): string
    {
        foreach (($params['metadata'] ?? []) as $key => $value) {
            if (trim((string)($data[$key] ?? '')) === '') {
                $data[$key] = $value;
            }
        }

        if (!in_array($mode, self::ALLOWED_MODES, true)) {
            throw new RuntimeException('Mode non autorisé : ' . htmlspecialchars($mode));
        }

        $folder = self::DOCTYPE_TO_FOLDER[$doctype]
            ?? throw new RuntimeException(
                'Doctype non géré : ' . htmlspecialchars($doctype)
            );

        $data['canExportFff'] = in_array($doctype, ['CompetitionIndividuelle', 'CompetitionParEquipes'], true);

        $tplPath = __DIR__ . '/templates/' . $folder . '/' . $mode . '.php';

        if ($mode === 'Arbitres')
            $tplPath = __DIR__ . '/templates/arbitres.php';

        if ($mode === 'Medailles')
            $tplPath = __DIR__ . '/templates/medailles.php';

        if (!is_file($tplPath)) {
            throw new RuntimeException(
                'Template introuvable : templates/' . $folder . '/' . $mode . '.php'
            );
        }

        ob_start();

        (static function (string $_tpl, array $data, array $params): void {
            extract([
                'data'   => $data,
                'params' => $params,
            ]);
            require $_tpl;
        })($tplPath, $data, $params);

        return ob_get_clean();
    }
}
