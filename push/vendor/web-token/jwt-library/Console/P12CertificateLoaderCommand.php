<?php

declare (strict_types=1);
namespace SoftrewinNotificationDeskVendor\Jose\Component\Console;

use SoftrewinNotificationDeskVendor\Jose\Component\Core\Exception\InvalidArgumentException;
use Override;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Attribute\AsCommand;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Input\InputArgument;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Input\InputInterface;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Input\InputOption;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Output\OutputInterface;
use function is_string;
#[AsCommand(name: 'key:load:p12', description: 'Load a key from a P12 certificate file.')]
final class P12CertificateLoaderCommand extends GeneratorCommand
{
    #[Override]
    protected function configure(): void
    {
        parent::configure();
        $this->addArgument('file', InputArgument::REQUIRED, 'Filename of the P12 certificate.')->addOption('secret', 's', InputOption::VALUE_OPTIONAL, 'Secret if the key is encrypted.');
    }
    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $file = $input->getArgument('file');
        $password = $input->getOption('secret');
        if (!is_string($file)) {
            throw new InvalidArgumentException('Invalid file');
        }
        if (!is_string($password)) {
            throw new InvalidArgumentException('Invalid secret');
        }
        $args = $this->getOptions($input);
        $jwk = $this->getJwkFactory()->fromPKCS12CertificateFile($file, $password, $args);
        $this->prepareJsonOutput($input, $output, $jwk);
        return self::SUCCESS;
    }
}
