<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Http\RedirectResponse;

/**
 * Aturan booking tidak terpenuhi. Pesannya ditulis untuk dibaca pengguna.
 */
class BookingException extends DomainException
{
    public function report(): bool
    {
        return true;
    }

    public function render(): RedirectResponse
    {
        return back()->withInput()->withErrors(['booking' => $this->getMessage()]);
    }
}
