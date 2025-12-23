<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Forms;
use Filament\Pages\Page;
use Filament\Notifications\Notification;

class SystemSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cog';
    protected static ?string $navigationGroup = 'Систем';
    protected static ?string $navigationLabel = 'Подесувања';
    protected static ?string $slug = 'settings';
    protected static ?string $title = 'Системски подесувања';
    protected static string $view = 'filament.pages.system-settings';
    protected static ?int $navigationSort = 8;

    public $base_amount;
    public $price_per_m2;
    public $company_name;
    public $email;
    public $phone;
    public $address;
    public $logo;

    public function mount(): void
    {
        $this->base_amount = Setting::get('base_amount', 1000);
        $this->price_per_m2 = Setting::get('price_per_m2', 10);
        $this->company_name = Setting::get('company_name', 'Moja Zgrada DOO');
        $this->email = Setting::get('email', 'info@mojazgrada.mk');
        $this->phone = Setting::get('phone', '+389 70 123 456');
        $this->address = Setting::get('address', 'Скопје, Македонија');
        $this->logo = Setting::get('logo');
    }

    protected function getFormSchema(): array
    {
        return [
            Forms\Components\Section::make('Финансиски параметри')
                ->schema([
                    Forms\Components\TextInput::make('base_amount')
                        ->label('Основна такса (денари)')
                        ->numeric()
                        ->required(),
                    Forms\Components\TextInput::make('price_per_m2')
                        ->label('Цена по m² (денари)')
                        ->numeric()
                        ->required(),
                ]),

            Forms\Components\Section::make('Информации за компанијата')
                ->schema([
                    Forms\Components\TextInput::make('company_name')->label('Име на компанија'),
                    Forms\Components\TextInput::make('email')->label('Е-пошта'),
                    Forms\Components\TextInput::make('phone')->label('Телефон'),
                    Forms\Components\TextInput::make('address')->label('Адреса'),
                ]),

            Forms\Components\Section::make('Лого')
                ->schema([
                    Forms\Components\FileUpload::make('logo')
                        ->label('Лого на системот')
                        ->directory('logos')
                        ->image()
                        ->imageEditor()
                        ->maxSize(2048),
                ]),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('save')
                ->label('💾 Зачувај подесувања')
                ->color('success')
                ->icon('heroicon-o-check')
                ->action('saveSettings'),
        ];
    }

    public function saveSettings(): void
    {
        Setting::set('base_amount', $this->base_amount);
        Setting::set('price_per_m2', $this->price_per_m2);
        Setting::set('company_name', $this->company_name);
        Setting::set('email', $this->email);
        Setting::set('phone', $this->phone);
        Setting::set('address', $this->address);
        Setting::set('logo', $this->logo);

        Notification::make()
            ->title('✅ Подесувањата се успешно зачувани!')
            ->success()
            ->send();
    }
}
