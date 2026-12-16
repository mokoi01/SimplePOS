<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#163a63">
    <title>Masuk | SimplePOS</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f3f6fa] font-sans text-[#20354a] antialiased">
    <main class="grid min-h-screen place-items-center px-4 py-8 sm:px-6">
        <section aria-labelledby="login-title" class="w-full max-w-md overflow-hidden rounded-lg border border-[#dbe3ec] bg-white shadow-sm">
            <header class="border-b border-[#e7edf3] px-6 pb-6 pt-7 sm:px-8 sm:pt-8">
                <img
                    src="{{ asset('logo.png') }}"
                    alt="SimplePOS"
                    width="2172"
                    height="724"
                    class="mx-auto h-auto w-full max-w-[320px] object-contain"
                >
            </header>

            <div class="px-6 py-6 sm:px-8 sm:py-8">
                <h1 id="login-title" class="text-xl font-semibold tracking-[-0.025em] text-[#173653]">Masuk ke akun</h1>
                <p class="mt-1 text-sm text-[#53677d]">Masukkan email dan kata sandi untuk melanjutkan.</p>

                <form method="POST" action="{{ route('login.process') }}" class="mt-6 space-y-5">
                @csrf

                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-[#344d65]">Email</label>
                    <input type="email" id="email" name="email"
                        class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] transition-colors hover:border-[#8da9c3] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8] @error('email') border-red-600 @enderror"
                        value="{{ old('email') }}" autocomplete="username" required autofocus
                        @error('email') aria-describedby="email-error" @enderror>
                    @error('email')
                        <p id="email-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-[#344d65]">Kata sandi</label>
                    <input type="password" id="password" name="password"
                        class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] transition-colors hover:border-[#8da9c3] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                        autocomplete="current-password" required>
                    @error('password')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                    <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-[#163a63] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#1e4a7d] active:bg-[#102d4d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                        Masuk
                    </button>
                </form>
            </div>
        </section>
    </main>
</body>
</html>