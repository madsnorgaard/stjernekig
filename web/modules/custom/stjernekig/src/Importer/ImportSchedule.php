<?php

declare(strict_types=1);

namespace Drupal\stjernekig\Importer;

/**
 * Decides which absent dates cron should ask the source for.
 */
final class ImportSchedule {

  /**
   * Days, counting back from today, in which an absent entry is merely late.
   *
   * NASA publishes just after midnight US Eastern, so cron always asks for
   * today's date hours before it exists.
   */
  public const PENDING_DAYS = 2;

  /**
   * How long to leave an older gap alone; APOD occasionally backfills.
   */
  public const GAP_RECHECK_SECONDS = 7 * 86400;

  /**
   * How long an unanswered queue item blocks queueing the same date again.
   */
  public const QUEUED_TTL_SECONDS = 6 * 3600;

  /**
   * Pick the dates worth queueing now.
   *
   * @param string[] $absent
   *   Dates (YYYY-MM-DD) the archive does not hold.
   * @param array<string, int> $knownMissing
   *   Date => time the source last answered that it has no entry.
   * @param array<string, int> $queued
   *   Date => time cron last queued it.
   * @param int $now
   *   Current timestamp.
   *
   * @return string[]
   *   The dates to queue.
   */
  public static function due(array $absent, array $knownMissing, array $queued, int $now): array {
    $pendingFrom = date('Y-m-d', $now - self::PENDING_DAYS * 86400);
    $due = [];
    foreach ($absent as $date) {
      $answered = $knownMissing[$date] ?? NULL;
      $queuedAt = $queued[$date] ?? NULL;
      // Still waiting in the queue, e.g. because the source is down.
      if ($queuedAt !== NULL && $queuedAt > $now - self::QUEUED_TTL_SECONDS && ($answered === NULL || $answered < $queuedAt)) {
        continue;
      }
      if ($answered !== NULL && $date < $pendingFrom && $answered > $now - self::GAP_RECHECK_SECONDS) {
        continue;
      }
      $due[] = $date;
    }
    return $due;
  }

}
