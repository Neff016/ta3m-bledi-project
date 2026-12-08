<?php
/*
 * Model : ConnexionQr
 * Une demande de connexion par QR code faite par un ordinateur.
 * Le téléphone d'un utilisateur déjà connecté l'autorise : Utilisateur 1 → * ConnexionQr.
 */
class ConnexionQr
{
    private ?int $id;
    private string $jeton;            // hash SHA-256 du jeton du QR code
    private string $statut;           // EN_ATTENTE, VALIDEE, REFUSEE, UTILISEE
    private ?int $idUtilisateur;
    private ?string $navigateur;
    private ?string $systeme;
    private ?string $ip;
    private string $dateExpiration;

    public function __construct(string $jeton, string $dateExpiration, ?string $navigateur = null, ?string $systeme = null,
                                ?string $ip = null, string $statut = 'EN_ATTENTE', ?int $idUtilisateur = null, ?int $id = null)
    {
        $this->id             = $id;
        $this->jeton          = $jeton;
        $this->statut         = $statut;
        $this->idUtilisateur  = $idUtilisateur;
        $this->navigateur     = $navigateur;
        $this->systeme        = $systeme;
        $this->ip             = $ip;
        $this->dateExpiration = $dateExpiration;
    }

    public function getId(): ?int             { return $this->id; }
    public function getJeton(): string        { return $this->jeton; }
    public function getStatut(): string       { return $this->statut; }
    public function getIdUtilisateur(): ?int  { return $this->idUtilisateur; }
    public function getNavigateur(): ?string  { return $this->navigateur; }
    public function getSysteme(): ?string     { return $this->systeme; }
    public function getIp(): ?string          { return $this->ip; }
    public function getDateExpiration(): string { return $this->dateExpiration; }

    public function setId(?int $id): void              { $this->id = $id; }
    public function setJeton(string $j): void          { $this->jeton = $j; }
    public function setStatut(string $s): void         { $this->statut = $s; }
    public function setIdUtilisateur(?int $id): void   { $this->idUtilisateur = $id; }
    public function setNavigateur(?string $n): void    { $this->navigateur = $n; }
    public function setSysteme(?string $s): void       { $this->systeme = $s; }
    public function setIp(?string $ip): void           { $this->ip = $ip; }
    public function setDateExpiration(string $d): void { $this->dateExpiration = $d; }
}
