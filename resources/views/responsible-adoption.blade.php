@extends('layouts.app')
@section('title', 'Adoção responsável | Pet Donation')
@section('content')
<section class="container page-section reading-page">
    <span class="eyebrow">UM COMPROMISSO PARA A VIDA</span><h1 class="section-title mt-2">Adoção responsável</h1>
    <div class="info-card mt-4"><h2 class="h5">Antes de enviar seu pedido</h2><p>Converse com todas as pessoas da casa. Avalie sua rotina, o espaço disponível e os recursos para alimentação, higiene, segurança e acompanhamento veterinário. Um animal precisa de atenção por muitos anos.</p>
    <h2 class="h5 mt-4">Conheça o animal e converse com a equipe</h2><p>Leia a descrição do pet e tire dúvidas sobre comportamento, histórico e cuidados. Na retirada, confirme se as necessidades do animal combinam com a realidade da sua família.</p>
    <h2 class="h5 mt-4">Prepare a chegada</h2><p>Organize um ambiente seguro, com água, alimentação, local para descanso e proteção contra fugas. Planeje a adaptação com calma e siga as orientações da equipe e do profissional veterinário que acompanhará o pet.</p>
    <h2 class="h5 mt-4">Se precisar de ajuda</h2><p>Procure a ONG para conversar sobre dificuldades de adaptação. Não abandone o animal. Seja transparente sobre sua situação para que a equipe possa orientar os próximos passos.</p>
    <a href="{{ route('contact') }}" class="btn btn-outline-primary">Consultar contato da ONG</a></div>
</section>
@endsection
