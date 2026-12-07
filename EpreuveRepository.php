<?php
// EpreuveRepository.php
declare(strict_types=1);

class EpreuveRepository
{
    public function __construct(private PDO $pdo) {}

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT CAST(donnees AS BINARY) AS donnees, lieu, libelle, date FROM epreuve WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }
}
