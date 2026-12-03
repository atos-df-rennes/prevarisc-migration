<?php

declare(strict_types=1);

namespace App\Tests\Platau;

use App\Platau\PlatauConsole;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;

final class PlatauConsoleTest extends TestCase
{
    public function testTimestampedMessagesRemainRawAndReporterUsesTheSameFormat(): void
    {
        $output = new BufferedOutput(decorated: true);
        PlatauConsole::write($output, '<info>message</info>');
        PlatauConsole::reporter($output)('<error>diagnostic</error>');

        $this->assertMatchesRegularExpression(
            '/^\[\d{2}-\d{2}-\d{4} \d{2}:\d{2}:\d{2}\] <info>message<\/info>\R\[\d{2}-\d{2}-\d{4} \d{2}:\d{2}:\d{2}\] <error>diagnostic<\/error>\R$/',
            $output->fetch(),
        );
    }

    public function testQuietOutputDoesNotDisplayMessages(): void
    {
        $output = new BufferedOutput(OutputInterface::VERBOSITY_QUIET);
        PlatauConsole::reporter($output)('message');

        $this->assertSame('', $output->fetch());
    }
}
