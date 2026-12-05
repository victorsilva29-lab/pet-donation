<?php

namespace App\Notifications;

use App\Models\Adoption;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdoptionStatusChanged extends Notification
{
    use Queueable;

    public function __construct(public readonly Adoption $adoption) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->adoption->loadMissing('pet');
        $petName = $this->adoption->pet?->name ?? 'pet';
        $message = (new MailMessage)
            ->subject('Atualização da adoção de '.$petName.' - Pet Donation')
            ->greeting('Olá, '.$notifiable->name.'!')
            ->line('A situação da sua solicitação de adoção foi atualizada.')
            ->line('Pet: '.$petName)
            ->line('Situação: '.$this->adoption->statusLabel());

        match ($this->adoption->status) {
            'pending' => $message->line('A ONG recebeu seu pedido e fará a análise. Você também pode acompanhar o andamento na área Minhas adoções.'),
            'reserved' => $this->addReservationDetails($message),
            'approved' => $message->line('A ONG confirmou a assinatura do termo e a entrega do pet. A adoção foi concluída.'),
            'rejected' => $message->line('A ONG encerrou esta solicitação. Você pode consultar outros pets disponíveis no site.'),
            'cancelled' => $this->addCancellationDetails($message),
            'expired' => $message->line('O prazo de sete dias terminou e a reserva foi encerrada. Consulte o catálogo; se o pet estiver disponível, você poderá enviar uma nova solicitação.'),
            default => $message->line('Consulte Minhas adoções para ver os detalhes da solicitação.'),
        };

        return $message
            ->action('Acompanhar minhas adoções', route('user.adocoes'))
            ->salutation('Equipe Pet Donation');
    }

    private function addReservationDetails(MailMessage $message): MailMessage
    {
        if ($this->adoption->reservation_expires_at instanceof CarbonInterface) {
            $deadline = $this->adoption->reservation_expires_at
                ->timezone(Adoption::DISPLAY_TIMEZONE)
                ->format('d/m/Y H:i');
            $message->line('O pet ficará reservado para você por sete dias, até '.$deadline.' (horário de Brasília).');
        }

        if (filled($this->adoption->pickup_location)) {
            $message->line('Local para retirada: '.$this->adoption->pickup_location);
        }

        $message->line('Compareça durante o horário de atendimento informado pela ONG.');

        return $message;
    }

    private function addCancellationDetails(MailMessage $message): MailMessage
    {
        $note = mb_strtolower((string) $this->adoption->admin_note);

        if (str_contains($note, 'outra pessoa adotou este pet')) {
            return $message->line('Este pedido foi encerrado porque outra pessoa concluiu a adoção do pet. Você pode procurar outro companheiro no catálogo.');
        }

        if (str_contains($note, 'desistência solicitada pelo usuário')) {
            return $message->line('Registramos sua desistência desta solicitação. Você pode consultar outros pets disponíveis no site.');
        }

        if (str_contains($note, 'pela ong')) {
            return $message->line('A ONG precisou cancelar esta solicitação porque o pet não está mais disponível. Consulte o catálogo para conhecer outros animais.');
        }

        return $message->line('A solicitação foi cancelada pela ONG. Para mais informações, entre em contato com a instituição pelos canais informados no site.');
    }
}
