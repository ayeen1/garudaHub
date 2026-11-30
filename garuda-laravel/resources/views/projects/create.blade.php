@extends('layouts.app')

@section('title', 'Pasang Proyek')

@section('content')
<section class="card" aria-labelledby="judul-form">
    <h1 id="judul-form">Pasang Proyek Baru</h1>

    <form method="POST" action="{{ route('projects.store') }}" novalidate>
        @csrf

        @include('projects._form', ['project' => null])

        <p>
            <button type="submit">Pasang Proyek</button>
            <a class="btn sec" href="{{ route('projects.index') }}">Batal</a>
        </p>
    </form>
</section>
@endsection
