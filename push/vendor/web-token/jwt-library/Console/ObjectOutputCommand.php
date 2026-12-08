<?php

declare (strict_types=1);
namespace SoftrewinNotificationDeskVendor\Jose\Component\Console;

use SoftrewinNotificationDeskVendor\Jose\Component\Core\Util\JsonConverter;
use JsonSerializable;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Command\Command;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Input\InputInterface;
use SoftrewinNotificationDeskVendor\Symfony\Component\Console\Output\OutputInterface;
abstract class ObjectOutputCommand extends Command
{
    protected function prepareJsonOutput(InputInterface $input, OutputInterface $output, JsonSerializable $json): void
    {
        $data = JsonConverter::encode($json);
        $output->write($data);
    }
}
