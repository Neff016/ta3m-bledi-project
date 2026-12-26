<?php
declare(strict_types=1);

namespace Models;

class Proposition extends Entity
{
    public const STATUTS = ['en attente', 'acceptée', 'refusée'];

    private const COLUMNS = ['idProposition', 'idAnnonce', 'idUtilisateur', 'offre', 'message', 'dateProposition', 'statut'];

    private ?int $idProposition;
    private int $idAnnonce;
    private int $idUtilisateur;
    private string $offre;
    private string $message;
    private string $dateProposition;
    private string $statut;

    public function __construct(array $d = [])
    {
        $this->idProposition   = isset($d['idProposition']) ? (int) $d['idProposition'] : null;
        $this->idAnnonce       = (int) ($d['idAnnonce'] ?? 0);
        $this->idUtilisateur   = (int) ($d['idUtilisateur'] ?? 0);
        $this->offre           = (string) ($d['offre'] ?? '');
        $this->message         = (string) ($d['message'] ?? '');
        $this->dateProposition = (string) ($d['dateProposition'] ?? date('Y-m-d H:i:s'));
        $this->statut          = (string) ($d['statut'] ?? 'en attente');
        $this->extra           = array_diff_key($d, array_flip(self::COLUMNS));
    }

    public function getIdProposition(): ?int     { return $this->idProposition; }
    public function getIdAnnonce(): int          { return $this->idAnnonce; }
    public function getIdUtilisateur(): int      { return $this->idUtilisateur; }
    public function getOffre(): string           { return $this->offre; }
    public function getMessage(): string         { return $this->message; }
    public function getDateProposition(): string { return $this->dateProposition; }
    public function getStatut(): string          { return $this->statut; }

    public function setOffre(string $v): void   { $this->offre = $v; }
    public function setMessage(string $v): void { $this->message = $v; }
    public function setStatut(string $v): void  { $this->statut = $v; }

    public function isPending(): bool { return $this->statut === 'en attente'; }

    public function toArray(): array
    {
        return [
            'idProposition'   => $this->idProposition,
            'idAnnonce'       => $this->idAnnonce,
            'idUtilisateur'   => $this->idUtilisateur,
            'offre'           => $this->offre,
            'message'         => $this->message,
            'dateProposition' => $this->dateProposition,
            'statut'          => $this->statut,
        ] + $this->extra;
    }
}
