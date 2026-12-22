<x-site title="Log in">
    <div class="shell pt-16">
        <div class="panel max-w-md mx-auto p-8" data-reveal>
            <h1 class="text-3xl mb-6">Log in</h1>
            <x-form-errors />
            <form method="POST" action="{{ route('login.post') }}" class="grid gap-5">
                @csrf
                <div>
                    <label for="email" class="label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" class="field" required>
                </div>
                <div>
                    <label for="password" class="label">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" class="field" required>
                </div>
                <button type="submit" class="btn btn-primary">Log in</button>
            </form>
            <p class="mt-6 text-sm text-mist flex flex-wrap justify-between gap-3">
                <a href="{{ route('password.request') }}" class="hover:text-signal">Forgot your password?</a>
                <a href="/signup" class="hover:text-signal">Create an account</a>
            </p>
        </div>
    </div>
</x-site>
