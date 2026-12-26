<?php
declare(strict_types=1);

namespace Models;

/** Conversation entre un membre intéressé (idMembre) et le vendeur, auteur de l'annonce. */
class Conversation extends Entity
{
    private const COLUMNS = ['idConversation', 'idAnnonce', 'idMembre', 'dateCreation', 'dateDernierMessage'];

    private ?int $idConversation;
    private int $idAnnonce;
    private int $idMembre;
    private string $dateCreation;
    private string $dateDernierMessage;

    public function __construct(array $d = [])
    {
        $this->idConversation     = isset($d['idConversation']) ? (int) $d['idConversation'] : null;
        $this->idAnnonce          = (int) ($d['idAnnonce'] ?? 0);
        $this->idMembre           = (int) ($d['idMembre'] ?? 0);
        $this->dateCreation       = (string) ($d['dateCreation'] ?? '');
        $this->dateDernierMessage = (string) ($d['dateDernierMessage'] ?? '');
        $this->extra              = array_diff_key($d, array_flip(self::COLUMNS));
    }

    public function getIdConversation(): ?int       { return $this->idConversation; }
    public function getIdAnnonce(): int             { return $this->idAnnonce; }
    public function getIdMembre(): int              { return $this->idMembre; }
    public function getDateCreation(): string       { return $this->dateCreation; }
    public function getDateDernierMessage(): string { return $this->dateDernierMessage; }

    public function toArray(): array
    {
        return [
            'idConversation'     => $this->idConversation,
            'idAnnonce'          => $this->idAnnonce,
            'idMembre'           => $this->idMembre,
            'dateCreation'       => $this->dateCreation,
            'dateDernierMessage' => $this->dateDernierMessage,
        ] + $this->extra;
    }
}
