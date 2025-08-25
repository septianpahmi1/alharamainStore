<x-filament::page>
    <form wire:submit.prevent="saveTransaction">
        {{ $this->form }}

        <h3 class="mt-4 font-bold">Keranjang</h3>
        <table class="min-w-full border mt-2">
            <thead>
                <tr class="bg-gray-100">
                    <th class="px-4 py-2 border">Produk</th>
                    <th class="px-4 py-2 border">Qty</th>
                    <th class="px-4 py-2 border">Harga</th>
                    <th class="px-4 py-2 border">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($cart as $item)
                    <tr>
                        <td class="border px-4 py-2">{{ $item['product_name'] }}</td>
                        <td class="border px-4 py-2">{{ $item['quantity'] }}</td>
                        <td class="border px-4 py-2">Rp {{ number_format($item['price'], 0, ',', '.') }}</td>
                        <td class="border px-4 py-2">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-4">
            <p><strong>Total:</strong> Rp {{ number_format($total_amount, 0, ',', '.') }}</p>
            <p><strong>Bonus 7%:</strong> Rp {{ number_format($bonus_amount, 0, ',', '.') }}</p>
        </div>

        <x-filament::button type="submit" color="success" class="mt-4">
            Simpan Transaksi
        </x-filament::button>
    </form>
</x-filament::page>
