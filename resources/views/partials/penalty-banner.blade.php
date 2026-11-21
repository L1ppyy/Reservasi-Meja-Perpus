@php($u = auth()->user())
@if($u && !$u->isAdmin())
    @php($pen = \App\Services\NoShowPolicy::status($u))
    @if($pen['enabled'] && $pen['blocked'])
        <div class="alert err" role="alert">
            <x-icon name="alert" :size="18"/>
            <div>
                <strong>Booking Anda diblokir sementara sampai {{ $pen['until']->format('d/m/Y H:i') }}.</strong>
                Penyebabnya {{ $pen['threshold'] }} kali tidak hadir dalam {{ $pen['window'] }} hari. Anda tetap bisa melihat denah dan booking yang sudah ada.
                Hubungi petugas perpustakaan jika ada kendala.
            </div>
        </div>
    @elseif($pen['enabled'] && $pen['count'] > 0)
        <div class="alert warn" role="status">
            <x-icon name="alert" :size="18"/>
            <div>
                Anda tercatat <strong>tidak hadir {{ $pen['count'] }} kali</strong> dalam {{ $pen['window'] }} hari terakhir.
                @if($pen['remaining'] > 0)
                    Jika mencapai {{ $pen['threshold'] }} kali, booking diblokir {{ $pen['block_days'] }} hari.
                @endif
                Batalkan booking yang tidak jadi dipakai sebelum jam mulainya supaya tidak dihitung tidak hadir.
            </div>
        </div>
    @endif
@endif
