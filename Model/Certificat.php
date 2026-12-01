<?php
/*
 * Model : Certificat
 * Preuve vérifiable qu'un badge a été obtenu : Attribution 1 → 0..1 Certificat.
 * Le titulaire, le badge et la date sont recopiés : le certificat reste vérifiable
 * même après le retrait du badge (il est alors « révoqué »).
 */
class Certificat
{
    private ?int $id;
    private string $code;             // 12 caractères, imprimé et encodé dans le QR code
    private ?int $idAttribution;
    private ?int $idUtilisateur;
    private string $titulaire;
    private string $badgeNom;
    private int $badgePoints;
    private string $dateObtention;
    private bool $revoque;
    private ?string $motifRevocation;

    public function __construct(string $code, ?int $idAttribution, ?int $idUtilisateur, string $titulaire,
                                string $badgeNom, int $badgePoints, string $dateObtention,
                                bool $revoque = false, ?string $motifRevocation = null, ?int $id = null)
    {
        $this->id              = $id;
        $this->code            = $code;
        $this->idAttribution   = $idAttribution;
        $this->idUtilisateur   = $idUtilisateur;
        $this->titulaire       = $titulaire;
        $this->badgeNom        = $badgeNom;
        $this->badgePoints     = $badgePoints;
        $this->dateObtention   = $dateObtention;
        $this->revoque         = $revoque;
        $this->motifRevocation = $motifRevocation;
    }

    // Statut affiché sur la page publique de vérification
    public function estValide(): bool { return !$this->revoque; }

    public function getId(): ?int                { return $this->id; }
    public function getCode(): string            { return $this->code; }
    public function getIdAttribution(): ?int     { return $this->idAttribution; }
    public function getIdUtilisateur(): ?int     { return $this->idUtilisateur; }
    public function getTitulaire(): string       { return $this->titulaire; }
    public function getBadgeNom(): string        { return $this->badgeNom; }
    public function getBadgePoints(): int        { return $this->badgePoints; }
    public function getDateObtention(): string   { return $this->dateObtention; }
    public function isRevoque(): bool            { return $this->revoque; }
    public function getMotifRevocation(): ?string { return $this->motifRevocation; }

    public function setId(?int $id): void                   { $this->id = $id; }
    public function setCode(string $c): void                { $this->code = $c; }
    public function setIdAttribution(?int $id): void        { $this->idAttribution = $id; }
    public function setIdUtilisateur(?int $id): void        { $this->idUtilisateur = $id; }
    public function setTitulaire(string $t): void           { $this->titulaire = $t; }
    public function setBadgeNom(string $n): void            { $this->badgeNom = $n; }
    public function setBadgePoints(int $p): void            { $this->badgePoints = $p; }
    public function setDateObtention(string $d): void       { $this->dateObtention = $d; }
    public function setRevoque(bool $r): void               { $this->revoque = $r; }
    public function setMotifRevocation(?string $m): void    { $this->motifRevocation = $m; }
}
