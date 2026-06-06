<?php

namespace App\Enums;

enum PostStatus: string
{
    case Pending = 'pending';
    case Generated = 'generated';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ожидание',
            self::Generated => 'Готово',
            self::Failed => 'Ошибка',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'yellow',
            self::Generated => 'green',
            self::Failed => 'red',
        };
    }
}
