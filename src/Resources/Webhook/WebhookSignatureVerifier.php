<?php

declare(strict_types=1);

namespace Sujip\Wise\Resources\Webhook;

use Sujip\Wise\Exceptions\ValidationException;

/**
 * Verifies the X-Signature-SHA256 header Wise sends with every webhook delivery.
 *
 * The signature is an RSA signature over the SHA-256 digest of the raw request body,
 * Base64 encoded. Always pass the body exactly as received, before any JSON decoding.
 *
 * @see https://docs.wise.com/guides/developer/webhooks/event-handling
 */
final class WebhookSignatureVerifier
{
    private const PRODUCTION_PUBLIC_KEY = <<<'PEM'
-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAvO8vXV+JksBzZAY6GhSO
XdoTCfhXaaiZ+qAbtaDBiu2AGkGVpmEygFmWP4Li9m5+Ni85BhVvZOodM9epgW3F
bA5Q1SexvAF1PPjX4JpMstak/QhAgl1qMSqEevL8cmUeTgcMuVWCJmlge9h7B1CS
D4rtlimGZozG39rUBDg6Qt2K+P4wBfLblL0k4C4YUdLnpGYEDIth+i8XsRpFlogx
CAFyH9+knYsDbR43UJ9shtc42Ybd40Afihj8KnYKXzchyQ42aC8aZ/h5hyZ28yVy
Oj3Vos0VdBIs/gAyJ/4yyQFCXYte64I7ssrlbGRaco4nKF3HmaNhxwyKyJafz19e
HwIDAQAB
-----END PUBLIC KEY-----
PEM;

    private const SANDBOX_PUBLIC_KEY = <<<'PEM'
-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAwpb91cEYuyJNQepZAVfP
ZIlPZfNUefH+n6w9SW3fykqKu938cR7WadQv87oF2VuT+fDt7kqeRziTmPSUhqPU
ys/V2Q1rlfJuXbE+Gga37t7zwd0egQ+KyOEHQOpcTwKmtZ81ieGHynAQzsn1We3j
wt760MsCPJ7GMT141ByQM+yW1Bx+4SG3IGjXWyqOWrcXsxAvIXkpUD/jK/L958Cg
nZEgz0BSEh0QxYLITnW1lLokSx/dTianWPFEhMC9BgijempgNXHNfcVirg1lPSyg
z7KqoKUN0oHqWLr2U1A+7kqrl6O2nx3CKs1bj1hToT1+p4kcMoHXA7kA+VBLUpEs
VwIDAQAB
-----END PUBLIC KEY-----
PEM;

    /** @var list<\OpenSSLAsymmetricKey> */
    private array $keys = [];

    /**
     * @param  list<string>  $publicKeysPem  One or more PEM public keys. Pass the old and new key during a key rotation.
     */
    public function __construct(array $publicKeysPem)
    {
        if ($publicKeysPem === []) {
            throw new ValidationException('At least one public key is required.');
        }

        foreach ($publicKeysPem as $pem) {
            $key = trim($pem) === '' ? false : @openssl_pkey_get_public($pem);
            if ($key === false) {
                throw new ValidationException('Invalid PEM public key.');
            }

            $this->keys[] = $key;
        }
    }

    public static function production(): self
    {
        return new self([self::PRODUCTION_PUBLIC_KEY]);
    }

    public static function sandbox(): self
    {
        return new self([self::SANDBOX_PUBLIC_KEY]);
    }

    /**
     * @param  string  $rawBody  The request body exactly as received.
     * @param  string  $signatureBase64  The X-Signature-SHA256 header value.
     */
    public function verify(string $rawBody, string $signatureBase64): bool
    {
        $signature = base64_decode(trim($signatureBase64), true);
        if ($signature === false || $signature === '') {
            return false;
        }

        foreach ($this->keys as $key) {
            if (openssl_verify($rawBody, $signature, $key, OPENSSL_ALGO_SHA256) === 1) {
                return true;
            }
        }

        return false;
    }
}
