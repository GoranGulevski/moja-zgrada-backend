<?php

namespace App\Filament\Resources\PaymentResource\Pages;

use App\Filament\Resources\PaymentResource;
use Filament\Actions;
use App\Filament\Pages\GenerateInvoices;
use Filament\Resources\Pages\ListRecords;



class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
{
    return [
        Actions\CreateAction::make(),
        Actions\Action::make('generateInvoices')
            ->label('Генерирај фактури')
            ->icon('heroicon-o-bolt')
            ->color('success')
            ->url(fn () => GenerateInvoices::getUrl())
            ->openUrlInNewTab(false),
    ];
}

}
