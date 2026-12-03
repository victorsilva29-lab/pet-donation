@extends('layouts.app')
@section('title', 'Uso dos dados pessoais | Pet Donation')
@section('content')
<section class="container page-section reading-page">
    <h1 class="section-title">Uso dos dados pessoais</h1>
    <div class="info-card mt-4"><h2 class="h5">Quais informações o sistema utiliza</h2><p>O cadastro utiliza nome, e-mail e senha protegida por hash. Ao pedir uma adoção, sua mensagem, o animal escolhido e o andamento do pedido ficam registrados. Dados técnicos de sessão são usados para manter o acesso à sua conta.</p>
    <h2 class="h5 mt-4">Para que esses dados são usados</h2><p>Essas informações permitem autenticar sua conta, recuperar o acesso, analisar solicitações, controlar reservas e registrar as adoções. O e-mail de recuperação é enviado pelo serviço de e-mail configurado pela ONG.</p>
    <h2 class="h5 mt-4">Quem pode acessar</h2><p>Você acompanha seus próprios pedidos. A equipe administrativa autorizada consulta os dados necessários para gerenciar os cadastros e as adoções. Mensagens de solicitação e e-mails de usuários não são apresentados no catálogo público de animais.</p>
    <h2 class="h5 mt-4">Histórico e responsabilidade</h2><p>O sistema mantém o histórico das solicitações e registra ações administrativas, como aprovações, retiradas e alterações de acesso. Arquivar um pet preserva seu histórico.</p>
    <h2 class="h5 mt-4">Dúvidas sobre seus dados</h2><p>Para solicitar esclarecimentos ou conversar sobre correção e remoção de informações, use o contato oficial da ONG. As informações institucionais são mantidas pela equipe administrativa.</p>
    <a href="{{ route('contact') }}" class="btn btn-outline-primary">Contato da ONG</a></div>
</section>
@endsection
