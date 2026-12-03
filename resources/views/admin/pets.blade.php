@extends('layouts.app')
@section('title', 'Gerenciar pets | Pet Donation')
@section('content')
<section class="container page-section">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3"><div><span class="eyebrow">ADMINISTRAÇÃO</span><h1 class="section-title mt-2">Gerenciar pets</h1></div><button class="btn btn-orange" onclick="alert('O formulário será conectado ao banco de dados posteriormente.')">+ Cadastrar pet</button></div>
    <div class="table-responsive bg-white rounded-4 shadow-sm p-3 mt-4">
        <table class="table align-middle"><thead><tr><th>Nome</th><th>Categoria</th><th>Idade</th><th>Status</th><th>Ações</th></tr></thead><tbody>
        @foreach($pets as $pet)<tr><td>{{ $pet['nome'] }}</td><td>{{ $pet['tipo'] }}</td><td>{{ $pet['idade'] }}</td><td><span class="status status-ok">Disponível</span></td><td><button class="btn btn-sm btn-outline-primary" onclick="alert('Edição será implementada posteriormente.')">Editar</button> <button class="btn btn-sm btn-outline-danger" onclick="alert('Exclusão será implementada posteriormente.')">Excluir</button></td></tr>@endforeach
        </tbody></table>
    </div>
</section>
@endsection
