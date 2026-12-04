<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk · Voda Trip</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-x-hidden bg-[#F3F6F8] text-[#172B3A] antialiased">
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 overflow-hidden">
        <div class="absolute -left-32 -top-32 h-80 w-80 rounded-full bg-[#D9E8ED] blur-3xl"></div>
        <div class="absolute -bottom-40 -right-24 h-96 w-96 rounded-full bg-[#F7E5D9] blur-3xl"></div>
    </div>

    <main class="relative flex min-h-screen items-center justify-center px-4 py-8 sm:px-6">
        <section class="w-full max-w-md rounded-[28px] bg-white px-6 py-8 shadow-[0_32px_90px_-40px_rgba(18,51,79,0.38)] ring-1 ring-[#DCE5E9] sm:px-10 sm:py-10">
            <div class="mb-8">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#D04A0A]">Voda Trip · Business Workspace</p>
                <h1 class="mt-4 text-3xl font-semibold tracking-tight text-[#12334F] sm:text-[34px]">Masuk ke workspace</h1>
                <p class="mt-2 text-sm leading-6 text-[#64748B]">Gunakan email dan kata sandi perusahaan Anda.</p>
            </div>

            @if($errors->any())
                <div role="alert" class="mb-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <svg aria-hidden="true" class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-11.25a.75.75 0 0 0-1.5 0v4a.75.75 0 0 0 1.5 0v-4Zm-.75 7.5a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                    </svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-5">
                @csrf
                <div>
                    <label for="email" class="mb-2 block text-xs font-semibold text-[#334155]">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', 'ono@vodatrip.co') }}" autocomplete="username" required autofocus
                           class="w-full rounded-xl border border-[#D8E1E6] bg-white px-4 py-3 text-sm text-[#172B3A] outline-none transition placeholder:text-[#94A3B8] hover:border-[#B9C9D1] focus:border-[#28596B] focus:ring-4 focus:ring-[#28596B]/10">
                </div>

                <div>
                    <label for="password" class="mb-2 block text-xs font-semibold text-[#334155]">Password</label>
                    <input id="password" name="password" type="password" value="password123" autocomplete="current-password" required
                           class="w-full rounded-xl border border-[#D8E1E6] bg-white px-4 py-3 text-sm text-[#172B3A] outline-none transition placeholder:text-[#94A3B8] hover:border-[#B9C9D1] focus:border-[#28596B] focus:ring-4 focus:ring-[#28596B]/10">
                </div>

                <div class="flex items-center justify-between gap-3 pt-1">
                    <label class="inline-flex cursor-pointer items-center gap-2.5 text-xs text-[#64748B]">
                        <input type="checkbox" name="remember" class="h-4 w-4 rounded border-[#CBD5E1] text-[#D04A0A] focus:ring-[#D04A0A]/30">
                        <span>Ingat saya</span>
                    </label>
                    <span class="text-xs text-[#94A3B8]">Voda Trip Internal</span>
                </div>

                <button type="submit"
                        class="group flex w-full items-center justify-center gap-2 rounded-xl bg-[#D04A0A] px-4 py-3 text-sm font-semibold text-white shadow-[0_8px_20px_-8px_rgba(208,74,10,0.7)] transition hover:-translate-y-0.5 hover:bg-[#B93E08] focus:outline-none focus:ring-4 focus:ring-[#D04A0A]/25">
                    Masuk
                    <svg aria-hidden="true" class="h-4 w-4 transition-transform group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.69L10.72 5.53a.75.75 0 1 1 1.06-1.06l5 5a.75.75 0 0 1 0 1.06l-5 5a.75.75 0 1 1-1.06-1.06l3.72-3.72H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                    </svg>
                </button>
            </form>

            <p class="mt-8 text-center text-[11px] leading-5 text-[#94A3B8]">
                Dengan masuk, Anda menyetujui kebijakan penggunaan workspace internal Voda Trip.
            </p>
        </section>
    </main>
</body>
</html>
