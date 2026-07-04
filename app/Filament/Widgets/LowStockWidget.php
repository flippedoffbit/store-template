<?php

namespace App\Filament\Widgets;

use App\Models\InventoryItem;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockWidget extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Low stock')
            ->query(
                InventoryItem::query()
                    ->whereNotNull('low_stock_threshold')
                    ->whereRaw('(on_hand - reserved) <= low_stock_threshold')
            )
            ->columns([
                TextColumn::make('productVariant.sku')->label('SKU'),
                TextColumn::make('on_hand'),
                TextColumn::make('reserved'),
                TextColumn::make('available')->state(fn (InventoryItem $record) => $record->available()),
                TextColumn::make('low_stock_threshold')->label('Threshold'),
            ])
            ->paginated([5]);
    }
}
