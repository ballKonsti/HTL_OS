<div class="grid w-full gap-6 xl:grid-cols-[minmax(0,1fr)_19rem] xl:items-stretch">
    <section class="min-w-0 p-1 sm:p-2">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-white">Bildvorschau</h2>
                <p class="mt-1 text-xs text-stone-400">Klicke auf das Bild, um es zu ersetzen.</p>
            </div>
            <span class="rounded-full border border-pink-100/10 bg-white/5 px-2.5 py-1 text-xs text-stone-200/80">Vorschau</span>
        </div>

        <div class="glass-panel-soft mx-auto w-full max-w-none overflow-hidden rounded-2xl">
            <x-admin.image-viewer :preview-url="$previewUrl" />
        </div>
    </section>

    <aside class="min-w-0 border-t border-pink-100/10 pt-5 xl:border-l xl:border-t-0 xl:pl-6 xl:pt-1">
        <div class="mb-5">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-pink-200">Node-Graph</p>
            <h2 class="mt-1 text-lg font-semibold text-white">Verbindungen</h2>
            <p class="mt-1 text-xs leading-5 text-stone-400">Wähle, welcher Node in jede Richtung folgt.</p>
        </div>

        <div class="grid grid-cols-2 gap-3 xl:grid-cols-1 xl:gap-4">
            <x-admin.admin-inputs :nodes="$nodes" placeholder="Vorwärts" model="forward_id" />
            <x-admin.admin-inputs :nodes="$nodes" placeholder="Zurück" model="back_id" />
            <x-admin.admin-inputs :nodes="$nodes" placeholder="Links" model="left_id" />
            <x-admin.admin-inputs :nodes="$nodes" placeholder="Rechts" model="right_id" />
        </div>

        <div class="mt-6 space-y-3 border-t border-pink-100/10 pt-5">
            <div>
                <label for="node-type" class="mb-1.5 block text-xs font-medium text-stone-300">Typ</label>
                <select id="node-type" wire:model="node_type" class="w-full rounded-xl border border-pink-100/10 bg-white/[0.035] px-3 py-2.5 text-sm text-white focus:border-pink-200/50 focus:outline-none focus:ring-2 focus:ring-pink-200/15">
                    <option value="hallway" class="bg-stone-900">Gang (hallway)</option>
                    <option value="room" class="bg-stone-900">Raum (room)</option>
                    <option value="stairwell" class="bg-stone-900">Stiegenhaus (stairwell)</option>
                    <option value="bunker" class="bg-stone-900">Bunker (bunker)</option>
                </select>
                @error('node_type')
                    <p class="mt-1 text-xs text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="node-department" class="mb-1.5 block text-xs font-medium text-stone-300">Abteilung</label>
                <input id="node-department" type="text" wire:model="department" placeholder="z. B. Informatik" class="w-full rounded-xl border border-pink-100/10 bg-white/[0.035] px-3 py-2.5 text-sm text-white placeholder:text-stone-400/60 focus:border-pink-200/50 focus:outline-none focus:ring-2 focus:ring-pink-200/15">
                @error('department')
                    <p class="mt-1 text-xs text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="node-room-name" class="mb-1.5 block text-xs font-medium text-stone-300">Raumname</label>
                <input id="node-room-name" type="text" wire:model="room_name" placeholder="z. B. EDV-Saal 3" class="w-full rounded-xl border border-pink-100/10 bg-white/[0.035] px-3 py-2.5 text-sm text-white placeholder:text-stone-400/60 focus:border-pink-200/50 focus:outline-none focus:ring-2 focus:ring-pink-200/15">
                @error('room_name')
                    <p class="mt-1 text-xs text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="node-teacher-name" class="mb-1.5 block text-xs font-medium text-stone-300">Lehrperson</label>
                <input id="node-teacher-name" type="text" wire:model="teacher_name" placeholder="z. B. Prof. Muster" class="w-full rounded-xl border border-pink-100/10 bg-white/[0.035] px-3 py-2.5 text-sm text-white placeholder:text-stone-400/60 focus:border-pink-200/50 focus:outline-none focus:ring-2 focus:ring-pink-200/15">
                @error('teacher_name')
                    <p class="mt-1 text-xs text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="node-dialogue-text" class="mb-1.5 block text-xs font-medium text-stone-300">Dialogtext</label>
                <textarea id="node-dialogue-text" rows="3" wire:model="dialogue_text" placeholder="Beschreibung des Raums …" class="w-full rounded-xl border border-pink-100/10 bg-white/[0.035] px-3 py-2.5 text-sm text-white placeholder:text-stone-400/60 focus:border-pink-200/50 focus:outline-none focus:ring-2 focus:ring-pink-200/15"></textarea>
                @error('dialogue_text')
                    <p class="mt-1 text-xs text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="node-project-images" class="mb-1.5 block text-xs font-medium text-stone-300">Projektbilder</label>
                <input id="node-project-images" type="file" multiple accept="image/*" wire:model="project_images" class="w-full rounded-xl border border-pink-100/10 bg-white/[0.035] px-3 py-2 text-xs text-stone-200 file:mr-3 file:rounded-lg file:border-0 file:bg-pink-200/20 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-pink-100 hover:file:bg-pink-200/30">
                @error('project_images.*')
                    <p class="mt-1 text-xs text-rose-300">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </aside>
</div>
