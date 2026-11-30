@extends('layouts.app')

@section('title', 'Ubah Proyek')

@section('content')
<section class="card" aria-labelledby="judul-form">
    <h1 id="judul-form">Ubah Proyek</h1>

    <form method="POST" action="{{ route('projects.update', $project) }}" novalidate>
        @csrf
        @method('PUT')

        @include('projects._form', ['project' => $project])

        <p>
            <button type="submit">Simpan Perubahan</button>
            <a class="btn sec" href="{{ route('projects.show', $project) }}">Batal</a>
        </p>
    </form>
</section>
@endsection
