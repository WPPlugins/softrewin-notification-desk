<?php

declare (strict_types=1);
namespace SoftrewinNotificationDeskVendor\Jose\Component\Console;

use SoftrewinNotificationDeskVendor\Jose\Component\Core\Exception\InvalidKeyException;
use SoftrewinNotificationDeskVendor\Jose\Component\Core\Exception\InvalidKeySetException;
use SoftrewinNotificationDeskVendor\Jose\Component\Core\JWK;
use SoftrewinNotificationDeskVendor\Jose\Component\Core\JWKSet;
use SoftrewinNotificationDeskVendor\Jose\Component\Core\Util\JsonConverter;
use Override;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Attribute\AsCommand;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Input\InputArgument;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Input\InputInterface;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Output\OutputInterface;
use function is_array;
use function is_string;
#[AsCommand(name: 'keyset:add:key', description: 'Add a key into a key set.')]
final class AddKeyIntoKeysetCommand extends ObjectOutputCommand
{
    #[Override]
    protected function configure(): void
    {
        parent::configure();
        $this->setHelp('This command adds a key at the end of a key set.')->addArgument('jwkset', InputArgument::REQUIRED, 'The JWKSet object')->addArgument('jwk', InputArgument::REQUIRED, 'The new JWK object');
    }
    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $jwkset = $this->getKeyset($input);
        $jwk = $this->getKey($input);
        $jwkset = $jwkset->with($jwk);
        $this->prepareJsonOutput($input, $output, $jwkset);
        return self::SUCCESS;
    }
    private function getKeyset(InputInterface $input): JWKSet
    {
        $jwkset = $input->getArgument('jwkset');
        if (!is_string($jwkset)) {
            throw new InvalidKeySetException('The argument must be a valid JWKSet.');
        }
        $json = JsonConverter::decode($jwkset, \true);
        if (!is_array($json)) {
            throw new InvalidKeySetException('The argument must be a valid JWKSet.');
        }
        return JWKSet::createFromKeyData($json);
    }
    private function getKey(InputInterface $input): JWK
    {
        $jwk = $input->getArgument('jwk');
        if (!is_string($jwk)) {
            throw new InvalidKeyException('The argument must be a valid JWK.');
        }
        $json = JsonConverter::decode($jwk, \true);
        if (!is_array($json)) {
            throw new InvalidKeyException('The argument must be a valid JWK.');
        }
        return new JWK($json);
    }
}
