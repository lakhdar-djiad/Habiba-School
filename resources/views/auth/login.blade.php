<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ __('Login') }} - Habiba School</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex font-inter bg-zinc-50 selection:bg-[#006A41] selection:text-white">

    <!-- Left Column: Immersive Background -->
    <div class="hidden lg:flex lg:w-[55%] relative bg-[#006A41] items-center justify-center overflow-hidden">
        <!-- Abstract shapes/gradients for the immersive look -->
        <div class="absolute inset-0 bg-gradient-to-br from-[#006A41] via-[#2D8C5E] to-[#8C3A3A] opacity-95"></div>
        
        <!-- Glassmorphism Container -->
        <div class="relative z-10 flex flex-col items-center justify-center p-12 bg-white/10 backdrop-blur-md border border-white/20 rounded-[2rem] shadow-2xl max-w-lg text-center transform transition-transform hover:scale-[1.02] duration-500">
            <!-- Logo Icon (Large) -->
            <div class="flex h-32 w-32 items-center justify-center rounded-[2rem] bg-white shadow-xl mb-8 overflow-hidden border-4 border-white">
                <img src="{{ asset('images/logo.jpg') }}" alt="Habiba School Logo" class="w-full h-full object-cover">
            </div>
            
            <h1 class="text-4xl md:text-5xl font-extrabold text-white tracking-tight mb-5 drop-shadow-md">
                Habiba School
            </h1>
            <p class="text-green-50 text-lg md:text-xl font-medium leading-relaxed drop-shadow-sm">
                Le système de gestion éducative nouvelle génération.<br/>Simple, rapide et immersif.
            </p>
        </div>
        
        <!-- Decorative elements (Blur blobs) -->
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none">
            <div class="absolute -top-[15%] -right-[10%] w-[50%] h-[50%] rounded-full bg-[#A83232]/40 blur-[100px] mix-blend-screen"></div>
            <div class="absolute -bottom-[15%] -left-[10%] w-[60%] h-[60%] rounded-full bg-[#2D8C5E]/50 blur-[120px] mix-blend-screen"></div>
        </div>
    </div>

    <!-- Right Column: Form -->
    <div class="w-full lg:w-[45%] flex flex-col items-center justify-center p-8 sm:p-12 md:p-24 bg-white relative">
        <!-- Language Switcher -->
        <div class="absolute top-6 right-8 flex items-center gap-1.5 bg-zinc-50 px-3 py-1.5 rounded-full border border-zinc-200 shadow-sm">
            <a href="{{ route('set-locale', 'fr') }}" class="text-xs font-bold transition {{ app()->getLocale() === 'fr' ? 'text-[#006A41]' : 'text-zinc-400 hover:text-zinc-600' }}">FR</a>
            <span class="text-zinc-300 text-xs">|</span>
            <a href="{{ route('set-locale', 'ar') }}" class="text-xs font-bold transition {{ app()->getLocale() === 'ar' ? 'text-[#006A41]' : 'text-zinc-400 hover:text-zinc-600' }}">AR</a>
        </div>

        <div class="w-full max-w-sm">
            <!-- Mobile Logo -->
            <div class="flex lg:hidden items-center gap-4 mb-10">
                <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white shadow-lg overflow-hidden border border-zinc-100">
                    <img src="{{ asset('images/logo.jpg') }}" alt="Habiba School Logo" class="w-full h-full object-cover">
                </div>
                <h2 class="text-3xl font-extrabold text-zinc-900 tracking-tight">Habiba School</h2>
            </div>

            <div class="mb-10">
                <h2 class="text-3xl font-extrabold text-zinc-900 tracking-tight mb-2">Bienvenue 👋</h2>
                <p class="text-sm font-medium text-zinc-500">Connectez-vous pour accéder à l'espace de gestion.</p>
            </div>

            <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-6" onsubmit="document.getElementById('submit-btn').classList.add('opacity-80', 'cursor-wait', 'scale-[0.98]'); document.getElementById('submit-text').classList.add('hidden'); document.getElementById('submit-loader').classList.remove('hidden');">
                @csrf

                <!-- Session Status / Errors -->
                @if (session('status'))
                    <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm rounded-xl font-semibold shadow-sm">
                        {{ session('status') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="p-4 bg-red-50 border border-red-200 text-red-800 text-sm rounded-xl font-semibold flex flex-col gap-1.5 shadow-sm">
                        @foreach ($errors->all() as $error)
                            <p class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-red-600 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                <span>{{ $error }}</span>
                            </p>
                        @endforeach
                    </div>
                @endif

                <div class="flex flex-col gap-5">
                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-2">
                            {{ __('Email Address') }}
                        </label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-zinc-400 group-focus-within:text-[#006A41] transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z" />
                                    <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z" />
                                </svg>
                            </div>
                            <input 
                                id="email" 
                                type="email" 
                                name="email" 
                                value="{{ old('email') }}" 
                                required 
                                autofocus 
                                autocomplete="username"
                                placeholder="admin@habibaschool.com"
                                class="w-full pl-11 pr-4 py-3.5 rounded-xl border border-zinc-200 bg-zinc-50 text-zinc-900 placeholder:text-zinc-400 outline-none focus:ring-4 focus:ring-[#006A41]/10 focus:border-[#006A41] focus:bg-white transition-all text-sm font-semibold"
                            />
                        </div>
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-2">
                            {{ __('Password') }}
                        </label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-zinc-400 group-focus-within:text-[#006A41] transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <input 
                                id="password" 
                                type="password" 
                                name="password" 
                                required 
                                autocomplete="current-password"
                                placeholder="••••••••"
                                class="w-full pl-11 pr-4 py-3.5 rounded-xl border border-zinc-200 bg-zinc-50 text-zinc-900 placeholder:text-zinc-400 outline-none focus:ring-4 focus:ring-[#006A41]/10 focus:border-[#006A41] focus:bg-white transition-all text-sm font-semibold"
                            />
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between mt-1">
                    <label class="flex items-center gap-2.5 cursor-pointer group">
                        <div class="relative flex items-center justify-center">
                            <input 
                                type="checkbox" 
                                name="remember" 
                                class="peer appearance-none w-5 h-5 border-2 border-zinc-300 rounded-[0.35rem] checked:bg-[#006A41] checked:border-[#006A41] transition-all cursor-pointer focus:ring-4 focus:ring-[#006A41]/20 focus:outline-none"
                            />
                            <svg class="absolute w-3.5 h-3.5 text-white opacity-0 peer-checked:opacity-100 pointer-events-none transition-opacity" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <span class="text-sm font-semibold text-zinc-500 group-hover:text-zinc-900 transition-colors">
                            {{ __('Remember me') }}
                        </span>
                    </label>
                </div>

                <button 
                    id="submit-btn"
                    type="submit"
                    class="w-full mt-4 py-4 bg-[#006A41] text-white font-bold text-[15px] rounded-xl hover:bg-[#034C3C] hover:shadow-xl hover:shadow-[#006A41]/30 active:scale-[0.98] active:shadow-md transition-all flex items-center justify-center gap-2 relative overflow-hidden group"
                >
                    <span id="submit-text" class="flex items-center gap-2">
                        Se connecter
                        <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                    </span>
                    <svg id="submit-loader" class="hidden animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</body>
</html>
