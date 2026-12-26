<?php
declare(strict_types=1);

namespace Models;

class Annonce extends Entity
{
    public const STATUTS = ['active', 'échangée', 'signalée'];

    private const COLUMNS = [
        'idAnnonce', 'idUtilisateur', 'titre', 'categorie', 'produit', 'description', 'quantite',
        'unite', 'echangeSouhaite', 'localisation', 'photo', 'datePublication', 'statut', 'nbSignalements',
    ];

    private ?int $idAnnonce;
    private int $idUtilisateur;
    private string $titre;
    private string $categorie;
    private string $produit;
    private string $description;
    private float $quantite;
    private string $unite;
    private string $echangeSouhaite;
    private string $localisation;
    private string $photo;
    private string $datePublication;
    private string $statut;
    private int $nbSignalements;

    public function __construct(array $d = [])
    {
        $this->idAnnonce       = isset($d['idAnnonce']) ? (int) $d['idAnnonce'] : null;
        $this->idUtilisateur   = (int) ($d['idUtilisateur'] ?? 0);
        $this->titre           = (string) ($d['titre'] ?? '');
        $this->categorie       = (string) ($d['categorie'] ?? 'graines');
        $this->produit         = (string) ($d['produit'] ?? '');
        $this->description     = (string) ($d['description'] ?? '');
        $this->quantite        = (float) ($d['quantite'] ?? 0);
        $this->unite           = (string) ($d['unite'] ?? 'kg');
        $this->echangeSouhaite = (string) ($d['echangeSouhaite'] ?? '');
        $this->localisation    = (string) ($d['localisation'] ?? '');
        $this->photo           = (string) ($d['photo'] ?? '');
        $this->datePublication = (string) ($d['datePublication'] ?? date('Y-m-d H:i:s'));
        $this->statut          = (string) ($d['statut'] ?? 'active');
        $this->nbSignalements  = (int) ($d['nbSignalements'] ?? 0);
        $this->extra           = array_diff_key($d, array_flip(self::COLUMNS));
    }

    public function getIdAnnonce(): ?int        { return $this->idAnnonce; }
    public function getIdUtilisateur(): int     { return $this->idUtilisateur; }
    public function getTitre(): string          { return $this->titre; }
    public function getCategorie(): string      { return $this->categorie; }
    public function getProduit(): string        { return $this->produit; }
    public function getDescription(): string    { return $this->description; }
    public function getQuantite(): float        { return $this->quantite; }
    public function getUnite(): string          { return $this->unite; }
    public function getEchangeSouhaite(): string { return $this->echangeSouhaite; }
    public function getLocalisation(): string   { return $this->localisation; }
    public function getPhoto(): string          { return $this->photo; }
    public function getDatePublication(): string { return $this->datePublication; }
    public function getStatut(): string         { return $this->statut; }
    public function getNbSignalements(): int    { return $this->nbSignalements; }

    public function setTitre(string $v): void           { $this->titre = $v; }
    public function setCategorie(string $v): void       { $this->categorie = $v; }
    public function setProduit(string $v): void         { $this->produit = $v; }
    public function setDescription(string $v): void     { $this->description = $v; }
    public function setQuantite(float $v): void         { $this->quantite = $v; }
    public function setUnite(string $v): void           { $this->unite = $v; }
    public function setEchangeSouhaite(string $v): void { $this->echangeSouhaite = $v; }
    public function setLocalisation(string $v): void    { $this->localisation = $v; }
    public function setPhoto(string $v): void           { $this->photo = $v; }
    public function setStatut(string $v): void          { $this->statut = $v; }

    public function isActive(): bool { return $this->statut === 'active'; }

    public function toArray(): array
    {
        return [
            'idAnnonce'       => $this->idAnnonce,
            'idUtilisateur'   => $this->idUtilisateur,
            'titre'           => $this->titre,
            'categorie'       => $this->categorie,
            'produit'         => $this->produit,
            'description'     => $this->description,
            'quantite'        => $this->quantite,
            'unite'           => $this->unite,
            'echangeSouhaite' => $this->echangeSouhaite,
            'localisation'    => $this->localisation,
            'photo'           => $this->photo,
            'datePublication' => $this->datePublication,
            'statut'          => $this->statut,
            'nbSignalements'  => $this->nbSignalements,
        ] + $this->extra;
    }
}
