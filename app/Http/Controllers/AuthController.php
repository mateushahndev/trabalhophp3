<?php

namespace Opcoes\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Opcoes\Models\User;

class AuthController
{
    public function showLogin(): View
    {
        return view('auth.login', ['pageTitle' => 'Entrar - Opções B3']);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'senha' => ['required'],
        ]);

        $user = User::porEmail($data['email']);

        if (!$user || !$user->senhaConfere($data['senha'])) {
            return back()->withErrors(['senha' => 'E-mail ou senha inválidos.'])->withInput();
        }

        Auth::login($user);

        return redirect('/')->with('success', 'Bem-vindo de volta, ' . $user->nome . '!');
    }

    public function showRegister(): View
    {
        return view('auth.register', ['pageTitle' => 'Criar conta - Opções B3']);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nome' => ['required', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'senha' => ['required', 'min:6', 'max:255'],
            'senha_confirmacao' => ['required', 'same:senha'],
        ]);

        if (User::porEmail($data['email'])) {
            return back()->withErrors(['email' => 'Este e-mail já está cadastrado.'])->withInput();
        }

        $user = User::create([
            'nome' => trim($data['nome']),
            'email' => strtolower(trim($data['email'])),
            'senha_hash' => Hash::make($data['senha']),
        ]);

        Auth::login($user);

        return redirect('/')->with('success', 'Conta criada com sucesso! Bem-vindo, ' . $user->nome . '!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'Você saiu da sua conta.');
    }
}
