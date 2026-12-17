<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Attachment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    /**
     * Menyajikan file lampiran privat (bukti nota / transfer) hanya untuk pengguna berotorisasi.
     */
    public function show(Attachment $attachment): StreamedResponse
    {
        $user = Auth::user();
        if (! $user || $user->hasRole(UserRole::OrangTua->value)) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka dokumen lampiran ini.');
        }

        $attachable = $attachment->attachable;
        if ($attachable) {
            Gate::authorize('view', $attachable);
        } elseif (! $user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Bendahara->value, UserRole::KepalaMadrasah->value])) {
            abort(403);
        }

        if (! Storage::disk($attachment->disk)->exists($attachment->path)) {
            abort(404, 'Berkas lampiran tidak ditemukan.');
        }

        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->original_name);
    }
}
