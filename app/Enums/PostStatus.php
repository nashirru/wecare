<?php

namespace App\Enums;

enum PostStatus: string
{
    case Draft = 'draft';
    case Review = 'review';
    case Scheduled = 'scheduled';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Review => 'Review',
            self::Scheduled => 'Terjadwal',
            self::Published => 'Terbit',
        };
    }

    public function isPublishedOrScheduled(): bool
    {
        return $this === self::Published || $this === self::Scheduled;
    }
}
