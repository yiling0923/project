<?php

namespace App\Enums;

/**
 * Task status. Labels and chip colours are the same as the mock (TC in js/project.js).
 * The order of the cases is the order used when sorting by Status.
 */
enum TaskStatus: string
{
    case Done = 'Done';
    case InProgress = 'In progress';
    case InReview = 'In review';
    case NotStarted = 'Not started';
    case Paused = 'Paused';
    case Rework = 'Rework';
    case Blocked = 'Blocked';

    public function chip(): string
    {
        return match ($this) {
            self::Done => 'c-green',
            self::InProgress => 'c-sky',
            self::InReview => 'c-violet',
            self::NotStarted => 'c-gray',
            self::Paused => 'c-amber',
            self::Rework => 'c-red',
            self::Blocked => 'c-orange',
        };
    }

    public function sortOrder(): int
    {
        return array_search($this, self::cases(), true);
    }

    /** Statuses where the person can still write an update (mock OPEN_ST). */
    public static function open(): array
    {
        return [self::NotStarted, self::InProgress, self::Rework, self::Paused];
    }
}
