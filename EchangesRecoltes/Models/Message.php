<?php
declare(strict_types=1);

namespace Models;

/** Un message d'une conversation (table message). */
class Message extends Entity
{
    private const COLUMNS = ['idMessage', 'idConversation', 'idExpediteur', 'contenu', 'dateEnvoi', 'lu'];

    private ?int $idMessage;
    private int $idConversation;
    private int $idExpediteur;
    private string $contenu;
    private string $dateEnvoi;
    private bool $lu;

    public function __construct(array $d = [])
    {
        $this->idMessage      = isset($d['idMessage']) ? (int) $d['idMessage'] : null;
        $this->idConversation = (int) ($d['idConversation'] ?? 0);
        $this->idExpediteur   = (int) ($d['idExpediteur'] ?? 0);
        $this->contenu        = (string) ($d['contenu'] ?? '');
        $this->dateEnvoi      = (string) ($d['dateEnvoi'] ?? '');
        $this->lu             = (bool) ($d['lu'] ?? false);
        $this->extra          = array_diff_key($d, array_flip(self::COLUMNS));
    }

    public function getIdMessage(): ?int     { return $this->idMessage; }
    public function getIdConversation(): int { return $this->idConversation; }
    public function getIdExpediteur(): int   { return $this->idExpediteur; }
    public function getContenu(): string     { return $this->contenu; }
    public function getDateEnvoi(): string   { return $this->dateEnvoi; }
    public function isLu(): bool             { return $this->lu; }

    public function toArray(): array
    {
        return [
            'idMessage'      => $this->idMessage,
            'idConversation' => $this->idConversation,
            'idExpediteur'   => $this->idExpediteur,
            'contenu'        => $this->contenu,
            'dateEnvoi'      => $this->dateEnvoi,
            'lu'             => $this->lu,
        ] + $this->extra;
    }
}
