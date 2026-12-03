<?php

declare(strict_types=1);

namespace App\Platau;

use Symfony\Component\Console\Output\OutputInterface;

final class PlatauConsole
{
    public static function write(OutputInterface $output, string $message): void
    {
        $output->writeln(sprintf('[%s] %s', date('d-m-Y H:i:s'), $message), OutputInterface::OUTPUT_RAW);
    }

    /** @return \Closure(string): void */
    public static function reporter(OutputInterface $output): \Closure
    {
        return static function (string $message) use ($output): void {
            self::write($output, $message);
        };
    }
}
