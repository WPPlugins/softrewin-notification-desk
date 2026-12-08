<?php

declare (strict_types=1);
namespace SoftrewinNotificationDeskVendor\Jose\Component\Encryption\Algorithm\KeyEncryption;

use SoftrewinNotificationDeskVendor\AESKW\Wrapper as WrapperInterface;
use SoftrewinNotificationDeskVendor\Jose\Component\Core\Exception\MissingDependencyException;
use Override;
abstract readonly class AbstractECDHAESKW implements KeyAgreementWithKeyWrapping
{
    public function __construct()
    {
        if (!interface_exists(WrapperInterface::class)) {
            throw new MissingDependencyException('Please install "spomky-labs/aes-key-wrap" to use AES-KW algorithms');
        }
    }
    #[Override]
    public function allowedKeyTypes(): array
    {
        return ['EC', 'OKP'];
    }
    #[Override]
    public function getKeyManagementMode(): string
    {
        return self::MODE_WRAP;
    }
    abstract protected function getWrapper(): WrapperInterface;
    abstract protected function getKeyLength(): int;
}
