<?php

declare(strict_types=1);

namespace Tests\Support;

use CBOR\ByteStringObject;
use CBOR\MapObject;
use CBOR\NegativeIntegerObject;
use CBOR\TextStringObject;
use CBOR\UnsignedIntegerObject;
use OpenSSLAsymmetricKey;

/**
 * Answers passkey requests the way a phone or laptop does, with real signatures.
 */
final class SoftwareSecurityKey
{
    private const int USER_PRESENT_AND_VERIFIED = 0x05;

    private const int HAS_CREDENTIAL = 0x40;

    private readonly OpenSSLAsymmetricKey $key;

    private readonly string $id;

    private string $userHandle = '';

    private int $counter = 0;

    public function __construct(private readonly string $origin, private readonly string $host)
    {
        $this->key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $this->id = random_bytes(32);
    }

    /**
     * @param  array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function register(array $options): array
    {
        $this->userHandle = $options['user']['id'];
        $credential = str_repeat("\0", 16) . pack('n', mb_strlen($this->id, '8bit')) . $this->id . $this->publicKey();
        $attestation = MapObject::create()
            ->add(TextStringObject::create('fmt'), TextStringObject::create('none'))
            ->add(TextStringObject::create('attStmt'), MapObject::create())
            ->add(TextStringObject::create('authData'), ByteStringObject::create($this->authenticatorData(self::HAS_CREDENTIAL) . $credential));

        return $this->credential([
            'clientDataJSON' => $this->encode($this->clientData('webauthn.create', $options['challenge'])),
            'attestationObject' => $this->encode((string) $attestation),
            'transports' => ['internal'],
        ]);
    }

    /**
     * @param  array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function answer(array $options): array
    {
        $clientData = $this->clientData('webauthn.get', $options['challenge']);
        $data = $this->authenticatorData();
        openssl_sign($data . hash('sha256', $clientData, binary: true), $signature, $this->key, OPENSSL_ALGO_SHA256);

        return $this->credential([
            'clientDataJSON' => $this->encode($clientData),
            'authenticatorData' => $this->encode($data),
            'signature' => $this->encode($signature),
            'userHandle' => $this->userHandle,
        ]);
    }

    /**
     * @param  array<string, mixed> $response
     * @return array<string, mixed>
     */
    private function credential(array $response): array
    {
        return ['id' => $this->encode($this->id), 'rawId' => $this->encode($this->id), 'type' => 'public-key', 'clientExtensionResults' => (object) [], 'response' => $response];
    }

    private function clientData(string $type, string $challenge): string
    {
        return (string) json_encode(['type' => $type, 'challenge' => $challenge, 'origin' => $this->origin, 'crossOrigin' => false], JSON_UNESCAPED_SLASHES);
    }

    private function authenticatorData(int $flags = 0): string
    {
        return hash('sha256', $this->host, binary: true) . chr(self::USER_PRESENT_AND_VERIFIED | $flags) . pack('N', ++$this->counter);
    }

    private function publicKey(): string
    {
        $point = openssl_pkey_get_details($this->key)['ec'];
        // Through hex, because the bytes aren't text.
        $pad = fn (string $value): string => (string) hex2bin(mb_str_pad(bin2hex($value), 64, '0', STR_PAD_LEFT));

        return (string) MapObject::create()
            ->add(UnsignedIntegerObject::create(1), UnsignedIntegerObject::create(2))
            ->add(UnsignedIntegerObject::create(3), NegativeIntegerObject::create(-7))
            ->add(NegativeIntegerObject::create(-1), UnsignedIntegerObject::create(1))
            ->add(NegativeIntegerObject::create(-2), ByteStringObject::create($pad($point['x'])))
            ->add(NegativeIntegerObject::create(-3), ByteStringObject::create($pad($point['y'])));
    }

    private function encode(string $bytes): string
    {
        return mb_rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
