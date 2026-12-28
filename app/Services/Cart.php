<?php

namespace App\Services;

use App\Exceptions\BookingException;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Keranjang disimpan di sesi sehingga dapat diisi sebelum masuk. Isinya belum menahan stok.
 */
class Cart
{
    public const MAX_LINES = 10;

    public const MAX_QUANTITY = 10;

    private const KEY = 'cart';

    public function __construct(private Session $session) {}

    /**
     * Data mentah dalam urutan tetap, supaya transaksi yang bersamaan mengunci baris dengan urutan yang sama.
     *
     * @return array<string, array{type: string, id: int, quantity: int, starts_on: ?string, ends_on: ?string}>
     */
    public function data(): array
    {
        $data = $this->session->get(self::KEY, []);
        ksort($data);

        return $data;
    }

    /**
     * @return Collection<string, BookingLine>
     */
    public function lines(): Collection
    {
        return collect($this->data())->map(fn (array $line) => BookingLine::resolve($line))->filter();
    }

    /**
     * Memilih produk yang sama lagi akan mengganti jumlahnya.
     *
     * @param  array{type: string, id: int, quantity: int, starts_on: ?string, ends_on: ?string}  $data
     */
    public function put(array $data): BookingLine
    {
        $line = BookingLine::resolve($data) ?? throw new BookingException('Produk ini tidak ditemukan.');

        if ($problem = $line->problem()) {
            throw new BookingException($problem);
        }

        $cart = $this->data();
        $cart[$line->key()] = $data;

        if (count($cart) > self::MAX_LINES) {
            throw new BookingException('Satu booking paling banyak berisi '.self::MAX_LINES.' produk.');
        }

        $this->session->put(self::KEY, $cart);

        return $line;
    }

    public function remove(string $key): void
    {
        $this->session->put(self::KEY, array_diff_key($this->data(), [$key => true]));
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }

    public function count(): int
    {
        return count($this->data());
    }
}
