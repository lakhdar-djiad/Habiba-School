@props([
    'user' => null,
])

@php
    $user = $user ?? auth()->user();
@endphp

<header class="sticky top-0 z-30 flex items-center justify-between gap-4 border-b px-4 py-3 md:px-8" style="background: rgba(255, 255, 255, 0.85); border-color: rgba(226, 232, 240, 0.5); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
    <div class="flex flex-1 items-center gap-3">
        <button
            type="button"
            onclick="toggleAdminSidebar()"
            class="inline-flex h-9 w-9 items-center justify-center rounded-full transition-colors hover:bg-gray-100 lg:hidden"
            aria-label="Toggle admin sidebar"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #64748B;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>

        <button
            type="button"
            onclick="toggleAdminSidebarCollapse()"
            class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-full transition-colors hover:bg-gray-100 lg:inline-flex"
            title="{{ __('Réduire / agrandir le menu') }}"
            aria-label="{{ __('Réduire / agrandir le menu') }}"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #64748B;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h16"/></svg>
        </button>

        <div class="relative w-full max-w-3xl">
            <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2" style="color: #94A3B8;">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            </span>
            <input
                type="text"
                placeholder="{{ __('Rechercher') }}..."
                class="w-full rounded-full border-0 py-2 pl-11 pr-4 text-sm font-medium outline-none"
                style="background-color: #F4F2FC; color: #6B7280;"
            >
        </div>
    </div>

    <div class="flex items-center gap-3 md:gap-5">

        <!-- Language Selector -->
        <div class="lang-switch flex items-center gap-1 p-0.5 rounded-lg border border-zinc-200" style="background-color: #F8FAFC;">
            <a href="{{ route('set-locale', 'fr') }}" class="text-[11px] font-bold px-2.5 py-1 rounded-md transition-all {{ app()->getLocale() === 'fr' ? 'bg-[#006A41] text-white shadow-xs' : 'text-zinc-650 hover:bg-zinc-200' }}">Français</a>
            <a href="{{ route('set-locale', 'ar') }}" class="text-[11px] font-bold px-2.5 py-1 rounded-md transition-all {{ app()->getLocale() === 'ar' ? 'bg-[#006A41] text-white shadow-xs' : 'text-zinc-650 hover:bg-zinc-200' }}">العربية</a>
        </div>

        <a href="{{ route('admin.settings') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-full transition-all duration-200 hover:bg-gray-100 active:scale-95" aria-label="Admin settings">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #64748B;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </a>

        <div class="hidden h-8 w-px md:block" style="background-color: #E2E8F0;"></div>

        <div class="flex items-center gap-3">
            <div class="hidden items-end text-right md:flex md:flex-col">
                <span class="text-xs font-bold" style="color: #0F172A;">{{ $user->name ?? 'Admin User' }}</span>
                <span class="text-[10px] font-medium" style="color: #64748B;">Super Administrator</span>
            </div>
            <div class="flex h-10 w-10 items-center justify-center overflow-hidden rounded-full border" style="border-color: #E2E8F0; background-color: #2D8C5E; color: white;">
                {{ $user ? strtoupper(substr($user->name, 0, 1)) : 'A' }}
            </div>
        </div>
    </div>
</header>
