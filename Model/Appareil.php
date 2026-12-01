<?php
/*
 * Model : Appareil
 * Un navigateur reconnu pour un utilisateur : Utilisateur 1 → * Appareil.
 * L'empreinte est le hash SHA-256 d'un cookie aléatoire (on ne garde jamais le cookie lui-même).
 */
class Appareil
{
    private ?int $id;
    private int $idUtilisateur;
    private string $empreinte;
    private string $nom;              // ex : Chrome sur Windows
    private ?string $derniereIp;

    public function __construct(int $idUtilisateur, string $empreinte, string $nom, ?string $derniereIp = null, ?int $id = null)
    {
        $this->id            = $id;
        $this->idUtilisateur = $idUtilisateur;
        $this->empreinte     = $empreinte;
        $this->nom           = $nom;
        $this->derniereIp    = $derniereIp;
    }

    public function getId(): ?int           { return $this->id; }
    public function getIdUtilisateur(): int { return $this->idUtilisateur; }
    public function getEmpreinte(): string  { return $this->empreinte; }
    public function getNom(): string        { return $this->nom; }
    public function getDerniereIp(): ?string { return $this->derniereIp; }

    public function setId(?int $id): void            { $this->id = $id; }
    public function setIdUtilisateur(int $id): void  { $this->idUtilisateur = $id; }
    public function setEmpreinte(string $e): void    { $this->empreinte = $e; }
    public function setNom(string $n): void          { $this->nom = $n; }
    public function setDerniereIp(?string $ip): void { $this->derniereIp = $ip; }
}
