<?php
/*
 * Controller : Connexion avec Google ou Apple (OpenID Connect), sans bibliothèque
 *
 *  1. urlAutorisation()  : on envoie l'utilisateur chez Google / Apple avec un « state » signé,
 *                          un « nonce » et (Google) un code PKCE
 *  2. retour             : Google / Apple renvoient un « code » ; on l'échange contre un id_token (JWT)
 *  3. verifierJeton()    : on vérifie la signature RS256 du JWT avec les clés publiques du fournisseur,
 *                          l'émetteur (iss), le destinataire (aud), l'expiration (exp) et le nonce
 *  4. on retrouve, lie ou crée le compte Taam Bledi (règles dans resoudreCompte())
 *
 * Les identifiants sont dans Config/oauth.php (voir Config/oauth.example.php), jamais sur GitHub.
 */
require_once __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/UtilisateurController.php';

class OAuthController
{
    public const DUREE_STATE = 600;          // 10 minutes pour revenir de Google / Apple

    public function __construct()
    {
        $config = __DIR__ . '/../Config/oauth.php';
        if (is_file($config)) {
            require_once $config;
        }
    }

    /* =========================================================
     *  CONFIGURATION
     * ========================================================= */

    // Fournisseurs prêts à l'emploi (les boutons n'apparaissent que pour eux)
    public static function fournisseursActifs(): array
    {
        new self();   // charge Config/oauth.php s'il existe
        return array_values(array_filter(['google', 'apple'], [self::class, 'configure']));
    }

    public static function configure(string $fournisseur): bool
    {
        if ($fournisseur === 'google') {
            return defined('GOOGLE_CLIENT_ID') && GOOGLE_CLIENT_ID !== '' && defined('GOOGLE_CLIENT_SECRET') && GOOGLE_CLIENT_SECRET !== '';
        }
        if ($fournisseur === 'apple') {
            return defined('APPLE_CLIENT_ID') && APPLE_CLIENT_ID !== '' && defined('APPLE_TEAM_ID') && APPLE_TEAM_ID !== ''
                && defined('APPLE_KEY_ID') && APPLE_KEY_ID !== '' && defined('APPLE_CLE_PRIVEE') && is_file(APPLE_CLE_PRIVEE);
        }
        return false;
    }

    // Adresses des fournisseurs (modifiables par variables d'environnement pour les tests)
    private static function url(string $nom): string
    {
        $defauts = [
            'GOOGLE_AUTH_URL'  => 'https://accounts.google.com/o/oauth2/v2/auth',
            'GOOGLE_TOKEN_URL' => 'https://oauth2.googleapis.com/token',
            'GOOGLE_JWKS_URL'  => 'https://www.googleapis.com/oauth2/v3/certs',
            'APPLE_AUTH_URL'   => 'https://appleid.apple.com/auth/authorize',
            'APPLE_TOKEN_URL'  => 'https://appleid.apple.com/auth/token',
            'APPLE_JWKS_URL'   => 'https://appleid.apple.com/auth/keys',
        ];
        return getenv($nom) ?: $defauts[$nom];
    }

    private static function emetteurs(string $fournisseur): array
    {
        return $fournisseur === 'google'
            ? ['https://accounts.google.com', 'accounts.google.com']
            : ['https://appleid.apple.com'];
    }

    private static function clientId(string $fournisseur): string
    {
        return $fournisseur === 'google' ? GOOGLE_CLIENT_ID : APPLE_CLIENT_ID;
    }

    // Adresse de retour (doit être déclarée à l'identique chez Google / Apple)
    public static function urlRetour(): string
    {
        if (defined('OAUTH_URL_RETOUR') && OAUTH_URL_RETOUR !== '') {
            return OAUTH_URL_RETOUR;
        }
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $dossier = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dossier . '/oauthRetour.php';
    }

    /* =========================================================
     *  « STATE » SIGNÉ (protection CSRF du retour, sans dépendre de la session)
     * ========================================================= */

    private static function secret(): string
    {
        if (defined('OAUTH_SECRET') && strlen(OAUTH_SECRET) >= 16) {
            return OAUTH_SECRET;
        }
        // À défaut : secret dérivé des identifiants (différent sur chaque installation)
        return hash('sha256', (defined('GOOGLE_CLIENT_SECRET') ? GOOGLE_CLIENT_SECRET : '')
                            . (defined('APPLE_KEY_ID') ? APPLE_KEY_ID : '') . __DIR__);
    }

    public static function signer(array $donnees): string
    {
        $corps = self::b64url(json_encode($donnees));
        return $corps . '.' . self::b64url(hash_hmac('sha256', $corps, self::secret(), true));
    }

    // Retourne les données si la signature est bonne et le délai respecté, sinon null
    public static function lireSigne(string $jeton, int $dureeMax): ?array
    {
        $morceaux = explode('.', $jeton);
        if (count($morceaux) !== 2) {
            return null;
        }
        [$corps, $sig] = $morceaux;
        if (!hash_equals(self::b64url(hash_hmac('sha256', $corps, self::secret(), true)), $sig)) {
            return null;
        }
        $donnees = json_decode(self::b64urlDecode($corps), true);
        if (!is_array($donnees) || !isset($donnees['t']) || time() - (int) $donnees['t'] > $dureeMax) {
            return null;
        }
        return $donnees;
    }

    /* =========================================================
     *  1) DÉPART VERS GOOGLE / APPLE
     * ========================================================= */

    // $idALier : id de l'utilisateur connecté qui veut LIER son compte (0 pour une connexion)
    public function urlAutorisation(string $fournisseur, int $idALier = 0): string
    {
        $nonce = bin2hex(random_bytes(16));
        $state = self::signer(['f' => $fournisseur, 'n' => $nonce, 't' => time(), 'l' => $idALier]);
        $params = [
            'client_id'     => self::clientId($fournisseur),
            'redirect_uri'  => self::urlRetour(),
            'response_type' => 'code',
            'state'         => $state,
            'nonce'         => $nonce,
        ];
        if ($fournisseur === 'google') {
            // PKCE : le code ne peut être échangé que par celui qui connaît le « verifier » (gardé en session)
            $verifier = self::b64url(random_bytes(32));
            $_SESSION['oauth_pkce'][$nonce] = $verifier;
            $params += ['scope' => 'openid email profile', 'code_challenge' => self::b64url(hash('sha256', $verifier, true)),
                        'code_challenge_method' => 'S256', 'prompt' => 'select_account'];
            return self::url('GOOGLE_AUTH_URL') . '?' . http_build_query($params);
        }
        // Apple : on garde le nonce en session ; le retour ne sera accepté que dans CE navigateur, une seule fois
        $_SESSION['oauth_apple'][$nonce] = time();
        // Apple : réponse envoyée en POST (form_post) quand on demande le nom et l'email
        $params += ['scope' => 'name email', 'response_mode' => 'form_post'];
        return self::url('APPLE_AUTH_URL') . '?' . http_build_query($params);
    }

    /* =========================================================
     *  2) RETOUR : échange du code + vérification du jeton
     * ========================================================= */

    /**
     * Retourne ['ok' => true, 'fournisseur', 'sub', 'email', 'emailVerifie', 'prenom', 'nom', 'lier']
     * ou ['ok' => false, 'erreur' => '...'].
     * $userApple : champ « user » (JSON) envoyé par Apple à la première connexion seulement (prénom, nom).
     */
    public function traiterRetour(string $code, string $state, ?string $userApple = null): array
    {
        $etat = self::lireSigne($state, self::DUREE_STATE);
        if (!$etat || !in_array($etat['f'] ?? '', ['google', 'apple'], true)) {
            return ['ok' => false, 'erreur' => 'Demande de connexion expirée ou invalide. Recommencez.'];
        }
        $fournisseur = $etat['f'];
        if (!self::configure($fournisseur)) {
            return ['ok' => false, 'erreur' => 'Ce mode de connexion n’est pas configuré.'];
        }
        if ($code === '' || strlen($code) > 2048) {
            return ['ok' => false, 'erreur' => 'Connexion annulée.'];
        }

        // Échange du code contre les jetons
        $corps = ['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => self::urlRetour(),
                  'client_id' => self::clientId($fournisseur)];
        if ($fournisseur === 'google') {
            $verifier = $_SESSION['oauth_pkce'][$etat['n']] ?? null;
            unset($_SESSION['oauth_pkce'][$etat['n']]);
            if (!$verifier) {
                return ['ok' => false, 'erreur' => 'Session expirée pendant la connexion. Recommencez.'];
            }
            $corps += ['client_secret' => GOOGLE_CLIENT_SECRET, 'code_verifier' => $verifier];
            $reponse = self::requete(self::url('GOOGLE_TOKEN_URL'), $corps);
        } else {
            $corps['client_secret'] = $this->secretClientApple();
            $reponse = self::requete(self::url('APPLE_TOKEN_URL'), $corps);
        }
        if (empty($reponse['id_token'])) {
            return ['ok' => false, 'erreur' => 'Le fournisseur a refusé la connexion. Recommencez.'];
        }

        $claims = $this->verifierJeton($reponse['id_token'], $fournisseur, $etat['n']);
        if (!$claims) {
            return ['ok' => false, 'erreur' => 'Le jeton reçu n’est pas valide : connexion refusée.'];
        }

        $email = strtolower(trim((string) ($claims['email'] ?? '')));
        $prenom = (string) ($claims['given_name'] ?? '');
        $nom = (string) ($claims['family_name'] ?? '');
        if ($fournisseur === 'apple' && $userApple) {            // Apple : le nom n'est envoyé qu'une fois
            $infos = json_decode($userApple, true);
            $prenom = (string) ($infos['name']['firstName'] ?? $prenom);
            $nom = (string) ($infos['name']['lastName'] ?? $nom);
        }
        return [
            'ok' => true, 'fournisseur' => $fournisseur, 'sub' => (string) $claims['sub'],
            'email' => $email,
            'emailVerifie' => in_array($claims['email_verified'] ?? false, [true, 'true'], true),
            'prenom' => $prenom, 'nom' => $nom, 'lier' => (int) ($etat['l'] ?? 0), 'nonce' => $etat['n'],
        ];
    }

    /* =========================================================
     *  3) VÉRIFICATION DU JWT (RS256)
     * ========================================================= */

    public function verifierJeton(string $jwt, string $fournisseur, string $nonce): ?array
    {
        $morceaux = explode('.', $jwt);
        if (count($morceaux) !== 3) {
            return null;
        }
        [$h, $p, $s] = $morceaux;
        $entete = json_decode(self::b64urlDecode($h), true);
        $claims = json_decode(self::b64urlDecode($p), true);
        if (!is_array($entete) || !is_array($claims) || ($entete['alg'] ?? '') !== 'RS256' || empty($entete['kid'])) {
            return null;
        }
        $pem = $this->clePublique($fournisseur, $entete['kid']);
        if (!$pem || openssl_verify("$h.$p", self::b64urlDecode($s), $pem, OPENSSL_ALGO_SHA256) !== 1) {
            return null;
        }
        $maintenant = time();
        if (!in_array($claims['iss'] ?? '', self::emetteurs($fournisseur), true)
            || ($claims['aud'] ?? '') !== self::clientId($fournisseur)
            || (int) ($claims['exp'] ?? 0) < $maintenant - 60
            || (int) ($claims['iat'] ?? 0) > $maintenant + 300
            || !hash_equals($nonce, (string) ($claims['nonce'] ?? ''))
            || empty($claims['sub'])) {
            return null;
        }
        return $claims;
    }

    // Clé publique du fournisseur (JWKS mis en cache 1 heure), au format PEM
    private function clePublique(string $fournisseur, string $kid): ?string
    {
        $url = self::url($fournisseur === 'google' ? 'GOOGLE_JWKS_URL' : 'APPLE_JWKS_URL');
        $cache = sys_get_temp_dir() . '/taambledi_jwks_' . md5($url) . '.json';
        $jwks = is_file($cache) && filemtime($cache) > time() - 3600 ? json_decode((string) file_get_contents($cache), true) : null;
        if (!$jwks || !self::trouverCle($jwks, $kid)) {
            $jwks = self::requete($url);
            if (!empty($jwks['keys'])) {
                @file_put_contents($cache, json_encode($jwks));
            }
        }
        $cle = $jwks ? self::trouverCle($jwks, $kid) : null;
        return $cle ? self::jwkVersPem($cle['n'], $cle['e']) : null;
    }

    private static function trouverCle(array $jwks, string $kid): ?array
    {
        foreach ($jwks['keys'] ?? [] as $k) {
            if (($k['kid'] ?? '') === $kid && ($k['kty'] ?? '') === 'RSA' && isset($k['n'], $k['e'])) {
                return $k;
            }
        }
        return null;
    }

    // Clé RSA (n, e en base64url) → PEM « PUBLIC KEY » (structure DER SubjectPublicKeyInfo)
    public static function jwkVersPem(string $n, string $e): string
    {
        $entier = function (string $octets): string {
            if (ord($octets[0]) > 0x7f) {
                $octets = "\x00" . $octets;               // nombre positif
            }
            return self::der(0x02, $octets);
        };
        $rsa = self::der(0x30, $entier(self::b64urlDecode($n)) . $entier(self::b64urlDecode($e)));
        $algo = self::der(0x30, self::der(0x06, "\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01") . "\x05\x00");   // rsaEncryption
        $spki = self::der(0x30, $algo . self::der(0x03, "\x00" . $rsa));
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private static function der(int $tag, string $contenu): string
    {
        $l = strlen($contenu);
        if ($l < 0x80) {
            $longueur = chr($l);
        } else {
            $octets = ltrim(pack('N', $l), "\x00");
            $longueur = chr(0x80 | strlen($octets)) . $octets;
        }
        return chr($tag) . $longueur . $contenu;
    }

    /* =========================================================
     *  APPLE : « client_secret » = JWT signé ES256 avec la clé privée .p8
     * ========================================================= */

    private function secretClientApple(): string
    {
        $entete = self::b64url(json_encode(['alg' => 'ES256', 'kid' => APPLE_KEY_ID]));
        $corps = self::b64url(json_encode(['iss' => APPLE_TEAM_ID, 'iat' => time(), 'exp' => time() + 300,
                                           'aud' => 'https://appleid.apple.com', 'sub' => APPLE_CLIENT_ID]));
        $cle = openssl_pkey_get_private((string) file_get_contents(APPLE_CLE_PRIVEE));
        openssl_sign("$entete.$corps", $sigDer, $cle, OPENSSL_ALGO_SHA256);
        return "$entete.$corps." . self::b64url(self::ecdsaDerVersBrut($sigDer));
    }

    // Signature ECDSA : OpenSSL donne SEQUENCE(r, s) en DER, le JWT veut r||s (2 × 32 octets)
    private static function ecdsaDerVersBrut(string $der): string
    {
        $pos = 2 + (ord($der[1]) & 0x80 ? ord($der[1]) & 0x7f : 0);
        $brut = '';
        for ($i = 0; $i < 2; $i++) {
            $l = ord($der[$pos + 1]);
            $entier = substr($der, $pos + 2, $l);
            $brut .= str_pad(ltrim($entier, "\x00"), 32, "\x00", STR_PAD_LEFT);
            $pos += 2 + $l;
        }
        return $brut;
    }

    /* =========================================================
     *  4) RÈGLES MÉTIER : retrouver, lier ou créer le compte
     * ========================================================= */

    /**
     * $infos : résultat de traiterRetour(). $idConnecte : utilisateur déjà connecté (pour « lier »).
     * Retourne ['ok' => true, 'action' => 'connexion'|'lien'|'creation', 'user' => [...]]
     * ou ['ok' => false, 'erreur' => '...'].
     */
    public function resoudreCompte(array $infos, ?int $idConnecte): array
    {
        $utilisateurC = new UtilisateurController();
        $f = $infos['fournisseur'];
        $nomF = UtilisateurController::FOURNISSEURS[$f];
        $dejaLie = $utilisateurC->getByFournisseur($f, $infos['sub']);

        // a) Lier le compte Google / Apple au compte connecté
        if ($infos['lier'] > 0) {
            if ($idConnecte !== $infos['lier']) {
                return ['ok' => false, 'erreur' => 'Votre session a changé : reconnectez-vous puis recommencez.'];
            }
            if ($dejaLie && (int) $dejaLie['id'] !== $idConnecte) {
                return ['ok' => false, 'erreur' => "Ce compte $nomF est déjà lié à un autre compte Taam Bledi."];
            }
            $utilisateurC->lierFournisseur($idConnecte, $f, $infos['sub']);
            return ['ok' => true, 'action' => 'lien', 'user' => $utilisateurC->getUtilisateur($idConnecte)];
        }

        // b) Compte déjà lié → connexion
        $user = $dejaLie;
        $action = 'connexion';

        // c) Même adresse email vérifiée par le fournisseur → on lie automatiquement
        if (!$user && $infos['email'] !== '' && $infos['emailVerifie']) {
            $user = $utilisateurC->getByEmail($infos['email']);
            if ($user && $user['statut'] !== 'SUPPRIME') {
                $utilisateurC->lierFournisseur((int) $user['id'], $f, $infos['sub']);
                $user = $utilisateurC->getUtilisateur((int) $user['id']);
                $action = 'lien';
            }
        }

        // d) Nouveau compte (email vérifié obligatoire)
        if (!$user) {
            if ($infos['email'] !== '' && $utilisateurC->emailExiste($infos['email'])) {
                // email non vérifié par le fournisseur : on ne lie jamais automatiquement (risque d'usurpation)
                return ['ok' => false, 'erreur' => "Un compte existe déjà avec cet email : connectez-vous avec votre mot de passe, puis liez $nomF dans le Centre de sécurité."];
            }
            if ($infos['email'] === '' || !$infos['emailVerifie'] || !filter_var($infos['email'], FILTER_VALIDATE_EMAIL)) {
                return ['ok' => false, 'erreur' => "Votre compte $nomF n’a pas d’adresse email vérifiée : inscrivez-vous avec le formulaire."];
            }
            [$prenom, $nom] = self::nomPropre($infos['prenom'], $infos['nom'], $infos['email']);
            $id = $utilisateurC->creerDepuisFournisseur($f, $infos['sub'], $infos['email'], $prenom, $nom);
            $user = $utilisateurC->getUtilisateur($id);
            $action = 'creation';
        }

        if ($user['statut'] === 'SUPPRIME') {
            return ['ok' => false, 'erreur' => 'Ce compte a été supprimé.', 'user' => $user, 'motif' => 'COMPTE_SUPPRIME'];
        }
        if ($user['statut'] === 'BLOQUE') {
            return ['ok' => false, 'erreur' => "Votre compte est bloqué. Contactez l'administrateur.", 'user' => $user, 'motif' => 'COMPTE_BLOQUE'];
        }
        return ['ok' => true, 'action' => $action, 'user' => $user];
    }

    // Prénom / nom acceptés par les règles du site (lettres, 2 à 50) ; à défaut, tirés de l'email
    public static function nomPropre(string $prenom, string $nom, string $email): array
    {
        $propre = function (string $v): string {
            $v = trim(preg_replace("/[^\p{L}\s'\-]/u", '', $v));
            return mb_substr($v, 0, 50);
        };
        $prenom = $propre($prenom);
        $nom = $propre($nom);
        if (mb_strlen($prenom) < 2) {
            $prenom = $propre(ucfirst(strtok($email, '@') ?: '')) ?: 'Agriculteur';
            if (mb_strlen($prenom) < 2) {
                $prenom = 'Agriculteur';
            }
        }
        if (mb_strlen($nom) < 2) {
            $nom = 'Taam Bledi';
        }
        return [$prenom, $nom];
    }

    /* =========================================================
     *  OUTILS
     * ========================================================= */

    // Requête HTTPS (GET si $corps est null, sinon POST formulaire) ; retourne le JSON décodé ou null
    private static function requete(string $url, ?array $corps = null): ?array
    {
        $ca = null;
        foreach (['C:\\xampp\\apache\\bin\\curl-ca-bundle.crt', 'C:\\xampp\\php\\extras\\ssl\\cacert.pem'] as $fichier) {
            if (is_file($fichier)) {
                $ca = $fichier;
                break;
            }
        }
        if (function_exists('curl_init')) {
            $c = curl_init($url);
            curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
                                   CURLOPT_HTTPHEADER => ['Accept: application/json']]);
            if ($ca) {
                curl_setopt($c, CURLOPT_CAINFO, $ca);
            }
            if ($corps !== null) {
                curl_setopt($c, CURLOPT_POST, true);
                curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($corps));
            }
            $texte = curl_exec($c);
            curl_close($c);
        } else {
            $options = ['http' => ['timeout' => 15, 'ignore_errors' => true, 'header' => "Accept: application/json\r\n"]];
            if ($corps !== null) {
                $options['http'] += ['method' => 'POST', 'content' => http_build_query($corps)];
                $options['http']['header'] .= "Content-Type: application/x-www-form-urlencoded\r\n";
            }
            if ($ca) {
                $options['ssl'] = ['cafile' => $ca];
            }
            $texte = @file_get_contents($url, false, stream_context_create($options));
        }
        $json = is_string($texte) ? json_decode($texte, true) : null;
        return is_array($json) ? $json : null;
    }

    public static function b64url(string $binaire): string
    {
        return rtrim(strtr(base64_encode($binaire), '+/', '-_'), '=');
    }

    public static function b64urlDecode(string $texte): string
    {
        return (string) base64_decode(strtr($texte, '-_', '+/') . str_repeat('=', (4 - strlen($texte) % 4) % 4));
    }
}
