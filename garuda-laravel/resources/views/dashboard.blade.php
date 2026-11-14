@extends('layouts.app')

@section('title', 'Dasbor')

@section('content')
@if ($user->role === 'client')
    <section class="card" aria-labelledby="judul-dasbor">
        <h1 id="judul-dasbor">Proyek Saya</h1>
        <p class="muted">{{ $projects->count() }} proyek dipasang.
            <a href="{{ route('projects.create') }}">Pasang proyek baru</a>
        </p>

        @if ($projects->isEmpty())
            <p>Kamu belum memasang proyek.</p>
        @else
            <table>
                <caption class="sr-only">Daftar proyek milik kamu</caption>
                <thead>
                    <tr>
                        <th scope="col">Judul</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Penawaran</th>
                        <th scope="col">Status</th>
                        <th scope="col">Pemenang</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($projects as $p)
                        <tr>
                            <td><a href="{{ route('projects.show', $p) }}">{{ $p->title }}</a></td>
                            <td>{{ $p->category->name }}</td>
                            <td>{{ $p->bids_count }}</td>
                            <td><span class="badge {{ $p->isOpen() ? 'open' : 'closed' }}">{{ $p->statusLabel() }}</span></td>
                            <td>{{ $p->winningBid?->developer->name ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@else
    <section class="card" aria-labelledby="judul-dasbor">
        <h1 id="judul-dasbor">Penawaran Saya</h1>
        <p class="muted">{{ $bids->count() }} penawaran diajukan.</p>

        @if ($bids->isEmpty())
            <p>Kamu belum mengajukan penawaran. <a href="{{ route('projects.index') }}">Lihat proyek terbuka</a>.</p>
        @else
            <table>
                <caption class="sr-only">Daftar penawaran yang kamu ajukan</caption>
                <thead>
                    <tr>
                        <th scope="col">Proyek</th>
                        <th scope="col">Klien</th>
                        <th scope="col">Harga</th>
                        <th scope="col">Durasi</th>
                        <th scope="col">Hasil</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bids as $bid)
                        @php($menang = $bid->project->winning_bid_id === $bid->id)
                        <tr @class(['winner' => $menang])>
                            <td><a href="{{ route('projects.show', $bid->project) }}">{{ $bid->project->title }}</a></td>
                            <td>{{ $bid->project->client->name }}</td>
                            <td>Rp {{ number_format($bid->price, 0, ',', '.') }}</td>
                            <td>{{ $bid->duration_days }} hari</td>
                            <td>
                                @if ($menang)
                                    <span class="badge win">Menang</span>
                                @elseif ($bid->project->winning_bid_id !== null)
                                    <span class="badge closed">Tidak terpilih</span>
                                @else
                                    <span class="badge open">Menunggu</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endif
@endsection
