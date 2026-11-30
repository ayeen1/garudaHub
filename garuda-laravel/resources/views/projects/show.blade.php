@extends('layouts.app')

@section('title', $project->title)

@section('content')
<nav aria-label="Breadcrumb" class="muted">
    <a href="{{ route('projects.index') }}">&larr; Kembali ke daftar proyek</a>
</nav>

<article class="card" aria-labelledby="judul-proyek">
    <h1 id="judul-proyek">
        {{ $project->title }}
        <span class="badge {{ $project->isOpen() ? 'open' : 'closed' }}">{{ $project->statusLabel() }}</span>
    </h1>

    <dl class="muted">
        <dt>Kategori</dt>
        <dd>{{ $project->category->name }}</dd>
        <dt>Klien</dt>
        <dd>{{ $project->client->name }}</dd>
        <dt>Budget</dt>
        <dd>Rp {{ number_format($project->budget_min, 0, ',', '.') }} - Rp {{ number_format($project->budget_max, 0, ',', '.') }}</dd>
        <dt>Batas lelang</dt>
        <dd><time datetime="{{ $project->deadline->format('Y-m-d') }}">{{ $project->deadline->format('d-m-Y') }}</time></dd>
    </dl>

    {{-- 252410102083 - Narendra Wisnu Mahaputra | Anti XSS: {{ }} mengubah < > " ' & jadi entity HTML, jadi script di deskripsi tampil sebagai teks. Jangan pakai {!! !!} --}}
    <p class="deskripsi">{{ $project->description }}</p>

    @if ($project->winningBid)
        <p>
            <strong>Pemenang:</strong> {{ $project->winningBid->developer->name }}
            (Rp {{ number_format($project->winningBid->price, 0, ',', '.') }})
        </p>
    @endif

    @if (auth()->check() && auth()->id() === $project->client_id)
        <div class="aksi">
            @if ($project->winning_bid_id === null)
                <a class="btn sm sec" href="{{ route('projects.edit', $project) }}">Ubah Proyek</a>
            @endif
            <form class="inline" method="POST" action="{{ route('projects.destroy', $project) }}"
                  data-confirm="Hapus proyek {{ $project->title }}? Semua penawaran dan ratingnya ikut terhapus.">
                @csrf
                @method('DELETE')
                <button class="sm danger" type="submit">Hapus Proyek</button>
            </form>
        </div>
    @endif
</article>

@php($pemilik = auth()->check() && auth()->id() === $project->client_id)
@php($bisaPilih = $pemilik && $project->winning_bid_id === null)

@if ($project->winningBid)
    <section class="card" aria-labelledby="judul-rating">
        <h2 id="judul-rating">Rating Developer</h2>

        @if ($project->rating)
            <p>
                <span class="bintang" aria-hidden="true">{{ str_repeat('★', $project->rating->score) }}{{ str_repeat('☆', 5 - $project->rating->score) }}</span>
                <strong>{{ $project->rating->score }}/5</strong>
                untuk {{ $project->winningBid->developer->name }}
            </p>
            @if ($project->rating->comment)
                {{-- ulasan ditulis klien, tetap pakai {{ }} supaya aman dari XSS --}}
                <blockquote class="deskripsi">{{ $project->rating->comment }}</blockquote>
            @endif
        @elseif ($pemilik)
            <p class="muted">Proyek sudah ada pemenangnya. Beri rating untuk {{ $project->winningBid->developer->name }}.</p>

            <form method="POST" action="{{ route('ratings.store', $project) }}" novalidate>
                @csrf

                <label for="score">Rating</label>
                <select id="score" name="score" required>
                    <option value="">Pilih bintang</option>
                    @for ($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}" @selected(old('score') == $i)>{{ str_repeat('★', $i) }} ({{ $i }})</option>
                    @endfor
                </select>
                @error('score')
                    <p class="flash err" role="alert">{{ $message }}</p>
                @enderror

                <label for="comment">Ulasan (opsional)</label>
                <textarea id="comment" name="comment" maxlength="1000">{{ old('comment') }}</textarea>
                @error('comment')
                    <p class="flash err" role="alert">{{ $message }}</p>
                @enderror

                <p><button type="submit">Kirim Rating</button></p>
            </form>
        @else
            <p class="muted">Klien belum memberi rating untuk developer proyek ini.</p>
        @endif
    </section>
@endif

<section class="card" aria-labelledby="judul-penawaran">
    <h2 id="judul-penawaran">Penawaran ({{ $project->bids->count() }})</h2>

    @if ($project->bids->isEmpty())
        <p>Belum ada penawaran untuk proyek ini.</p>
    @else
        <table>
            <caption class="sr-only">Daftar penawaran, diurutkan dari harga termurah</caption>
            <thead>
                <tr>
                    <th scope="col">Developer</th>
                    <th scope="col">Harga</th>
                    <th scope="col">Durasi</th>
                    <th scope="col">Proposal</th>
                    @if ($bisaPilih)
                        <th scope="col">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($project->bids as $bid)
                    @php($menang = $project->winning_bid_id === $bid->id)
                    <tr @class(['winner' => $menang])>
                        <td>
                            {{ $bid->developer->name }}
                            @if ($bid->developer->ratings_received_count > 0)
                                <span class="rating-avg" title="Rata-rata rating dari {{ $bid->developer->ratings_received_count }} proyek">
                                    ★ {{ number_format($bid->developer->ratings_received_avg_score, 1, ',', '.') }}
                                </span>
                            @endif
                            @if ($menang)
                                <span class="badge win">Pemenang</span>
                            @endif
                        </td>
                        <td>Rp {{ number_format($bid->price, 0, ',', '.') }}</td>
                        <td>{{ $bid->duration_days }} hari</td>
                        <td>{{ $bid->proposal }}</td>
                        @if ($bisaPilih)
                            <td>
                                <form class="inline" method="POST" action="{{ route('bids.pick', [$project, $bid]) }}">
                                    @csrf
                                    <button class="sm" type="submit">Pilih</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>

@auth
    @if (auth()->user()->role === 'developer')
        @php($sudahBid = $project->bids->contains('developer_id', auth()->id()))

        <section class="card" aria-labelledby="judul-ajukan">
            <h2 id="judul-ajukan">Ajukan Penawaran</h2>

            @if (! $project->isOpen())
                <p class="muted">Lelang proyek ini sudah ditutup.</p>
            @elseif ($sudahBid)
                <p class="muted">Kamu sudah mengajukan penawaran untuk proyek ini.</p>
            @else
                <form method="POST" action="{{ route('bids.store', $project) }}" novalidate>
                    @csrf

                    <div class="row">
                        <div>
                            <label for="price">Harga (Rp)</label>
                            <input type="number" id="price" name="price" value="{{ old('price') }}" min="1" step="100000" required>
                            @error('price')
                                <p class="flash err" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="duration_days">Durasi (hari)</label>
                            <input type="number" id="duration_days" name="duration_days" value="{{ old('duration_days') }}" min="1" max="365" required>
                            @error('duration_days')
                                <p class="flash err" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <label for="proposal">Proposal</label>
                    <textarea id="proposal" name="proposal" maxlength="3000" required>{{ old('proposal') }}</textarea>
                    @error('proposal')
                        <p class="flash err" role="alert">{{ $message }}</p>
                    @enderror

                    <p><button type="submit">Kirim Penawaran</button></p>
                </form>
            @endif
        </section>
    @endif
@endauth

@guest
    @if ($project->isOpen())
        <section class="card">
            <p><a href="{{ route('login') }}">Masuk</a> sebagai developer untuk mengajukan penawaran.</p>
        </section>
    @endif
@endguest
@endsection
