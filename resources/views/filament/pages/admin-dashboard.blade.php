<x-filament-panels::page>
    <x-filament::section>
        <h1 class="text-xl font-semibold">Добредојде на Админ Панелот 👋</h1>
        <p class="text-gray-500 mb-4">Следи ги сите активности во зградата на едно место.</p>
    </x-filament::section>

    <x-filament-widgets::widgets :widgets="$this->getWidgets()" />
</x-filament-panels::page>