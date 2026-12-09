<?php

namespace App\Policies;

use App\Models\Permintaan;
use App\Models\User;

class PermintaanPolicy
{
    /**
     * Admin melihat semua; Developer hanya tugasnya; Operator hanya perangkat daerahnya.
     */
    public function view(User $user, Permintaan $permintaan): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isDeveloper()) {
            return (int) $permintaan->developer_id === (int) $user->id;
        }

        if ($user->isOperator()) {
            return $user->perangkat_daerah_id !== null
                && (int) $permintaan->perangkat_daerah_id === (int) $user->perangkat_daerah_id;
        }

        return false;
    }

    /**
     * Hanya Operator perangkat daerah yang dapat mengajukan permintaan baru.
     */
    public function create(User $user): bool
    {
        return $user->isOperator() && $user->perangkat_daerah_id !== null;
    }

    /**
     * Operator hanya dapat mengubah permintaan miliknya sendiri selama berstatus Diajukan.
     */
    public function update(User $user, Permintaan $permintaan): bool
    {
        return $user->isOperator()
            && (int) $permintaan->pemohon_id === (int) $user->id
            && (int) $permintaan->perangkat_daerah_id === (int) $user->perangkat_daerah_id
            && $permintaan->status === Permintaan::STATUS_DIAJUKAN;
    }

    /**
     * Operator hanya dapat menghapus permintaan miliknya sendiri selama berstatus Diajukan.
     */
    public function delete(User $user, Permintaan $permintaan): bool
    {
        return $this->update($user, $permintaan);
    }
}
