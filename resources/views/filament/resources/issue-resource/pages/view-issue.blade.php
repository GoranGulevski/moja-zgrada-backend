<x-filament-panels::page>
    {{-- 🔹 Детали и слики --}}
    {{ $this->infolist }}

    {{-- 🔹 Коментари --}}
    <div class="mt-6 p-6 rounded-xl border border-white/10 bg-white/5">
        <h3 class="text-lg font-semibold mb-3">Коментари</h3>
        <p class="text-sm text-gray-400 mb-4">
            Сите коментари поврзани со овој проблем.
        </p>

        {{-- Листа на коментари --}}
        <div class="space-y-3 max-h-[400px] overflow-y-auto pr-2">
            @forelse ($this->record->comments()->with('user')->latest()->get() as $comment)
                <div class="bg-white/5 border border-white/10 rounded-lg p-3">
                    <div class="text-sm font-semibold text-gray-200">
                        {{ $comment->user->name ?? 'Корисник' }}
                    </div>
                    <div class="text-gray-300 text-sm mt-1 whitespace-pre-line">
                        {{ $comment->body }}
                    </div>
                    <div class="text-xs text-gray-500 mt-2 flex items-center gap-1">
                        <x-heroicon-o-clock class="w-4 h-4" />
                        {{ $comment->created_at->format('d.m.Y H:i') }}
                    </div>
                </div>
            @empty
                <div class="text-gray-400 italic">Нема коментари засега.</div>
            @endforelse
        </div>

        {{-- 🔹 Форма за нов коментар --}}
        <form wire:submit.prevent="addComment" class="mt-5 border-t border-white/10 pt-4">
            <div class="flex items-start gap-3">
                <textarea
                    wire:model.defer="new_comment"
                    rows="3"
                    class="flex-1 w-full rounded-lg bg-gray-800 text-gray-200 border border-white/10 p-3 resize-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                    placeholder="Напиши нов коментар..."
                ></textarea>

                <button
                    type="submit"
                    class="shrink-0 px-4 py-2 bg-primary-600 hover:bg-primary-500 text-white rounded-lg transition"
                >
                    💬 Објави
                </button>
            </div>

            @error('new_comment')
                <p class="text-sm text-red-500 mt-2">{{ $message }}</p>
            @enderror
        </form>
    </div>
</x-filament-panels::page>
