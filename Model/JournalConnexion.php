<?php
/*
 * Model : JournalConnexion
 * Une tentative de connexion (réussie ou échouée) : Utilisateur 1 → * JournalConnexion.
 *   methode : MOT_DE_PASSE, CLE_ACCES, GOOGLE ou APPLE
 */
class JournalConnexion
{
    private ?int $id;
    private ?int $idUtilisateur;      // vide si l'email saisi n'existe pas
    private ?string $emailSaisi;
    private string $methode;
    private bool $reussie;
    private ?string $motif;           // raison de l'échec
    private ?string $ip;
    private ?string $navigateur;
    private ?string $systeme;
    private bool $nouvelAppareil;

    public function __construct(?int $idUtilisateur, ?string $emailSaisi, string $methode, bool $reussie,
                                ?string $motif, ?string $ip, ?string $navigateur, ?string $systeme,
                                bool $nouvelAppareil = false, ?int $id = null)
    {
        $this->id             = $id;
        $this->idUtilisateur  = $idUtilisateur;
        $this->emailSaisi     = $emailSaisi;
        $this->methode        = $methode;
        $this->reussie        = $reussie;
        $this->motif          = $motif;
        $this->ip             = $ip;
        $this->navigateur     = $navigateur;
        $this->systeme        = $systeme;
        $this->nouvelAppareil = $nouvelAppareil;
    }

    public function getId(): ?int             { return $this->id; }
    public function getIdUtilisateur(): ?int  { return $this->idUtilisateur; }
    public function getEmailSaisi(): ?string  { return $this->emailSaisi; }
    public function getMethode(): string      { return $this->methode; }
    public function isReussie(): bool         { return $this->reussie; }
    public function getMotif(): ?string       { return $this->motif; }
    public function getIp(): ?string          { return $this->ip; }
    public function getNavigateur(): ?string  { return $this->navigateur; }
    public function getSysteme(): ?string     { return $this->systeme; }
    public function isNouvelAppareil(): bool  { return $this->nouvelAppareil; }

    public function setId(?int $id): void                 { $this->id = $id; }
    public function setIdUtilisateur(?int $id): void      { $this->idUtilisateur = $id; }
    public function setEmailSaisi(?string $e): void       { $this->emailSaisi = $e; }
    public function setMethode(string $m): void           { $this->methode = $m; }
    public function setReussie(bool $r): void             { $this->reussie = $r; }
    public function setMotif(?string $m): void            { $this->motif = $m; }
    public function setIp(?string $ip): void              { $this->ip = $ip; }
    public function setNavigateur(?string $n): void       { $this->navigateur = $n; }
    public function setSysteme(?string $s): void          { $this->systeme = $s; }
    public function setNouvelAppareil(bool $n): void      { $this->nouvelAppareil = $n; }
}
