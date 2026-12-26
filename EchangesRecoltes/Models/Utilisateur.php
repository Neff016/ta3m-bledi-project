<?php
declare(strict_types=1);

namespace Models;

class Utilisateur extends Entity
{
    private int $idUtilisateur;
    private string $nom;
    private string $prenom;
    private string $email;
    private string $role;
    private string $ville;

    public function __construct(array $d = [])
    {
        $this->idUtilisateur = (int) ($d['idUtilisateur'] ?? 0);
        $this->nom           = (string) ($d['nom'] ?? '');
        $this->prenom        = (string) ($d['prenom'] ?? '');
        $this->email         = (string) ($d['email'] ?? '');
        $this->role          = (string) ($d['role'] ?? 'membre');
        $this->ville         = (string) ($d['ville'] ?? '');
        $this->extra         = array_diff_key($d, $this->toArray());   // nbAnnonces, nbPropositions
    }

    public function getIdUtilisateur(): int { return $this->idUtilisateur; }
    public function getNom(): string        { return $this->nom; }
    public function getPrenom(): string     { return $this->prenom; }
    public function getEmail(): string      { return $this->email; }
    public function getRole(): string       { return $this->role; }
    public function getVille(): string      { return $this->ville; }

    public function getNomComplet(): string { return $this->prenom . ' ' . $this->nom; }
    public function isAdmin(): bool         { return $this->role === 'admin'; }

    public function toArray(): array
    {
        return [
            'idUtilisateur' => $this->idUtilisateur,
            'nom'           => $this->nom,
            'prenom'        => $this->prenom,
            'email'         => $this->email,
            'role'          => $this->role,
            'ville'         => $this->ville,
        ];
    }
}
