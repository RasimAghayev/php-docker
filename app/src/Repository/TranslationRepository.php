<?php

namespace App\Repository;

class TranslationRepository extends Repository
{
    public function findForLanguage(int $languageId, string $phrase): ?string
    {
        $stmt = $this->connection->prepare("SELECT translation FROM translation WHERE language_id = :language AND phrase = :phrase");

        $stmt->execute(['language' => $languageId, 'phrase' => $phrase]);

        $translation = $stmt->fetchColumn();

        // fetchColumn() returns false when no row matches; the contract is null for "not found".
        return $translation === false ? null : (string) $translation;
    }
}
