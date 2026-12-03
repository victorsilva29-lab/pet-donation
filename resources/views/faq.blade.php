@extends('layouts.app')
@section('title', 'Perguntas frequentes | Pet Donation')
@section('content')
<section class="container page-section reading-page">
    <span class="eyebrow">TIRE SUAS DÚVIDAS</span><h1 class="section-title mt-2">Perguntas frequentes</h1>
    <details class="faq-item" open><summary>Como faço para adotar?</summary><p>Crie uma conta de usuário, escolha um pet disponível e envie uma mensagem contando por que deseja adotá-lo. A equipe analisará seu pedido. Enviar uma solicitação não garante a aprovação.</p></details>
    <details class="faq-item"><summary>Quando começam os 7 dias?</summary><p>O prazo começa quando o administrador aprova o pedido. A data e a hora limite, o endereço e as orientações aparecem em “Minhas adoções”. Compareça durante o horário de atendimento da ONG.</p></details>
    <details class="faq-item"><summary>Preciso escolher um horário de visita no site?</summary><p>Não. Após a aprovação, compareça dentro do prazo da reserva e durante o atendimento da ONG. Consulte o contato institucional se tiver dúvidas.</p></details>
    <details class="faq-item"><summary>O que acontece se eu não retirar o pet no prazo?</summary><p>O pedido é cancelado automaticamente e o pet volta a ficar disponível, se não houver outra restrição. Você poderá enviar outro pedido quando o animal estiver disponível.</p></details>
    <details class="faq-item"><summary>Posso desistir?</summary><p>Sim. Enquanto o pedido estiver em análise ou com reserva ativa, use “Desistir da solicitação” em “Minhas adoções”. Uma adoção já concluída deve ser tratada diretamente com a equipe.</p></details>
    <details class="faq-item"><summary>Como a adoção é concluída?</summary><p>Na ONG, você conhece o animal e conversa com a equipe. Com a concordância das partes, o termo é assinado, o pet é entregue e o administrador registra a retirada no sistema.</p></details>
    <details class="faq-item"><summary>Por que um pet está marcado como reservado?</summary><p>Outro pedido foi aprovado e o animal aguarda retirada. Ele não recebe novos pedidos enquanto essa reserva estiver ativa.</p></details>
    <a href="{{ route('contact') }}" class="btn btn-primary mt-4">Falar com a ONG</a>
</section>
@endsection
