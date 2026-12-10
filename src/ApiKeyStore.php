<?php

namespace Pratcom\Connect\Bridge;

/** Stockage prive, versionne et authentifie de la cle Connect. */
final class ApiKeyStore
{
    private const PREFIX = 'pcbs1:';

    public static function read(): ?string
    {
        $stored = get_option(Plugin::OPTION_API_KEY);
        if (!is_string($stored) || $stored === '') {
            return null;
        }

        // Migration en place : une panne d'ecriture ne coupe pas les sites
        // deja connectes. La prochaine lecture retentera le chiffrement.
        if (self::valid($stored)) {
            self::save($stored);
            return $stored;
        }

        if (!str_starts_with($stored, self::PREFIX) || !self::available()) {
            return null;
        }

        try {
            $payload = base64_decode(substr($stored, strlen(self::PREFIX)), true);
            if ($payload === false || strlen($payload) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
                return null;
            }
            $nonce = substr($payload, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $ciphertext = substr($payload, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $plain = sodium_crypto_secretbox_open($ciphertext, $nonce, self::encryption_key());
            return is_string($plain) && self::valid($plain) ? $plain : null;
        } catch (\Throwable $e) {
            // Ni contenu chiffre, ni sel, ni message d'exception en sortie.
            return null;
        }
    }

    /**
     * Une option est presente mais ne rend aucune cle : sels WordPress
     * changes, base copiee d'un autre site, valeur alteree. Seule une
     * nouvelle saisie retablit la connexion.
     */
    public static function unreadable(): bool
    {
        $stored = get_option(Plugin::OPTION_API_KEY);
        if ($stored === false || $stored === null || $stored === '') {
            return false;
        }
        return self::read() === null;
    }

    /**
     * Migration au chargement, sans requete de plus sur les pages publiques :
     * l'ancienne valeur en clair etait chargee automatiquement, donc presente
     * dans le cache des options autoload. Une valeur deja chiffree (hors
     * autoload) n'est ni relue ni dechiffree ici ; le cron horaire et
     * l'administration la lisent au besoin.
     */
    public static function migrate_autoloaded(): void
    {
        $autoloaded = wp_load_alloptions();
        if (is_array($autoloaded) && array_key_exists(Plugin::OPTION_API_KEY, $autoloaded)) {
            self::read();
        }
    }

    /** Une nouvelle connexion n'est jamais enregistree en clair. */
    public static function save(string $plain): bool
    {
        if (!self::valid($plain) || !self::available()) {
            return false;
        }

        try {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $ciphertext = sodium_crypto_secretbox($plain, $nonce, self::encryption_key());
            // Le nonce neuf change la valeur, meme pour une cle identique :
            // WordPress applique donc aussi autoload=false aux options heritees.
            return update_option(Plugin::OPTION_API_KEY, self::PREFIX . base64_encode($nonce . $ciphertext), false);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Retire aussi les cles eventuellement renvoyees par un serveur/proxy. */
    public static function redact(string $text, ?string $plain = null): string
    {
        if ($plain !== null && $plain !== '') {
            $text = str_replace($plain, '***', $text);
        }
        return preg_replace('/pck_[a-z0-9-]+_[A-Za-z0-9]{32}/', '***', $text) ?? '';
    }

    private static function valid(string $plain): bool
    {
        return preg_match('/\Apck_[a-z0-9-]+_[A-Za-z0-9]{32}\z/', $plain) === 1;
    }

    private static function available(): bool
    {
        // WordPress fournit aussi sodium_compat sur les hotes sans extension.
        return function_exists('sodium_crypto_secretbox')
            && function_exists('sodium_crypto_secretbox_open');
    }

    private static function encryption_key(): string
    {
        // wp_salt('auth') incorpore AUTH_KEY et AUTH_SALT. HKDF separe cet
        // usage des cookies WordPress. Aucun secret supplementaire a poser.
        return hash_hkdf('sha256', wp_salt('auth'), SODIUM_CRYPTO_SECRETBOX_KEYBYTES, 'pratcom-connect-bridge/api-key/v1');
    }
}
