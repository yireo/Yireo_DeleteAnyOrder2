<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Command;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\DeleteAnyOrder2\Command\AnalyseDatabase;
use Yireo\DeleteAnyOrder2\Fixer\Fixer;

class AnalyseDatabaseTest extends TestCase
{
    public function testWritesAnalysisToOutput(): void
    {
        $fixer = $this->createMock(Fixer::class);
        $fixer->expects($this->once())->method('analyse')->willReturnCallback(function (callable $callback) {
            $callback('Found 3 order orphans in sales_order_grid');
        });
        $fixer->expects($this->never())->method('fix');

        $command = new AnalyseDatabase($fixer);
        $this->assertSame('deleteanyorder:analyse', $command->getName());

        $commandTester = new CommandTester($command);
        $result = $commandTester->execute([]);

        $this->assertSame(Command::SUCCESS, $result);
        $this->assertStringContainsString('Found 3 order orphans in sales_order_grid', $commandTester->getDisplay());
    }
}
