<?php

declare(strict_types=1);

namespace Drupal\Tests\stjernekig\Unit;

use Drupal\stjernekig\Importer\ImportSchedule;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\stjernekig\Importer\ImportSchedule
 * @group stjernekig
 */
final class ImportScheduleTest extends UnitTestCase {

  private const NOW = 1797000000;

  /**
   * A date relative to NOW.
   */
  private static function day(int $daysAgo): string {
    return date('Y-m-d', self::NOW - $daysAgo * 86400);
  }

  /**
   * Today is retried an hour after the source said it had nothing yet.
   *
   * @covers ::due
   */
  public function testTodayIsRetriedAfterAnEarlyMiss(): void {
    $today = self::day(0);
    $due = ImportSchedule::due(
      [$today],
      [$today => self::NOW - 3600],
      [$today => self::NOW - 3700],
      self::NOW,
    );
    $this->assertSame([$today], $due);
  }

  /**
   * An older gap the source recently denied is left alone for a week.
   *
   * @covers ::due
   */
  public function testOldGapWaitsOneWeek(): void {
    $gap = self::day(5);
    $this->assertSame([], ImportSchedule::due([$gap], [$gap => self::NOW - 86400], [], self::NOW));
    $this->assertSame([$gap], ImportSchedule::due([$gap], [$gap => self::NOW - 8 * 86400], [], self::NOW));
  }

  /**
   * A date still sitting in the queue is not queued twice.
   *
   * @covers ::due
   */
  public function testUnansweredQueueItemBlocksRequeue(): void {
    $today = self::day(0);
    $this->assertSame([], ImportSchedule::due([$today], [], [$today => self::NOW - 3600], self::NOW));
    $this->assertSame([], ImportSchedule::due([$today], [$today => self::NOW - 7200], [$today => self::NOW - 3600], self::NOW));
    $this->assertSame([$today], ImportSchedule::due([$today], [], [$today => self::NOW - 7 * 3600], self::NOW));
  }

  /**
   * A date never asked for is always due.
   *
   * @covers ::due
   */
  public function testUnknownDatesAreDue(): void {
    $dates = [self::day(9), self::day(1), self::day(0)];
    $this->assertSame($dates, ImportSchedule::due($dates, [], [], self::NOW));
  }

}
