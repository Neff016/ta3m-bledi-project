<?php
/*
 * Controller : Utilisateur
 * Inscription, connexion (session unique), profil, mot de passe oublié par code,
 * gestion admin (CRUD, blocage, suppression).
 * Toutes les requêtes sont préparées (PDO).
 */
require_once __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../Model/Utilisateur.php';

class UtilisateurController
{
    public const ROLES   = ['AGRICULTEUR' => 'Agriculteur', 'ADMIN' => 'Admin'];
    public const STATUTS = ['ACTIF' => 'Actif', 'BLOQUE' => 'Bloqué'];   // 'SUPPRIME' : compte supprimé par l'admin

    // Mot de passe oublié : code à 6 chiffres
    public const CODE_DUREE_MINUTES = 15;
    public const CODE_ESSAIS_MAX    = 5;

    /* =========================================================
     *  LECTURE
     * ========================================================= */

    // Les comptes supprimés n'apparaissent plus dans la liste
    public function listUtilisateurs(string $recherche = ''): array
    {
        $sql = "SELECT id, nom, prenom, email, telephone, role, statut, dateInscription
                FROM utilisateur
                WHERE statut <> 'SUPPRIME'";
        $params = [];
        if ($recherche !== '') {
            $sql .= " AND (nom LIKE :q1 OR prenom LIKE :q2 OR email LIKE :q3)";
            $like = '%' . $recherche . '%';
            $params = ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        $sql .= " ORDER BY id DESC";
        $req = config::getConnexion()->prepare($sql);
        $req->execute($params);
        return $req->fetchAll();
    }

    // Retourne aussi les comptes supprimés (pour pouvoir afficher "compte supprimé")
    public function getUtilisateur(int $id)
    {
        $req = config::getConnexion()->prepare("SELECT * FROM utilisateur WHERE id = :id");
        $req->execute(['id' => $id]);
        return $req->fetch();
    }

    // Compte existant et NON supprimé (sinon false)
    public function getUtilisateurActif(int $id)
    {
        $user = $this->getUtilisateur($id);
        return ($user && $user['statut'] !== 'SUPPRIME') ? $user : false;
    }

    public function getByEmail(string $email)
    {
        $req = config::getConnexion()->prepare("SELECT * FROM utilisateur WHERE email = :email");
        $req->execute(['email' => $email]);
        return $req->fetch();
    }

    // L'email est-il déjà pris (par quelqu'un d'autre que $exceptId) ?
    public function emailExiste(string $email, ?int $exceptId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM utilisateur WHERE email = :email";
        $params = ['email' => $email];
        if ($exceptId !== null) {
            $sql .= " AND id <> :id";
            $params['id'] = $exceptId;
        }
        $req = config::getConnexion()->prepare($sql);
        $req->execute($params);
        return (int) $req->fetchColumn() > 0;
    }

    /* =========================================================
     *  AJOUT / MODIFICATION
     * ========================================================= */

    public function addUtilisateur(Utilisateur $u): int
    {
        $sql = "INSERT INTO utilisateur (nom, prenom, email, telephone, motDePasse, role, statut)
                VALUES (:nom, :prenom, :email, :telephone, :motDePasse, :role, :statut)";
        $pdo = config::getConnexion();
        $req = $pdo->prepare($sql);
        $req->execute([
            'nom'        => $u->getNom(),
            'prenom'     => $u->getPrenom(),
            'email'      => $u->getEmail(),
            'telephone'  => $u->getTelephone(),
            'motDePasse' => $u->getMotDePasse(),
            'role'       => $u->getRole(),
            'statut'     => $u->getStatut(),
        ]);
        return (int) $pdo->lastInsertId();
    }

    // Modifie les informations (pas le mot de passe, pas la photo)
    public function updateUtilisateur(Utilisateur $u): void
    {
        $sql = "UPDATE utilisateur
                SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone,
                    role = :role, statut = :statut
                WHERE id = :id AND statut <> 'SUPPRIME'";
        $req = config::getConnexion()->prepare($sql);
        $req->execute([
            'nom'       => $u->getNom(),
            'prenom'    => $u->getPrenom(),
            'email'     => $u->getEmail(),
            'telephone' => $u->getTelephone(),
            'role'      => $u->getRole(),
            'statut'    => $u->getStatut(),
            'id'        => $u->getId(),
        ]);
    }

    // Change le mot de passe et annule tout code de réinitialisation en cours
    public function updateMotDePasse(int $id, string $motDePasseClair): void
    {
        $req = config::getConnexion()->prepare(
            "UPDATE utilisateur
             SET motDePasse = :mdp, motDePasseDefini = 1, resetToken = NULL, resetExpiration = NULL, resetTentatives = 0,
                 echecsConnexion = 0, verrouilleJusqua = NULL
             WHERE id = :id"
        );
        $req->execute(['mdp' => password_hash($motDePasseClair, PASSWORD_DEFAULT), 'id' => $id]);
    }

    /* =========================================================
     *  COMPTES LIÉS (Google, Apple) ET CONSENTEMENT (RGPD)
     * ========================================================= */

    public const FOURNISSEURS = ['google' => 'Google', 'apple' => 'Apple'];

    private static function colonneFournisseur(string $fournisseur): string
    {
        return match ($fournisseur) {
            'google' => 'googleId',
            'apple'  => 'appleId',
            default  => throw new InvalidArgumentException('Fournisseur inconnu'),
        };
    }

    public function getByFournisseur(string $fournisseur, string $sub)
    {
        $req = config::getConnexion()->prepare("SELECT * FROM utilisateur WHERE " . self::colonneFournisseur($fournisseur) . " = :s");
        $req->execute(['s' => $sub]);
        return $req->fetch();
    }

    public function lierFournisseur(int $id, string $fournisseur, string $sub): void
    {
        config::getConnexion()->prepare("UPDATE utilisateur SET " . self::colonneFournisseur($fournisseur) . " = :s WHERE id = :id")
            ->execute(['s' => $sub, 'id' => $id]);
    }

    public function dissocierFournisseur(int $id, string $fournisseur): void
    {
        config::getConnexion()->prepare("UPDATE utilisateur SET " . self::colonneFournisseur($fournisseur) . " = NULL WHERE id = :id")
            ->execute(['id' => $id]);
    }

    /**
     * Règle métier : on ne peut pas retirer le dernier moyen de connexion.
     * Dissocier Google/Apple est permis seulement s'il reste un mot de passe choisi,
     * un autre fournisseur lié ou une clé d'accès (Face ID).
     */
    public function peutDissocier(array $user, string $fournisseur, int $nbPasskeys): bool
    {
        $autre = $fournisseur === 'google' ? $user['appleId'] : $user['googleId'];
        return (int) $user['motDePasseDefini'] === 1 || !empty($autre) || $nbPasskeys > 0;
    }

    // Nouveau compte créé avec Google ou Apple (pas de mot de passe choisi : un mot de passe aléatoire est rangé)
    public function creerDepuisFournisseur(string $fournisseur, string $sub, string $email, string $prenom, string $nom): int
    {
        $u = new Utilisateur($nom, $prenom, $email, '', password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT));
        $id = $this->addUtilisateur($u);
        config::getConnexion()->prepare(
            "UPDATE utilisateur SET " . self::colonneFournisseur($fournisseur) . " = :s, motDePasseDefini = 0, dateConsentement = NOW() WHERE id = :id"
        )->execute(['s' => $sub, 'id' => $id]);
        return $id;
    }

    public function enregistrerConsentement(int $id): void
    {
        config::getConnexion()->prepare("UPDATE utilisateur SET dateConsentement = NOW() WHERE id = :id")->execute(['id' => $id]);
    }

    /* =========================================================
     *  RGPD : export de toutes les données d'un utilisateur
     *  (jamais de mot de passe haché, de jeton ni d'empreinte d'appareil)
     * ========================================================= */
    public function exporterDonnees(int $id): array
    {
        $pdo  = config::getConnexion();
        $user = $this->getUtilisateur($id);
        if (!$user) {
            return [];
        }
        $requete = function (string $sql) use ($pdo, $id): array {
            try {
                $req = $pdo->prepare($sql);
                $req->execute(['id' => $id]);
                return $req->fetchAll();
            } catch (PDOException $e) {
                return [];   // table d'un autre module pas encore importée
            }
        };

        return [
            'export' => [
                'site'        => 'Taam Bledi',
                'date'        => date('c'),
                'description' => "Copie de toutes les données personnelles liées à votre compte (droit d'accès et de portabilité).",
            ],
            'profil' => [
                'nom'               => $user['nom'],
                'prenom'            => $user['prenom'],
                'email'             => $user['email'],
                'telephone'         => $user['telephone'],
                'role'              => $user['role'],
                'statut'            => $user['statut'],
                'photo'             => $user['photo'],
                'dateInscription'   => $user['dateInscription'],
                'derniereConnexion' => $user['derniereConnexion'],
                'dateConsentement'  => $user['dateConsentement'] ?? null,
                'motDePasseDefini'  => (int) ($user['motDePasseDefini'] ?? 1) === 1,
                'compteGoogleLie'   => !empty($user['googleId']),
                'compteAppleLie'    => !empty($user['appleId']),
            ],
            'badges' => $requete("SELECT b.nom, b.description, b.points, ub.dateAttribution, ub.motif
                                  FROM utilisateur_badge ub JOIN badge b ON b.id = ub.idBadge
                                  WHERE ub.idUtilisateur = :id ORDER BY ub.dateAttribution"),
            'certificats' => $requete("SELECT code, badgeNom, badgePoints, dateObtention, dateDelivrance, revoque, dateRevocation, motifRevocation
                                       FROM certificat WHERE idUtilisateur = :id ORDER BY dateDelivrance"),
            'terrains' => $requete("SELECT * FROM terrain WHERE idUtilisateur = :id ORDER BY id"),
            'recoltes' => $requete("SELECT r.* FROM recolte r JOIN terrain t ON t.id = r.idTerrain
                                    WHERE t.idUtilisateur = :id ORDER BY r.id"),
            'clesAcces' => $requete("SELECT nom, dateCreation, derniereUtilisation FROM passkey WHERE idUtilisateur = :id ORDER BY dateCreation"),
            'appareils' => $requete("SELECT nom, derniereIp, premiereConnexion, derniereConnexion FROM appareil WHERE idUtilisateur = :id ORDER BY derniereConnexion DESC"),
            'journalConnexions' => $requete("SELECT dateConnexion, methode, reussie, motif, ip, navigateur, systeme, nouvelAppareil
                                             FROM journal_connexion WHERE idUtilisateur = :id ORDER BY dateConnexion DESC"),
        ];
    }

    public function updatePhoto(int $id, ?string $photo): void
    {
        $req = config::getConnexion()->prepare("UPDATE utilisateur SET photo = :photo WHERE id = :id");
        $req->execute(['photo' => $photo, 'id' => $id]);
    }

    public function changerStatut(int $id, string $statut): bool
    {
        $req = config::getConnexion()->prepare(
            "UPDATE utilisateur SET statut = :statut WHERE id = :id AND statut <> 'SUPPRIME'"
        );
        $req->execute(['statut' => $statut, 'id' => $id]);
        return $req->rowCount() > 0;
    }

    /* =========================================================
     *  SUPPRESSION (par l'admin)
     *  Le compte n'est pas effacé de la table : il passe au statut 'SUPPRIME'
     *  pour que l'utilisateur voie "Votre compte a été supprimé" s'il essaie d'y accéder.
     *  Ses données (terrains, récoltes, badges, photo, mot de passe) sont effacées.
     * ========================================================= */

    // Suppression "corbeille" : le compte est désactivé mais ses données sont gardées,
    // pour que l'administrateur puisse le restaurer avec le bouton « Restaurer ».
    public function deleteUtilisateur(int $id): bool
    {
        $req = config::getConnexion()->prepare(
            "UPDATE utilisateur
             SET statut = 'SUPPRIME', dateSuppression = NOW(), sessionToken = NULL,
                 resetToken = NULL, resetExpiration = NULL, resetTentatives = 0
             WHERE id = :id AND statut <> 'SUPPRIME'"
        );
        $req->execute(['id' => $id]);
        return $req->rowCount() > 0;
    }

    // Restaurer un compte supprimé : il redevient actif avec toutes ses données
    public function restaurerUtilisateur(int $id): bool
    {
        $req = config::getConnexion()->prepare(
            "UPDATE utilisateur SET statut = 'ACTIF', dateSuppression = NULL
             WHERE id = :id AND statut = 'SUPPRIME'"
        );
        $req->execute(['id' => $id]);
        return $req->rowCount() > 0;
    }

    // Liste des comptes supprimés (corbeille du Back Office)
    public function listUtilisateursSupprimes(): array
    {
        return config::getConnexion()->query(
            "SELECT id, nom, prenom, email, role, dateSuppression
             FROM utilisateur WHERE statut = 'SUPPRIME'
             ORDER BY dateSuppression DESC"
        )->fetchAll();
    }

    // Un compte supprimé (pour le restaurer)
    public function getUtilisateurSupprime(int $id)
    {
        $req = config::getConnexion()->prepare("SELECT * FROM utilisateur WHERE id = :id AND statut = 'SUPPRIME'");
        $req->execute(['id' => $id]);
        return $req->fetch();
    }

    /* =========================================================
     *  CONNEXION + SESSION UNIQUE
     * ========================================================= */

    /**
     * Connexion par email + mot de passe.
     * Retourne ['ok' => true, 'user' => [...]] ou ['ok' => false, 'erreur' => '...'].
     * Chaque échec est noté dans le journal de sécurité ; au 5e mot de passe faux à la suite,
     * le compte est verrouillé 15 minutes (SecuriteController).
     */
    public function connecter(string $email, string $motDePasse): array
    {
        require_once __DIR__ . '/SecuriteController.php';
        $securite = new SecuriteController();
        $user = $this->getByEmail($email);
        $echec = fn(string $motif, string $message) =>
            ['ok' => false, 'erreur' => $securite->enregistrerEchec($user ?: null, $email, 'MOT_DE_PASSE', $motif, $message)];

        if ($user && $user['statut'] === 'SUPPRIME') {
            return $echec('COMPTE_SUPPRIME', 'Ce compte a été supprimé.');
        }
        if ($user && ($minutes = SecuriteController::minutesVerrou($user)) > 0) {
            return $echec('COMPTE_VERROUILLE', "Trop d’essais : ce compte est verrouillé encore $minutes minute(s). "
                                             . 'Vous pouvez vous connecter avec un code reçu par email.');
        }
        // Même message si l'email n'existe pas ou si le mot de passe est faux (sécurité)
        if (!$user) {
            return $echec('EMAIL_INCONNU', 'Email ou mot de passe incorrect.');
        }
        if (!password_verify($motDePasse, $user['motDePasse'])) {
            return $echec('MOT_DE_PASSE_INCORRECT', 'Email ou mot de passe incorrect.');
        }
        if ($user['statut'] === 'BLOQUE') {
            return $echec('COMPTE_BLOQUE', "Votre compte est bloqué. Contactez l'administrateur.");
        }
        return ['ok' => true, 'user' => $user];
    }

    // Crée un nouveau jeton de session : toute autre session de ce compte devient invalide
    public function ouvrirSession(int $id): string
    {
        $jeton = bin2hex(random_bytes(32));
        $req = config::getConnexion()->prepare("UPDATE utilisateur SET sessionToken = :t WHERE id = :id");
        $req->execute(['t' => hash('sha256', $jeton), 'id' => $id]);
        return $jeton;
    }

    public function fermerSession(int $id, string $jeton): void
    {
        // Seulement si c'est bien la session active (ne déconnecte pas l'autre appareil)
        $req = config::getConnexion()->prepare(
            "UPDATE utilisateur SET sessionToken = NULL WHERE id = :id AND sessionToken = :t"
        );
        $req->execute(['id' => $id, 't' => hash('sha256', $jeton)]);
    }

    // Vérifie à chaque page protégée que la session est toujours valide
    public function validerSession(int $id, string $jeton): array
    {
        $user = $this->getUtilisateur($id);
        if (!$user) {
            return ['ok' => false, 'message' => "Session incorrecte : ce compte n'existe plus."];
        }
        if ($user['statut'] === 'SUPPRIME') {
            return ['ok' => false, 'message' => "Votre compte a été supprimé par l'administrateur."];
        }
        if ($user['statut'] === 'BLOQUE') {
            return ['ok' => false, 'message' => "Votre compte a été bloqué par l'administrateur."];
        }
        if ($jeton === '' || empty($user['sessionToken']) || !hash_equals($user['sessionToken'], hash('sha256', $jeton))) {
            return ['ok' => false, 'message' => 'Session incorrecte : votre compte a été ouvert sur un autre navigateur ou appareil. Vous avez été déconnecté.'];
        }
        return ['ok' => true, 'message' => ''];
    }

    /* =========================================================
     *  MOT DE PASSE OUBLIÉ (code à 6 chiffres)
     * ========================================================= */

    // Crée un code valable 15 minutes. Retourne le code (à envoyer par email) ou null.
    public function creerCodeReinitialisation(string $email): ?string
    {
        $user = $this->getByEmail($email);
        if (!$user || $user['statut'] !== 'ACTIF') {
            return null;
        }
        $code = (string) random_int(100000, 999999);
        $req = config::getConnexion()->prepare(
            "UPDATE utilisateur
             SET resetToken = :hash,
                 resetExpiration = DATE_ADD(NOW(), INTERVAL " . self::CODE_DUREE_MINUTES . " MINUTE),
                 resetTentatives = 0
             WHERE id = :id"
        );
        // On stocke seulement le hash du code
        $req->execute(['hash' => hash('sha256', $code), 'id' => $user['id']]);
        return $code;
    }

    // Retourne ['ok' => true, 'id' => ...] ou ['ok' => false, 'erreur' => '...']
    // Le code a servi : il est effacé (usage unique)
    public function consommerCode(int $id): void
    {
        config::getConnexion()
            ->prepare("UPDATE utilisateur SET resetToken = NULL, resetExpiration = NULL, resetTentatives = 0 WHERE id = :id")
            ->execute(['id' => $id]);
    }

    public function verifierCode(string $email, string $code): array
    {
        $req = config::getConnexion()->prepare(
            "SELECT id, resetToken, resetTentatives, (resetExpiration > NOW()) AS valide
             FROM utilisateur WHERE email = :email AND statut = 'ACTIF'"
        );
        $req->execute(['email' => $email]);
        $user = $req->fetch();

        if (!$user || empty($user['resetToken']) || !$user['valide']) {
            return ['ok' => false, 'erreur' => 'Code expiré ou invalide. Demandez un nouveau code.'];
        }
        if ((int) $user['resetTentatives'] >= self::CODE_ESSAIS_MAX) {
            return ['ok' => false, 'erreur' => 'Trop d’essais. Demandez un nouveau code.'];
        }
        if (!hash_equals($user['resetToken'], hash('sha256', $code))) {
            config::getConnexion()
                ->prepare("UPDATE utilisateur SET resetTentatives = resetTentatives + 1 WHERE id = :id")
                ->execute(['id' => $user['id']]);
            $reste = self::CODE_ESSAIS_MAX - (int) $user['resetTentatives'] - 1;
            return ['ok' => false, 'erreur' => "Code incorrect. Il vous reste $reste essai(s)."];
        }
        return ['ok' => true, 'id' => (int) $user['id']];
    }


    /* =========================================================
     *  CONTRÔLE DE SAISIE (côté serveur)
     * ========================================================= */

    // Champs communs : nom, prénom, email, téléphone
    public function validateInfos(array $data, ?int $exceptId = null): array
    {
        $erreurs = [];

        foreach (['nom' => 'Le nom', 'prenom' => 'Le prénom'] as $champ => $libelle) {
            $valeur = trim($data[$champ] ?? '');
            if ($valeur === '') {
                $erreurs[$champ] = "$libelle est obligatoire.";
            } elseif (mb_strlen($valeur) < 2 || mb_strlen($valeur) > 50) {
                $erreurs[$champ] = "$libelle doit contenir entre 2 et 50 caractères.";
            } elseif (!preg_match("/^[\p{L}\s'\-]+$/u", $valeur)) {
                $erreurs[$champ] = "$libelle ne doit contenir que des lettres.";
            }
        }

        $email = trim($data['email'] ?? '');
        if ($email === '') {
            $erreurs['email'] = "L'email est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
            $erreurs['email'] = "L'email n'est pas valide (exemple@mail.com).";
        } elseif ($this->emailExiste($email, $exceptId)) {
            $erreurs['email'] = 'Cet email est déjà utilisé.';
        }

        $telephone = trim($data['telephone'] ?? '');
        if ($telephone === '') {
            $erreurs['telephone'] = 'Le téléphone est obligatoire.';
        } elseif (!preg_match('/^\d{8}$/', $telephone)) {
            $erreurs['telephone'] = 'Le téléphone doit contenir exactement 8 chiffres.';
        }

        return $erreurs;
    }

    // Mot de passe : 8 caractères min, au moins une lettre et un chiffre, + confirmation
    public function validateMotDePasse(string $motDePasse, string $confirmation, string $champ = 'motDePasse', string $champConfirmation = 'confirmation'): array
    {
        $erreurs = [];
        if ($motDePasse === '') {
            $erreurs[$champ] = 'Le mot de passe est obligatoire.';
        } elseif (strlen($motDePasse) < 8 || strlen($motDePasse) > 64) {
            $erreurs[$champ] = 'Le mot de passe doit contenir entre 8 et 64 caractères.';
        } elseif (!preg_match('/[A-Za-z]/', $motDePasse) || !preg_match('/\d/', $motDePasse)) {
            $erreurs[$champ] = 'Le mot de passe doit contenir au moins une lettre et un chiffre.';
        }
        if ($confirmation !== $motDePasse) {
            $erreurs[$champConfirmation] = 'Les deux mots de passe ne correspondent pas.';
        }
        return $erreurs;
    }

    public function validateRoleStatut(array $data): array
    {
        $erreurs = [];
        if (!array_key_exists($data['role'] ?? '', self::ROLES)) {
            $erreurs['role'] = 'Veuillez choisir un rôle.';
        }
        if (!array_key_exists($data['statut'] ?? '', self::STATUTS)) {
            $erreurs['statut'] = 'Veuillez choisir un statut.';
        }
        return $erreurs;
    }

    /* =========================================================
     *  PAGE PROFIL
     * ========================================================= */

    // Date de la connexion actuelle (la précédente est gardée en session pour l'afficher)
    public function enregistrerConnexion(int $id): void
    {
        $req = config::getConnexion()->prepare("UPDATE utilisateur SET derniereConnexion = NOW() WHERE id = :id");
        $req->execute(['id' => $id]);
    }

    // Chiffres affichés en haut du profil
    public function statistiquesProfil(int $id): array
    {
        $pdo = config::getConnexion();

        $req = $pdo->prepare("SELECT COUNT(*) AS nb, COALESCE(SUM(superficie), 0) AS surface
                              FROM terrain WHERE idUtilisateur = :id");
        $req->execute(['id' => $id]);
        $terrains = $req->fetch();

        $req = $pdo->prepare("SELECT COUNT(*) FROM recolte r
                              JOIN terrain t ON t.id = r.idTerrain WHERE t.idUtilisateur = :id");
        $req->execute(['id' => $id]);
        $nbRecoltes = (int) $req->fetchColumn();

        $req = $pdo->prepare("SELECT COUNT(*) AS nb, COALESCE(SUM(b.points), 0) AS points
                              FROM utilisateur_badge ub JOIN badge b ON b.id = ub.idBadge
                              WHERE ub.idUtilisateur = :id");
        $req->execute(['id' => $id]);
        $badges = $req->fetch();

        return [
            'terrains'   => (int) $terrains['nb'],
            'superficie' => (float) $terrains['surface'],
            'recoltes'   => $nbRecoltes,
            'badges'     => (int) $badges['nb'],
            'points'     => (int) $badges['points'],
        ];
    }

    public function badgesRecents(int $id, int $limite = 3): array
    {
        $req = config::getConnexion()->prepare(
            "SELECT b.nom, b.points, b.icone, ub.dateAttribution
             FROM utilisateur_badge ub JOIN badge b ON b.id = ub.idBadge
             WHERE ub.idUtilisateur = :id
             ORDER BY ub.dateAttribution DESC
             LIMIT :limite"
        );
        $req->bindValue('id', $id, PDO::PARAM_INT);
        $req->bindValue('limite', $limite, PDO::PARAM_INT);
        $req->execute();
        return $req->fetchAll();
    }

    public function recoltesRecentes(int $id, int $limite = 4): array
    {
        $req = config::getConnexion()->prepare(
            "SELECT r.culture, r.dateRecolte, r.quantite, r.unite, t.nom AS terrainNom
             FROM recolte r JOIN terrain t ON t.id = r.idTerrain
             WHERE t.idUtilisateur = :id
             ORDER BY r.dateRecolte DESC
             LIMIT :limite"
        );
        $req->bindValue('id', $id, PDO::PARAM_INT);
        $req->bindValue('limite', $limite, PDO::PARAM_INT);
        $req->execute();
        return $req->fetchAll();
    }

    /* =========================================================
     *  STATISTIQUES
     * ========================================================= */

    public function countUtilisateurs(): int
    {
        return (int) config::getConnexion()
            ->query("SELECT COUNT(*) FROM utilisateur WHERE statut <> 'SUPPRIME'")
            ->fetchColumn();
    }
}
