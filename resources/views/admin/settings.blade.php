<x-layouts.admin :title="__('Paramètres Admin')" :user="$user ?? null" :current-route="'admin.settings'">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <div>
            <h1 class="font-inter text-3xl font-extrabold tracking-tight md:text-4xl" style="color: var(--lumina-text-primary); letter-spacing: -0.9px;">
                {{ __('Paramètres Administrateur') }}
            </h1>
            <p class="mt-2 text-base" style="color: var(--lumina-text-secondary);">
                {{ __('Gérez votre profil, vos sauvegardes Excel et la sécurité de votre session.') }}
            </p>
        </div>

        @if (session('success'))
            <div class="rounded-xl border p-4" style="background-color: #D1FAE5; border-color: #A7F3D0; color: #065F46;">
                <p class="text-sm font-semibold">{{ session('success') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border p-4" style="background-color: #FEF2F2; border-color: #FECACA; color: #991B1B;">
                <ul class="list-disc space-y-1 pl-5 text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="flex flex-col gap-6">
                <section class="flex flex-col items-center rounded-3xl border p-8" style="background-color: #FFFFFF; border-color: rgba(190, 201, 191, 0.1); border-radius: 24px;">
                    <div class="mb-4 flex h-28 w-28 items-center justify-center rounded-full" style="background: linear-gradient(135deg, var(--lumina-primary) 0%, #034C3C 100%);">
                        <span class="text-4xl font-bold text-white">{{ $user ? $user->initials() : 'AD' }}</span>
                    </div>

                    <h2 class="text-xl font-bold" style="color: var(--lumina-text-primary);">
                        {{ $user->name }}
                    </h2>
                    <p class="text-sm" style="color: var(--lumina-text-muted);">
                        ID Admin: ADM-{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}
                    </p>
                </section>

                <!-- Sauvegardes & Export Excel (Manuel + Automatique mensuelle hors-ligne) -->
                <section class="rounded-3xl border border-emerald-200 p-6 sm:p-8 bg-white shadow-xs space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6"/><path d="M8 13l3 4m0-4l-3 4"/><path d="M14 13h2m-2 4h2"/></svg>
                            </span>
                            <div>
                                <h3 class="text-lg font-extrabold text-zinc-900">{{ __('Sauvegardes & Export Excel') }}</h3>
                                <p class="text-xs font-medium text-zinc-500">{{ __('Exportation des élèves, paiements, profs, cours, excursions et présences au format Excel (.csv UTF-8).') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 text-xs font-bold text-emerald-900 flex items-center justify-between gap-2">
                        <span>✓ {{ __('Sauvegarde mensuelle automatique activée (100 % hors-ligne)') }}</span>
                        @if(!empty($lastAutoBackupCheck))
                            <span class="rounded-md bg-white px-2 py-0.5 text-[11px] font-extrabold text-emerald-800 border border-emerald-200">{{ $lastAutoBackupCheck }}</span>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('admin.backups.excel') }}" onsubmit="const b = this.querySelector('button'); b.disabled = true; b.classList.add('opacity-60', 'cursor-wait');">
                        @csrf
                        <button type="submit" class="inline-flex min-h-[48px] w-full items-center justify-center gap-2.5 rounded-xl px-5 py-3 text-sm font-extrabold text-white bg-[#006A41] hover:bg-[#034C3C] shadow-xs transition cursor-pointer">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6"/><path d="M12 18v-6m-3 3l3 3 3-3"/></svg>
                            <span>{{ __('Exporter Sauvegarde Excel') }}</span>
                        </button>
                    </form>

                    @if(!empty($excelBackups))
                        <div class="pt-2 border-t border-zinc-100 space-y-2">
                            <p class="text-xs font-extrabold uppercase tracking-wide text-zinc-500">{{ __('Dernières sauvegardes enregistrées') }}</p>
                            @foreach($excelBackups as $bMonth)
                                <div class="rounded-xl border border-zinc-200 bg-zinc-50/70 p-3 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-sm font-black text-zinc-800">📁 {{ $bMonth['month'] }}</span>
                                        @if($bMonth['updated_at'])
                                            <span class="text-[11px] font-semibold text-zinc-500">{{ $bMonth['updated_at'] }}</span>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($bMonth['files'] as $csvFile)
                                            <a href="{{ route('admin.backups.excel.download', ['month' => $bMonth['month'], 'file' => $csvFile]) }}" class="inline-flex min-h-[36px] items-center gap-1 rounded-lg border border-emerald-200 bg-white px-2.5 text-xs font-bold text-emerald-900 hover:bg-emerald-50">
                                                <span>⬇</span>
                                                <span>{{ $csvFile }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                <!-- Sécurité & Déconnexion (déplacée ici pour éviter tout clic accidentel sur écran tactile) -->
                <section class="rounded-3xl border border-red-200 p-6 sm:p-8 bg-white shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-extrabold text-zinc-900">{{ __('Session & Déconnexion') }}</h3>
                            <p class="mt-1 text-xs font-medium text-zinc-500">{{ __('Fermez votre session administrateur en toute sécurité.') }}</p>
                        </div>

                        <button
                            type="button"
                            onclick="openLogoutConfirmModal()"
                            class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-xl border-2 border-red-200 bg-red-50 px-5 text-sm font-extrabold text-red-700 hover:bg-red-100 cursor-pointer"
                        >
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
                            <span>{{ __('Déconnexion') }}</span>
                        </button>
                    </div>
                </section>
            </div>

            <div class="flex flex-col gap-6">
                <section class="rounded-3xl border p-8" style="background-color: #FFFFFF; border-color: rgba(190, 201, 191, 0.1); border-radius: 24px;">
                    <div class="mb-6 flex items-center gap-2">
                        <svg class="h-5 w-5" fill="currentColor" style="color: var(--lumina-primary);" viewBox="0 0 24 24">
                            <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                        </svg>
                        <h3 class="text-lg font-bold" style="color: var(--lumina-text-primary);">{{ __('Détails Personnels') }}</h3>
                    </div>

                    <form method="POST" action="{{ route('admin.settings.update') }}" class="flex flex-col gap-5">
                        @csrf
                        @method('PATCH')

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="flex flex-col gap-2">
                                <label class="text-sm font-medium" style="color: var(--lumina-text-secondary);">{{ __('Nom Complet') }}</label>
                                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="rounded-xl border px-4 py-3 text-sm outline-none transition-all focus:ring-2" style="background-color: var(--lumina-bg-main); border-color: var(--lumina-border); color: var(--lumina-text-primary); --tw-ring-color: var(--lumina-primary);">
                            </div>

                            <div class="flex flex-col gap-2">
                                <label class="text-sm font-medium" style="color: var(--lumina-text-secondary);">{{ __('Adresse Email') }}</label>
                                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="rounded-xl border px-4 py-3 text-sm outline-none transition-all focus:ring-2" style="background-color: var(--lumina-bg-main); border-color: var(--lumina-border); color: var(--lumina-text-primary); --tw-ring-color: var(--lumina-primary);">
                            </div>
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="flex flex-col gap-2">
                                <label class="text-sm font-medium" style="color: var(--lumina-text-secondary);">{{ __('Numéro de Téléphone') }}</label>
                                <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" class="rounded-xl border px-4 py-3 text-sm outline-none transition-all focus:ring-2" style="background-color: var(--lumina-bg-main); border-color: var(--lumina-border); color: var(--lumina-text-primary); --tw-ring-color: var(--lumina-primary);">
                            </div>

                            <div class="flex flex-col gap-2">
                                <label class="text-sm font-medium" style="color: var(--lumina-text-secondary);">{{ __('Langue Préférée') }}</label>
                                <div class="relative">
                                    <select name="preferred_language" class="w-full appearance-none rounded-xl border px-4 py-3 text-sm outline-none transition-all focus:ring-2" style="background-color: var(--lumina-bg-main); border-color: var(--lumina-border); color: var(--lumina-text-primary); --tw-ring-color: var(--lumina-primary);">
                                        <option value="french" @selected(old('preferred_language', $user->preferred_language) === 'french')>{{ __('Français') }}</option>
                                        <option value="english" @selected(old('preferred_language', $user->preferred_language) === 'english')>{{ __('Anglais') }}</option>
                                        <option value="arabic" @selected(old('preferred_language', $user->preferred_language) === 'arabic')>{{ __('Arabe') }}</option>
                                    </select>
                                    <svg class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2" fill="currentColor" style="color: var(--lumina-text-muted);" viewBox="0 0 24 24">
                                        <path d="M7 10l5 5 5-5z"/>
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label class="text-sm font-medium" style="color: var(--lumina-text-secondary);">{{ __('Biographie') }}</label>
                            <textarea name="bio" rows="3" class="resize-none rounded-xl border px-4 py-3 text-sm outline-none transition-all focus:ring-2" style="background-color: var(--lumina-bg-main); border-color: var(--lumina-border); color: var(--lumina-text-primary); --tw-ring-color: var(--lumina-primary);">{{ old('bio', $user->bio) }}</textarea>
                        </div>

                        <button type="submit" class="mt-2 min-h-[48px] w-fit rounded-xl px-8 py-3 text-sm font-bold text-white transition-all hover:opacity-90 active:scale-[0.98] cursor-pointer" style="background-color: var(--lumina-primary);">
                            {{ __('Enregistrer les modifications') }}
                        </button>
                    </form>
                </section>
            </div>
        </div>
    </div>

    <!-- Tactile Logout Confirmation Modal -->
    <div id="logoutConfirmModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4" onclick="if(event.target===this){closeLogoutConfirmModal()}">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" onclick="event.stopPropagation()">
            <h3 class="text-xl font-black text-zinc-900">{{ __('Confirmer la déconnexion ?') }}</h3>
            <p class="mt-2 text-sm font-semibold text-zinc-600">{{ __('Vous devrez vous reconnecter pour accéder à la gestion de Habiba School.') }}</p>
            <div class="mt-5 flex justify-end gap-2.5">
                <button type="button" onclick="closeLogoutConfirmModal()" class="min-h-[48px] rounded-xl border-2 border-zinc-200 px-5 text-sm font-extrabold text-zinc-700 hover:bg-zinc-50 cursor-pointer">{{ __('Annuler') }}</button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-[48px] rounded-xl bg-red-600 px-5 text-sm font-extrabold text-white hover:bg-red-700 cursor-pointer">{{ __('Se déconnecter') }}</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openLogoutConfirmModal() {
            const modal = document.getElementById('logoutConfirmModal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }

        function closeLogoutConfirmModal() {
            const modal = document.getElementById('logoutConfirmModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }
    </script>
</x-layouts.admin>
