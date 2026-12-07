<?php
/** Position in the standard seeded bracket; explicit XML slots take precedence. */
function bracketSoloSlot(array $participant, int $size): int
{
    if (isset($participant['slot'])) return (int)$participant['slot'];
    $rank = (int)($participant['rangInitial'] ?? 0);
    if ($rank <= 0 || $size < 2) return 0;
    $fullSize = 2;
    while ($fullSize < max($size, $rank)) $fullSize *= 2;
    $seeds = [1, 2];
    for ($n = 4; $n <= $fullSize; $n *= 2) {
        $next = [];
        foreach ($seeds as $seed) { $next[] = $seed; $next[] = $n + 1 - $seed; }
        $seeds = $next;
    }
    $position = array_search($rank, $seeds, true);
    return intdiv((int)$position, max(1, intdiv($fullSize, $size))) % 2;
}

/** Informations independantes du cadre des participants, pour les deux types d'epreuve. */
function bracketMatchMetadata(array $match): string
{
    $escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    $parts = [];
    if (trim($match['arbitre'] ?? '') !== '') $parts[] = '<span class="match-referee">' . $escape($match['arbitre']) . '</span>';
    if (trim($match['heure'] ?? '') !== '') $parts[] = '<span class="match-time">' . $escape($match['heure']) . '</span>';
    if (trim($match['piste'] ?? '') !== '') $parts[] = '<span class="match-piste">Piste : ' . $escape($match['piste']) . '</span>';
    return $parts ? '<div class="bracket-match-meta">' . implode('', $parts) . '</div>' : '';
}

function bracketScoreLabel(string $status, string $score): string
{
    return match (strtoupper(trim($status))) {
        'V' => 'V' . $score,
        '', 'D', 'N', 'Q' => $score,
        'F', 'MED' => 'MED',
        'A', 'AB', 'ABD' => 'ABD',
        'E', 'X', 'EXC', 'EXCL', 'DSQ' => 'EXC',
        default => strtoupper(trim($status)),
    };
}
function bracketSpecialStatus(string $status): bool
{
    return !in_array(strtoupper(trim($status)), ['', 'V', 'D', 'N', 'Q'], true);
}
