<?php

namespace App\Services\Support\Portal;

use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\Support\Ticket;
use App\Services\Accounts\CustomerAreaUrls;
use App\Services\Billing\Portal\PortalPages;
use Illuminate\Contracts\Database\Eloquent\Builder as BuilderContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Müşteri alanındaki destek sekmesinin talep okuması. Bir müşterinin talepleri, müşteri kaydına bağlı olanlar ile (hesabın
 * e-postası doğrulanmış olduğundan) o e-postayla açılmış genel form/e-posta talepleridir. Başka kimsenin talebi, spam ve
 * silinmiş kayıt hiçbir zaman gelmez; bulunamayan ile başkasına ait talep aynı yanıtı (404) verir.
 */
final class CustomerTickets
{
    public function __construct(private readonly CustomerAreaUrls $area) {}

    /**
     * Müşterinin görebileceği taleplerin sorgusu (en son hareket önde).
     *
     * @return Builder<Ticket>
     */
    public function query(Customer $customer, CustomerAccount $account): Builder
    {
        return Ticket::query()
            ->notSpam()
            ->where(fn (BuilderContract $owned): BuilderContract => $owned
                ->where('customer_id', $customer->getKey())
                ->orWhere('requester_email', mb_strtolower(trim($account->email))))
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id');
    }

    /** Genel kimlikle (ULID) talep; müşterinin değilse null. */
    public function find(Customer $customer, CustomerAccount $account, string $publicId): ?Ticket
    {
        return $this->query($customer, $account)->where('public_id', $publicId)->first();
    }

    /**
     * Talepler sekmesinin bir sayfası: numara, konu, durum, son hareket ve talep adresi.
     *
     * @return LengthAwarePaginator<int, array{id: string, number: string, subject: string, status: array{label: string, variant: string, icon: string}, updated: string, iso: string, href: string}>
     */
    public function page(Customer $customer, CustomerAccount $account, mixed $requested): LengthAwarePaginator
    {
        $total = $this->query($customer, $account)->count();
        $page = PortalPages::clamp($requested, $total);

        $rows = $this->query($customer, $account)
            ->forPage($page, PortalPages::PER_PAGE)
            ->get()
            ->map(fn (Ticket $ticket): array => [
                'id' => $ticket->public_id,
                'number' => $ticket->ticket_no,
                'subject' => $ticket->subject,
                'status' => PortalTicketStatus::describe($ticket->status),
                'updated' => PortalDate::label($ticket->last_activity_at ?? $ticket->created_at),
                'iso' => PortalDate::iso($ticket->last_activity_at ?? $ticket->created_at),
                'href' => $this->area->url('support-ticket', params: ['ticket' => $ticket->public_id]),
            ])
            ->values()
            ->all();

        return PortalPages::paginate($rows, $total, $page, $this->area->url('support'));
    }
}
