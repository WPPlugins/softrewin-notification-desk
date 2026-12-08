<?php

declare (strict_types=1);
namespace SoftrewinNotificationDeskVendor\Jose\Component\Console;

use SoftrewinNotificationDeskVendor\Jose\Component\Core\Exception\InvalidKeyException;
use SoftrewinNotificationDeskVendor\Jose\Component\Core\JWK;
use SoftrewinNotificationDeskVendor\Jose\Component\Core\Util\JsonConverter;
use Override;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Attribute\AsCommand;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Input\InputArgument;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Input\InputInterface;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Output\OutputInterface;
use function is_array;
use function is_string;
#[AsCommand(name: 'key:convert:public', description: 'Convert a private key into public key. Symmetric keys (shared keys) are not changed.')]
final class PublicKeyCommand extends ObjectOutputCommand
{
    #[Override]
    protected function configure(): void
    {
        parent::configure();
        $this->setHelp('This command converts a private key into a public key.')->addArgument('jwk', InputArgument::REQUIRED, 'The JWK object');
    }
    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $jwk = $this->getKey($input);
        $jwk = $jwk->toPublic();
        $this->prepareJsonOutput($input, $output, $jwk);
        return self::SUCCESS;
    }
    private function getKey(InputInterface $input): JWK
    {
        $jwk = $input->getArgument('jwk');
        if (!is_string($jwk)) {
            throw new InvalidKeyException('Invalid JWK');
        }
        $json = JsonConverter::decode($jwk, \true);
        if (!is_array($json)) {
            throw new InvalidKeyException('Invalid JWK');
        }
        return new JWK($json);
    }
}
