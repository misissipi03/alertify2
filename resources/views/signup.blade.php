<x-site title="Sign up">
    <div class="shell pt-16">
        <div class="panel max-w-md mx-auto p-8" data-reveal>
            <h1 class="text-3xl">Create an account</h1>
            <p class="mt-2 mb-6 text-mist">Get warned about disasters near you and chat with the team.</p>
            <x-form-errors />
            <form method="POST" action="{{ route('account.signup') }}" class="grid gap-5">
                @csrf
                <div>
                    <label for="name" class="label">Full name</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" autocomplete="name" class="field" required>
                </div>
                <div>
                    <label for="email" class="label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" class="field" required>
                </div>
                <div>
                    <label for="password" class="label">Password</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" minlength="6" aria-describedby="passwordHint" class="field" required>
                    <p id="passwordHint" class="hint mt-2">At least 6 characters.</p>
                </div>
                <div>
                    <label for="password_confirmation" class="label">Confirm password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="6" class="field" required>
                </div>
                <button type="submit" class="btn btn-primary">Create account</button>
            </form>
            <p class="mt-6 text-sm text-mist">Already have an account? <a href="/login" class="text-signal hover:text-frost">Log in</a></p>
        </div>
    </div>
</x-site>
