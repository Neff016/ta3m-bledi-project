<?php
declare(strict_types=1);

namespace Models;

/** Notification d'un membre. Aucune URL stockée : la page est déduite du type et des identifiants. */
class Notification extends Entity
{
    public const TYPES = [
        'nouvelle_proposition',
        'proposition_acceptee',
        'proposition_refusee',
        'nouveau_message',
        'annonce_signalee',
        'nouvelle_annonce',
    ];

    private const COLUMNS = ['idNotification', 'idUtilisateur', 'type', 'message', 'idAnnonce', 'idConversation', 'lue', 'dateNotification'];

    private ?int $idNotification;
    private int $idUtilisateur;
    private string $type;
    private string $message;
    private int $idAnnonce;
    private ?int $idConversation;
    private bool $lue;
    private string $dateNotification;

    public function __construct(array $d = [])
    {
        $this->idNotification   = isset($d['idNotification']) ? (int) $d['idNotification'] : null;
        $this->idUtilisateur    = (int) ($d['idUtilisateur'] ?? 0);
        $this->type             = (string) ($d['type'] ?? '');
        $this->message          = (string) ($d['message'] ?? '');
        $this->idAnnonce        = (int) ($d['idAnnonce'] ?? 0);
        $this->idConversation   = isset($d['idConversation']) ? (int) $d['idConversation'] : null;
        $this->lue              = (bool) ($d['lue'] ?? false);
        // Date calculée par la base (NOW()).
        $this->dateNotification = (string) ($d['dateNotification'] ?? '');
        $this->extra            = array_diff_key($d, array_flip(self::COLUMNS));
    }

    public function getIdNotification(): ?int   { return $this->idNotification; }
    public function getIdUtilisateur(): int     { return $this->idUtilisateur; }
    public function getType(): string           { return $this->type; }
    public function getMessage(): string        { return $this->message; }
    public function getIdAnnonce(): int         { return $this->idAnnonce; }
    public function getIdConversation(): ?int   { return $this->idConversation; }
    public function isLue(): bool               { return $this->lue; }
    public function getDateNotification(): string { return $this->dateNotification; }

    public function toArray(): array
    {
        return [
            'idNotification'   => $this->idNotification,
            'idUtilisateur'    => $this->idUtilisateur,
            'type'             => $this->type,
            'message'          => $this->message,
            'idAnnonce'        => $this->idAnnonce,
            'idConversation'   => $this->idConversation,
            'lue'              => $this->lue,
            'dateNotification' => $this->dateNotification,
        ] + $this->extra;
    }
}
