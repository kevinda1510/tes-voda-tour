<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk · Voda Trip</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F4F6F7] flex items-center justify-center p-4">
<div class="w-full max-w-4xl grid grid-cols-1 md:grid-cols-2 bg-white rounded-2xl border border-[#E5E9ED] shadow-sm overflow-hidden">
    <div class="bg-[#12334F] text-white p-8 flex flex-col justify-between">
        <div>
            <div class="text-xl font-bold tracking-wide uppercase">VODA TRIP</div>
            <div class="text-[11px] tracking-[0.14em] text-slate-300 uppercase mt-1">Business Workspace</div>
            <h1 class="text-2xl font-bold mt-8 leading-snug">Satu sistem untuk seluruh operasional, klien, dan keuangan.</h1>
            <p class="text-sm text-slate-300 mt-3 leading-relaxed">
                Kelola tour & travel, gathering, event, fotografi, videografi, drone mapping, dan penyewaan peralatan dalam satu workspace terpadu.
            </p>
        </div>

        <div class="mt-8 pt-6 border-t border-white/15 space-y-2 text-xs text-slate-300">
            <div class="font-semibold text-white">Akun Demo Tersedia:</div>
            <div class="flex justify-between"><span>Admin (Fadly)</span><span>fadly@vodatrip.id</span></div>
            <div class="flex justify-between"><span>Manager (Adinda)</span><span>adinda@vodatrip.id</span></div>
            <div class="flex justify-between"><span>Staff (Dalfa)</span><span>dalfa@vodatrip.id</span></div>
            <div class="text-[11px] text-slate-400 pt-1">Password default: <code class="text-white">password123</code></div>
        </div>
    </div>

    <div class="p-8 sm:p-10 flex flex-col justify-center">
        <h2 class="text-2xl font-bold text-[#172B3A]">Masuk ke Workspace</h2>
        <p class="text-sm text-[#64748B] mt-1">Gunakan email dan kata sandi perusahaan Anda.</p>

        @if($errors->any())
            <div class="mt-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-xs text-red-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-medium text-[#64748B] mb-1.5">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', 'fadly@vodatrip.id') }}" required autofocus
                       class="w-full rounded-lg border border-[#E5E9ED] px-3.5 py-2.5 text-sm text-[#172B3A] focus:outline-none focus:border-[#28596B]">
            </div>
            <div>
                <label for="password" class="block text-xs font-medium text-[#64748B] mb-1.5">Password</label>
                <input id="password" name="password" type="password" value="password123" required
                       class="w-full rounded-lg border border-[#E5E9ED] px-3.5 py-2.5 text-sm text-[#172B3A] focus:outline-none focus:border-[#28596B]">
            </div>
            <div class="flex items-center justify-between text-xs">
                <label class="inline-flex items-center gap-2 text-[#64748B] cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-[#E5E9ED] text-[#D04A0A] focus:ring-[#D04A0A]">
                    <span>Ingat saya</span>
                </label>
                <span class="text-[#64748B]">Voda Trip Internal</span>
            </div>
            <button type="submit"
                    class="w-full py-2.5 px-4 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white font-semibold text-sm transition cursor-pointer">
                Masuk
            </button>
        </form>
    </div>
</div>
</body>
</html>
