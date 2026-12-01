<?php

namespace Opcoes\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController
{
    public function edit(): View
    {
        return view('profile.form', [
            'pageTitle' => 'Perfil - Opções B3',
            'activeNav' => 'perfil',
            'user' => Auth::user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            'nome' => ['required', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'senha' => ['nullable', 'min:6', 'max:255'],
            'senha_confirmacao' => ['nullable', 'same:senha'],
        ]);

        $emailEmUso = \Opcoes\Models\User::porEmail($data['email']);
        if ($emailEmUso && $emailEmUso->id !== $user->id) {
            return back()->withErrors(['email' => 'Este e-mail já está cadastrado.']);
        }

        $user->nome = trim($data['nome']);
        $user->email = strtolower(trim($data['email']));

        if (!empty($data['senha'])) {
            $user->senha_hash = Hash::make($data['senha']);
        }

        $user->save();

        return redirect('/perfil')->with('success', 'Perfil atualizado com sucesso!');
    }
}