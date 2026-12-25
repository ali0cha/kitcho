<?php
// Copie de client/CompteClient.php du service de comptes : ne pas modifier ici.
/**
 * Connexion d'une app au compte unique (OpenID Connect, code + PKCE). Un seul fichier, sans dépendance :
 * le copier dans l'app, hors du web. La session PHP doit être démarrée.
 *
 * Le jeton d'identité est reçu directement du serveur de comptes en HTTPS : la vérification TLS de cette
 * connexion tient lieu de vérification de signature (OpenID Connect Core, §3.1.3.7).
 */
final class CompteClient
{
    public function __construct(
        private string $issuer,
        private string $clientId,
        private string $clientSecret,
        private string $redirectUri,
    ) {}

    /** Adresse vers laquelle envoyer la personne pour se connecter. */
    public function loginUrl(): string
    {
        $flow = ['state' => bin2hex(random_bytes(16)), 'nonce' => bin2hex(random_bytes(16)), 'verifier' => bin2hex(random_bytes(32))];
        $_SESSION['compte_flow'] = $flow;
        return $this->issuer . '/authorize?' . http_build_query([
            'response_type' => 'code', 'client_id' => $this->clientId, 'redirect_uri' => $this->redirectUri, 'scope' => 'openid profile email',
            'state' => $flow['state'], 'nonce' => $flow['nonce'], 'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $flow['verifier'], true)), '+/', '-_'), '='),
        ]);
    }

    /**
     * À appeler sur l'adresse de retour. Retourne les informations du compte : sub, email, name, sid,
     * et s'il y a lieu compte_legacy_id et compte_merged_subs. Régénérer ensuite l'identifiant de session.
     */
    public function handleCallback(array $query): array
    {
        $flow = $_SESSION['compte_flow'] ?? null;
        unset($_SESSION['compte_flow']);
        if (!$flow || !is_string($query['state'] ?? null) || !hash_equals($flow['state'], $query['state']) || !is_string($query['code'] ?? null)) {
            throw new RuntimeException('Retour de connexion invalide : recommencez.');
        }
        $tokens = $this->request('/token', [
            'grant_type' => 'authorization_code', 'code' => $query['code'], 'redirect_uri' => $this->redirectUri, 'code_verifier' => $flow['verifier'],
        ]);
        $parts = explode('.', (string) ($tokens['id_token'] ?? ''));
        $claims = json_decode((string) base64_decode(strtr($parts[1] ?? '', '-_', '+/')), true);
        if (!is_array($claims) || ($claims['iss'] ?? '') !== $this->issuer || !in_array($this->clientId, (array) ($claims['aud'] ?? []), true)
            || ($claims['exp'] ?? 0) < time() || ($claims['nonce'] ?? '') !== $flow['nonce'] || empty($claims['sub'])) {
            throw new RuntimeException('Jeton d’identité refusé.');
        }
        return $claims;
    }

    /**
     * Ce que l'app doit appliquer depuis l'événement $since : sessions_revoked, session_revoked (detail = sid),
     * account_deleted, accounts_merged (detail = nouveau sub), account_linked (detail = ancien identifiant).
     * Une app les applique côté serveur, pour tous ses utilisateurs (curseur en base, tâche régulière), et pas
     * seulement pour la personne qui visite : sinon une suppression n'atteint jamais un utilisateur absent.
     * @return array{events: list<array>, last: int}
     */
    public function events(int $since): array
    {
        return $this->request('/api/evenements?since=' . $since);
    }

    /** La personne connectée dans l'app (identifiant local) vient de rattacher ce compte. */
    public function link(string $sub, int $localId): bool
    {
        return ($this->request('/api/relier', ['sub' => $sub, 'legacy_id' => $localId])['linked'] ?? false) === true;
    }

    /**
     * Tant que l'ancienne connexion de l'app reste possible, à appeler après tout changement d'adresse, de mot de
     * passe ou de 2FA, et à la suppression d'un utilisateur ($user = null). $user : email, name, password_hash,
     * totp_secret (vide si pas de 2FA).
     */
    public function syncLegacy(int $localId, ?array $user): void
    {
        $this->request('/api/ancien-compte', ['legacy_id' => $localId] + ($user ?? ['deleted' => '1']));
    }

    public function logoutUrl(string $returnTo): string
    {
        return $this->issuer . '/deconnexion?' . http_build_query(['client_id' => $this->clientId, 'post_logout_redirect_uri' => $returnTo]);
    }

    private function request(string $path, ?array $post = null): array
    {
        $ch = curl_init($this->issuer . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => ['Authorization: Basic ' . base64_encode($this->clientId . ':' . $this->clientSecret), 'Accept: application/json'],
        ] + ($post === null ? [] : [CURLOPT_POSTFIELDS => http_build_query($post)]));
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $data = is_string($body) ? json_decode($body, true) : null;
        if ($status !== 200 || !is_array($data)) {
            throw new RuntimeException('Le service de comptes ne répond pas comme prévu (' . $status . ').');
        }
        return $data;
    }
}
