<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in — Relay</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600&family=Outfit:wght@500;600;700&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F7FAF8] flex items-center justify-center p-6">
    <div class="w-full max-w-md bg-white rounded-2xl border border-[#D9E5E2] p-8 shadow-sm">
        <div class="flex items-center gap-2.5 mb-6">
            <div class="w-9 h-9 rounded-xl bg-[#005C55] text-white flex items-center justify-center font-display font-bold text-lg">R</div>
            <div>
                <h1 class="font-display font-bold text-2xl text-[#181C1C] leading-tight">Relay</h1>
                <p class="text-xs text-[#6E7977]">Engineering-first project management</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-4 px-3 py-2 rounded-lg bg-[#FFDAD6] text-[#93000A] text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-medium text-[#3E4947] mb-1">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm focus:outline-none focus:ring-2 focus:ring-[#005C55]/30 focus:border-[#005C55]">
            </div>
            <div>
                <label for="password" class="block text-xs font-medium text-[#3E4947] mb-1">Password</label>
                <input id="password" name="password" type="password" required
                       class="w-full px-3 py-2 rounded-lg border border-[#BDC9C6] text-sm focus:outline-none focus:ring-2 focus:ring-[#005C55]/30 focus:border-[#005C55]">
            </div>
            <button type="submit"
                    class="w-full py-2.5 rounded-lg bg-[#005C55] hover:bg-[#0F766E] text-white text-sm font-medium transition">
                Sign in to Relay
            </button>
        </form>

        <div class="mt-6 pt-6 border-t border-[#EBEFED]">
            <p class="text-xs font-medium text-[#6E7977] mb-3">Quick demo login (password: <span class="font-mono-num">password</span>)</p>
            <div class="grid grid-cols-1 gap-2">
                @foreach ($demoUsers as $user)
                    <form method="POST" action="{{ route('login.quick', $user->role->value) }}">
                        @csrf
                        <button type="submit"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-lg bg-[#F1F4F3] hover:bg-[#C5E6E1] text-left transition">
                            <div>
                                <div class="text-xs font-semibold text-[#181C1C]">{{ $user->name }}</div>
                                <div class="text-[11px] font-mono-num text-[#3E4947]">{{ $user->email }}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-white text-[#005C55] border border-[#D9E5E2]">
                                {{ $user->role->label() }}
                            </span>
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    </div>
</body>
</html>
