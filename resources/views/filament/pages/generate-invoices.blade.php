<x-filament::page>
    <div class="space-y-6">

        {{-- 🔹 Форма за месец, година и тарифи --}}
        <div class="p-4 bg-white dark:bg-gray-800 rounded-xl shadow-sm">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">
                ⚙️ Подесувања на фактурирање
            </h2>

            {{ $this->form }}
        </div>

        {{-- 🔹 Преглед на пресметка пред генерирање --}}
        <div class="p-4 bg-white dark:bg-gray-800 rounded-xl shadow-sm">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">
                📋 Преглед за {{ $this->getSelectedPeriod() }}
            </h2>

            @if (empty($preview))
                <div class="text-center py-10 text-gray-500 dark:text-gray-400">
                    Нема достапни станови за генерирање фактури.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-left text-gray-700 dark:text-gray-200">
                        <thead class="bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-gray-100">
                            <tr>
                                <th class="px-4 py-2">🏢 Стан</th>
                                <th class="px-4 py-2">📐 Површина (m²)</th>
                                <th class="px-4 py-2">👤 Сопственик</th>
                                <th class="px-4 py-2">👥 Корисници</th>
                                <th class="px-4 py-2 text-right">💰 Вкупно (ден)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($preview as $row)
                                <tr>
                                    <td class="px-4 py-2 font-medium text-gray-800 dark:text-gray-100">
                                        {{ $row['apartment'] }}
                                    </td>
                                    <td class="px-4 py-2">
                                        {{ $row['area'] }}
                                    </td>
                                    <td class="px-4 py-2">
                                        {{ $row['owner'] ?? '—' }}
                                    </td>
                                    <td class="px-4 py-2 text-gray-600 dark:text-gray-300">
                                        {{ $row['users'] ?? '—' }}
                                    </td>
                                    <td class="px-4 py-2 text-right font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $row['total'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- 🔹 Копче за генерирање фактури --}}
        <div class="flex justify-end">
            <x-filament::button
                wire:click="generateInvoices"
                color="success"
                icon="heroicon-o-bolt"
                class="px-6 py-2 text-base"
            >
                💰 Генерирај фактури
            </x-filament::button>
        </div>
    </div>
</x-filament::page>
