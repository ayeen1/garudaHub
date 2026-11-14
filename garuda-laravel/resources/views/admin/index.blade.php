@extends('layouts.app')

@section('title', 'Panel Admin')

@section('content')
<section class="card" aria-labelledby="judul-user">
    <h1 id="judul-user">Kelola User</h1>
    <p class="muted">{{ $users->count() }} user terdaftar.</p>

    <table>
        <caption class="sr-only">Daftar semua user beserta perannya</caption>
        <thead>
            <tr>
                <th scope="col">Nama</th>
                <th scope="col">Email</th>
                <th scope="col">Proyek</th>
                <th scope="col">Bid</th>
                <th scope="col">Peran</th>
                <th scope="col">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($users as $u)
                @php($diriSendiri = $u->id === auth()->id())
                <tr>
                    <td>{{ $u->name }}</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->projects_count }}</td>
                    <td>{{ $u->bids_count }}</td>
                    <td>
                        @if ($diriSendiri)
                            {{ $u->role }} <span class="muted">(kamu)</span>
                        @else
                            <form class="inline" method="POST" action="{{ route('admin.users.role', $u) }}">
                                @csrf
                                @method('PATCH')
                                <label class="sr-only" for="role-{{ $u->id }}">Peran {{ $u->name }}</label>
                                <select id="role-{{ $u->id }}" name="role">
                                    <option value="client" @selected($u->role === 'client')>client</option>
                                    <option value="developer" @selected($u->role === 'developer')>developer</option>
                                    <option value="admin" @selected($u->role === 'admin')>admin</option>
                                </select>
                                <button class="sm sec" type="submit">Simpan</button>
                            </form>
                        @endif
                    </td>
                    <td>
                        @unless ($diriSendiri)
                            <form class="inline" method="POST" action="{{ route('admin.users.destroy', $u) }}"
                                  data-confirm="Hapus user {{ $u->name }}? Proyek dan penawarannya ikut terhapus.">
                                @csrf
                                @method('DELETE')
                                <button class="sm danger" type="submit">Hapus</button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>

<section class="card" aria-labelledby="judul-proyek">
    <h2 id="judul-proyek">Kelola Proyek</h2>
    <p class="muted">{{ $projects->count() }} proyek.</p>

    @if ($projects->isEmpty())
        <p>Belum ada proyek.</p>
    @else
        <table>
            <caption class="sr-only">Daftar semua proyek</caption>
            <thead>
                <tr>
                    <th scope="col">Judul</th>
                    <th scope="col">Klien</th>
                    <th scope="col">Kategori</th>
                    <th scope="col">Bid</th>
                    <th scope="col">Status</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($projects as $p)
                    <tr>
                        <td><a href="{{ route('projects.show', $p) }}">{{ $p->title }}</a></td>
                        <td>{{ $p->client->name }}</td>
                        <td>{{ $p->category->name }}</td>
                        <td>{{ $p->bids_count }}</td>
                        <td><span class="badge {{ $p->isOpen() ? 'open' : 'closed' }}">{{ $p->statusLabel() }}</span></td>
                        <td>
                            <form class="inline" method="POST" action="{{ route('admin.projects.destroy', $p) }}"
                                  data-confirm="Hapus proyek {{ $p->title }}? Semua penawarannya ikut terhapus.">
                                @csrf
                                @method('DELETE')
                                <button class="sm danger" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
@endsection
