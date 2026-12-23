<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\Webhook;

use OpenSSLAsymmetricKey;
use PHPUnit\Framework\TestCase;
use Sujip\Wise\Exceptions\ValidationException;
use Sujip\Wise\Resources\Webhook\WebhookSignatureVerifier;

final class WebhookSignatureVerifierTest extends TestCase
{
    private const BODY = '{"data":{"resource":{"id":3002}},"event_type":"transfers#state-change","schema_version":"4.0.0"}';

    public function test_accepts_a_valid_signature(): void
    {
        [$private, $public] = $this->keyPair();
        $verifier = new WebhookSignatureVerifier([$public]);

        self::assertTrue($verifier->verify(self::BODY, $this->sign(self::BODY, $private)));
    }

    public function test_ignores_whitespace_around_the_header_value(): void
    {
        [$private, $public] = $this->keyPair();
        $verifier = new WebhookSignatureVerifier([$public]);

        self::assertTrue($verifier->verify(self::BODY, "  {$this->sign(self::BODY, $private)}\n"));
    }

    public function test_rejects_a_changed_body(): void
    {
        [$private, $public] = $this->keyPair();
        $verifier = new WebhookSignatureVerifier([$public]);
        $signature = $this->sign(self::BODY, $private);

        self::assertFalse($verifier->verify(self::BODY.' ', $signature));
        self::assertFalse($verifier->verify(str_replace('3002', '3003', self::BODY), $signature));
    }

    public function test_rejects_a_signature_from_another_key(): void
    {
        [, $public] = $this->keyPair();
        [$otherPrivate] = $this->keyPair();
        $verifier = new WebhookSignatureVerifier([$public]);

        self::assertFalse($verifier->verify(self::BODY, $this->sign(self::BODY, $otherPrivate)));
    }

    public function test_rejects_malformed_signatures_without_throwing(): void
    {
        [$private, $public] = $this->keyPair();
        $verifier = new WebhookSignatureVerifier([$public]);
        $valid = $this->sign(self::BODY, $private);

        self::assertFalse($verifier->verify(self::BODY, ''));
        self::assertFalse($verifier->verify(self::BODY, '   '));
        self::assertFalse($verifier->verify(self::BODY, 'not base64 !!!'));
        self::assertFalse($verifier->verify(self::BODY, substr($valid, 0, 40)));
        self::assertFalse($verifier->verify(self::BODY, 'sha256='.$valid));
    }

    public function test_accepts_either_key_during_rotation(): void
    {
        [$oldPrivate, $oldPublic] = $this->keyPair();
        [$newPrivate, $newPublic] = $this->keyPair();
        $verifier = new WebhookSignatureVerifier([$oldPublic, $newPublic]);

        self::assertTrue($verifier->verify(self::BODY, $this->sign(self::BODY, $oldPrivate)));
        self::assertTrue($verifier->verify(self::BODY, $this->sign(self::BODY, $newPrivate)));
    }

    public function test_requires_at_least_one_key(): void
    {
        $this->expectException(ValidationException::class);
        new WebhookSignatureVerifier([]);
    }

    public function test_rejects_invalid_pem(): void
    {
        $this->expectException(ValidationException::class);
        new WebhookSignatureVerifier(['not a key']);
    }

    public function test_rejects_blank_pem(): void
    {
        $this->expectException(ValidationException::class);
        new WebhookSignatureVerifier(['  ']);
    }

    public function test_published_wise_keys_are_valid_2048_bit_rsa_keys(): void
    {
        foreach ([WebhookSignatureVerifier::sandbox(), WebhookSignatureVerifier::production()] as $verifier) {
            $keys = (new \ReflectionProperty($verifier, 'keys'))->getValue($verifier);
            self::assertCount(1, $keys);
            $details = openssl_pkey_get_details($keys[0]);
            self::assertIsArray($details);
            self::assertSame(OPENSSL_KEYTYPE_RSA, $details['type']);
            self::assertSame(2048, $details['bits']);
        }
    }

    public function test_sandbox_and_production_keys_differ(): void
    {
        [$private] = $this->keyPair();
        $signature = $this->sign(self::BODY, $private);

        self::assertFalse(WebhookSignatureVerifier::sandbox()->verify(self::BODY, $signature));
        self::assertFalse(WebhookSignatureVerifier::production()->verify(self::BODY, $signature));
    }

    /**
     * @return array{0: OpenSSLAsymmetricKey, 1: string}
     */
    private function keyPair(): array
    {
        $private = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        if ($private === false) {
            self::markTestSkipped('OpenSSL cannot generate keys in this environment.');
        }

        $details = openssl_pkey_get_details($private);
        self::assertIsArray($details);

        return [$private, $details['key']];
    }

    private function sign(string $body, OpenSSLAsymmetricKey $private): string
    {
        self::assertTrue(openssl_sign($body, $signature, $private, OPENSSL_ALGO_SHA256));

        return base64_encode($signature);
    }
}
