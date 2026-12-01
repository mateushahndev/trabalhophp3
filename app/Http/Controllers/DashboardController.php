<?php

namespace Opcoes\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Opcoes\Models\Position;
use Opcoes\Models\Transaction;

class DashboardController
{
    public function index(): View
    {
        /** @var \Opcoes\Models\User $user */
        $user = Auth::user();
        $userId = (int) $user->id;

        $positions = Position::openForUser($userId);

        $stats = [
            'positions' => count($positions),
            'invested' => 0.0,
            'pnl' => 0.0,
            'trades' => Transaction::countForUser($userId),
        ];

        foreach ($positions as $position) {
            $stats['invested'] += (float) $position->quantidade_total * (float) $position->preco_medio;
            $pnl = $position->unrealizedPnl();
            if ($pnl !== null) {
                $stats['pnl'] += $pnl;
            }
        }

        $stats['invested'] = round($stats['invested'], 2);
        $stats['pnl'] = round($stats['pnl'], 2);

        return view('dashboard.index', [
            'pageTitle' => 'Dashboard - Opções B3',
            'activeNav' => 'dashboard',
            'user' => $user,
            'positions' => $positions,
            'transactions' => Transaction::recent($userId, 5),
            'stats' => $stats,
        ]);
    }
}
