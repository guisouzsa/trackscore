<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function loginForm() { return view('auth.login'); }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required']], [
            'email.required' => 'Informe seu e-mail.', 'email.email' => 'Informe um e-mail válido.', 'password.required' => 'Informe sua senha.',
        ]);
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'E-mail ou senha incorretos.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        return redirect()->intended(route('home'));
    }

    public function registerForm() { return view('auth.register'); }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'name.required' => 'Preencha seu nome.',
            'email.required' => 'Preencha seu e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Este e-mail já está cadastrado.',
            'password.required' => 'Preencha sua senha.',
            'password.min' => 'A senha precisa ter pelo menos 6 caracteres.',
        ]);

        User::create([
            'name' => $data['name'],
            'display_name' => $data['name'],
            'username' => $this->uniqueUsername($data['name']),
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        return redirect()->route('login')->with('status', 'Cadastro realizado. Agora entre com sua conta.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    // ---------------------------------------------------------------- recuperação de senha

    public function forgotForm() { return view('auth.forgot'); }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']], ['email.required' => 'Informe seu e-mail.', 'email.email' => 'Informe um e-mail válido.']);
        Password::sendResetLink($request->only('email'));
        // Resposta idêntica exista ou não a conta: não revela quais e-mails estão cadastrados.
        return back()->with('status', 'Se esse e-mail estiver cadastrado, enviamos um link para redefinir a senha.');
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'], 'email' => ['required', 'email'], 'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], ['password.confirmed' => 'A confirmação não confere.', 'password.min' => 'A senha precisa ter pelo menos 8 caracteres.']);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Senha redefinida. Entre com a nova senha.')
            : back()->withErrors(['email' => 'Este link é inválido ou expirou. Solicite um novo.'])->onlyInput('email');
    }

    private function uniqueUsername(string $name): string
    {
        $base = Str::of(Str::slug($name, '_'))->limit(20, '')->toString() ?: 'user';
        $username = $base;
        while (User::where('username', $username)->exists()) $username = $base.'_'.random_int(100, 99999);
        return $username;
    }
}
