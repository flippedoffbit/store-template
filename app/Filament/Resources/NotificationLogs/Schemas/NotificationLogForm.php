<?php

namespace App\Filament\Resources\NotificationLogs\Schemas;

use App\Enums\NotificationChannel;
use App\Enums\NotificationLogStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

/**
 * Notification logs are system-written records — every field is disabled
 * so this form only ever serves as a read-only detail view.
 */
class NotificationLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('channel')
                    ->options(NotificationChannel::class)
                    ->disabled(),
                TextInput::make('notifiable_type')
                    ->disabled(),
                TextInput::make('notifiable_id')
                    ->disabled(),
                TextInput::make('type')
                    ->disabled(),
                Select::make('status')
                    ->options(NotificationLogStatus::class)
                    ->disabled(),
                DateTimePicker::make('sent_at')
                    ->disabled(),
                Textarea::make('error')
                    ->disabled()
                    ->columnSpanFull(),
            ]);
    }
}
