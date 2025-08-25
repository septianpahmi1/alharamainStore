<div class="space-y-6 p-4 bg-white rounded-2xl shadow-sm">
    <!-- Informasi Transaksi -->
    <div class="max-w-lg">
        <table class="bg-gray-50 text-gray-600 text-sm text-left">
            <tr>
                <td class="px-3 py-2">No Transaksi</td>
                <td class="px-3 py-2">:</td>
                <td class="px-3 py-2">{{ $transaction->invoice }}</td>
            </tr>
            <tr>
                <td class="px-3 py-2">Member ID</td>
                <td class="px-3 py-2">:</td>
                <th class="px-3 py-2">{{ optional($transaction->membership)->member_id ?? '-' }}</th>
            </tr>
            <tr>
                <td class="px-3 py-2">Name</td>
                <td class="px-3 py-2">:</td>
                <th class="px-3 py-2">{{ optional($transaction->membership)->name ?? 'UMUM' }}</th>
            </tr>
            <tr>
                <td class="px-3 py-2">Status</td>
                <td class="px-3 py-2">:</td>
                <td class="px-3 py-2">{{ $transaction->status }}</td>
            </tr>
            <tr>
                <td class="px-3 py-2">Metode Pembayaran</td>
                <td class="px-3 py-2">:</td>
                <td class="px-3 py-2">{{ $transaction->payment_method }}</td>
            </tr>
            <tr>
                <td class="px-3 py-2">Tanggal Transaksi</td>
                <td class="px-3 py-2">:</td>
                <td class="px-3 py-2">{{ Carbon\Carbon::parse($transaction->created)->format('d M Y H:i') }}</td>
            </tr>
        </table>
    </div>


    <!-- Daftar Produk -->
    <div>
        <div class="overflow-hidden rounded-xl border border-gray-200">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-left">
                    <tr>
                        <th class="px-3 py-2">Produk</th>
                        <th class="px-3 py-2 text-center">Qty</th>
                        <th class="px-3 py-2 text-right">Harga</th>
                        <th class="px-3 py-2 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($transaction->items as $item)
                        <tr class="hover:bg-gray-50">
                            <td class="px-3 py-2">{{ $item->product->name }}</td>
                            <td class="px-3 py-2 text-center">{{ $item->quantity }}</td>
                            <td class="px-3 py-2 text-right">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                            <td class="px-3 py-2 text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-100 text-gray-600 text-left">
                    <tr>
                        <th colspan="3" class="px-3 py-2">Total</th>
                        <th class="px-3 py-2 text-right">Rp
                            {{ number_format($transaction->total_amount, 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
