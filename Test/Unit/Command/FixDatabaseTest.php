<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Command;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\DeleteAnyOrder2\Command\FixDatabase;
use Yireo\DeleteAnyOrder2\Fixer\Fixer;
use Yireo\DeleteAnyOrder2\Logger\AuditLogger;

class FixDatabaseTest extends TestCase
{
    public function testDryRunOnlyAnalyses(): void
    {
        $fixer = $this->createMock(Fixer::class);
        $fixer->expects($this->once())->method('analyse')->willReturnCallback(function (callable $callback) {
            $callback('Found 1 order orphans in sales_order_grid');
        });
        $fixer->expects($this->never())->method('fix');

        $auditLogger = $this->createMock(AuditLogger::class);
        $auditLogger->expects($this->never())->method('log');

        $commandTester = new CommandTester(new FixDatabase($fixer, $auditLogger));
        $result = $commandTester->execute(['--dry-run' => true]);

        $this->assertSame(Command::SUCCESS, $result);
        $this->assertStringContainsString('Found 1 order orphans in sales_order_grid', $commandTester->getDisplay());
    }

    public function testDoesNotFixWithoutConfirmation(): void
    {
        $fixer = $this->createMock(Fixer::class);
        $fixer->expects($this->never())->method('fix');

        $commandTester = new CommandTester(new FixDatabase($fixer, $this->createMock(AuditLogger::class)));
        $commandTester->setInputs(['no']);
        $result = $commandTester->execute([], ['interactive' => true]);

        $this->assertSame(Command::FAILURE, $result);
        $this->assertStringContainsString('Aborted', $commandTester->getDisplay());
    }

    public function testFixesAndLogsWithForce(): void
    {
        $fixer = $this->createMock(Fixer::class);
        $fixer->expects($this->once())->method('fix')->willReturn(['sales_order_grid' => 2]);

        $auditLogger = $this->createMock(AuditLogger::class);
        $auditLogger->expects($this->once())->method('log')
            ->with('Fixed the database', ['deleted_rows' => ['sales_order_grid' => 2]], AuditLogger::ACTOR_CLI);

        $commandTester = new CommandTester(new FixDatabase($fixer, $auditLogger));
        $result = $commandTester->execute(['--force' => true], ['interactive' => true]);

        $this->assertSame(Command::SUCCESS, $result);
    }

    public function testFixesWhenNotInteractive(): void
    {
        $fixer = $this->createMock(Fixer::class);
        $fixer->expects($this->once())->method('fix')->willReturn(['sales_order_grid' => 0]);

        $commandTester = new CommandTester(new FixDatabase($fixer, $this->createMock(AuditLogger::class)));
        $result = $commandTester->execute([], ['interactive' => false]);

        $this->assertSame(Command::SUCCESS, $result);
    }

    public function testDoesNotLogFixWithoutOrders(): void
    {
        $fixer = $this->createMock(Fixer::class);
        $fixer->expects($this->once())->method('fix')->willReturnCallback(function (callable $callback) {
            $callback('No orders to clean up');
            return [];
        });

        $auditLogger = $this->createMock(AuditLogger::class);
        $auditLogger->expects($this->never())->method('log');

        $commandTester = new CommandTester(new FixDatabase($fixer, $auditLogger));
        $result = $commandTester->execute(['--force' => true]);

        $this->assertSame(Command::SUCCESS, $result);
        $this->assertStringContainsString('No orders to clean up', $commandTester->getDisplay());
    }
}
