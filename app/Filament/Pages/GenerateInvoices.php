<?php

namespace App\Filament\Pages;

use App\Models\Apartment;
use App\Models\Payment;
use Filament\Forms;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;




class GenerateInvoices extends Page
{
    
    protected static ?string $navigationIcon  = 'heroicon-o-document-currency-dollar';
    protected static ?string $navigationGroup = 'Финансии';
    protected static ?string $navigationLabel = 'Генерирај фактури';
    protected static ?string $title           = 'Генерирај фактури за сите станови';
    protected static ?string $slug            = 'generate-invoices';
    protected static string  $view            = 'filament.pages.generate-invoices';
    protected static ?int    $navigationSort  = 3;

    public $month;
    public $year;
    public $base_amount   = 1000;  // денари
    public $price_per_m2  = 10;    // денари по м2
    public $preview       = [];

    /** ✅ Почетно поставување */
    public function mount(): void
    {
        $this->month = now()->translatedFormat('F');
        $this->year  = now()->format('Y');
        $this->generatePreview();
    }

    /** ✅ Livewire property за прикажување во blade */
    public function getSelectedPeriodProperty(): string
    {
        return "{$this->month} {$this->year}";
    }

    /** ✅ Backward compatibility (ако Blade го повика како метод) */
    public function getSelectedPeriod(): string
    {
        return $this->selectedPeriod;
    }

    /** ➤ Preview пресметка пред реално креирање */
    public function generatePreview(): void
    {
        $base  = (float) $this->base_amount;
        $price = (float) $this->price_per_m2;

        $this->preview = Apartment::with('users')
            ->get()
            ->map(function ($apartment) use ($base, $price) {
                $area  = (float) ($apartment->area ?? 0);
                $total = $base + ($price * $area);
                $users = $apartment->users->pluck('name')->join(', ') ?: '—';

                return [
                    'apartment' => $apartment->number,
                    'area'      => $area,
                    'total'     => number_format($total, 2, '.', ','),
                    'users'     => $users,
                ];
            })
            ->toArray();
    }

    /** ✅ Реално генерирање на фактури */
    public function generateInvoices(): void
    {
        Log::info('📌 GenerateInvoices started...');
        Log::info('✅ Finished inserting payments.');
        $base   = (float) $this->base_amount;
        $price  = (float) $this->price_per_m2;
        $period = ucfirst(strtolower($this->month)) . " {$this->year}";

        // ⛔ Stop ако за овој месец постојат фактури
        if (Payment::where('month', $period)->exists()) {
            Notification::make()
                ->title("⚠️ Фактурите за {$period} веќе постојат.")
                ->warning()
                ->send();
            return;
        }

        DB::transaction(function () use ($period, $base, $price) {
            $apartments = Apartment::with('users')->get();

            foreach ($apartments as $apartment) {
                $area  = (float) ($apartment->area ?? 0);
                $total = $base + ($price * $area);

                foreach ($apartment->users as $user) {
                    Payment::create([
                        'user_id'      => $user->id,
                        'apartment_id' => $apartment->id,
                        'month'        => $period,
                        'description'  => "Месечни трошоци - {$period}",
                        'base_amount'  => $base,
                        'price_per_m2' => $price,
                        'total_amount' => $total, // твојата база
                        'amount'       => $total, // за frontend/PWA
                        'status'       => 'unpaid',
                        'type'         => 'maintenance',
                        'issued_at'    => now(),
                    ]);
                }
            }
        });

        Notification::make()
            ->title("✅ Успешно креирани фактури за {$period}!")
            ->success()
            ->send();

        // Рефреш на preview
        $this->generatePreview();
    }

    /** 📋 Форма над табелата */
    protected function getFormSchema(): array
    {
        return [
            Forms\Components\Grid::make(4)
                ->schema([
                    Forms\Components\Select::make('month')
                        ->label('Месец')
                        ->options([
                            'Јануари' => 'Јануари', 'Февруари' => 'Февруари', 'Март' => 'Март',
                            'Април' => 'Април', 'Мај' => 'Мај', 'Јуни' => 'Јуни',
                            'Јули' => 'Јули', 'Август' => 'Август', 'Септември' => 'Септември',
                            'Октомври' => 'Октомври', 'Ноември' => 'Ноември', 'Декември' => 'Декември',
                        ])
                        ->default(now()->translatedFormat('F'))
                        ->reactive()
                        ->afterStateUpdated(fn () => $this->generatePreview()),

                    Forms\Components\Select::make('year')
                        ->label('Година')
                        ->options(array_combine(
                            range(now()->year - 1, now()->year + 1),
                            range(now()->year - 1, now()->year + 1)
                        ))
                        ->default(now()->year)
                        ->reactive()
                        ->afterStateUpdated(fn () => $this->generatePreview()),

                    Forms\Components\TextInput::make('base_amount')
                        ->label('Основна такса (ден)')
                        ->numeric()
                        ->default(1000)
                        ->reactive()
                        ->afterStateUpdated(fn () => $this->generatePreview()),

                    Forms\Components\TextInput::make('price_per_m2')
                        ->label('Цена по m² (ден)')
                        ->numeric()
                        ->default(10)
                        ->reactive()
                        ->afterStateUpdated(fn () => $this->generatePreview()),
                ]),
        ];
    }

    /** 🔘 Action копче */
    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('generate')
                ->label('💰 Генерирај фактури')
                ->color('success')
                ->icon('heroicon-o-bolt')
                ->requiresConfirmation()
                ->modalHeading('Потврда')
                ->modalSubheading('Ова ќе создаде фактури за сите станови.')
                ->modalButton('Да, генерирај')
                ->action('generateInvoices'),
        ];
    }
}
