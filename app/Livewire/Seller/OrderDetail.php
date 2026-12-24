<?php

namespace App\Livewire\Seller;

use App\Actions\Order\UpdateSubOrderStatus;
use App\Enums\SubOrderStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\SubOrder;
use App\Payments\PaymentException;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class OrderDetail extends Component
{
    #[Locked]
    public SubOrder $subOrder;

    public string $cargoCompany = '';

    public string $trackingNumber = '';

    public function mount(): void
    {
        $this->authorize('view', $this->subOrder);
    }

    public function prepare(UpdateSubOrderStatus $updateStatus): void
    {
        $this->changeStatus($updateStatus, SubOrderStatus::Preparing);
    }

    public function ship(UpdateSubOrderStatus $updateStatus): void
    {
        $this->validate([
            'cargoCompany' => ['required', 'string', 'max:100'],
            'trackingNumber' => ['required', 'string', 'alpha_dash:ascii', 'max:50'],
        ], attributes: ['cargoCompany' => 'Kargo firması', 'trackingNumber' => 'Takip numarası']);

        $this->changeStatus($updateStatus, SubOrderStatus::Shipped);
    }

    public function deliver(UpdateSubOrderStatus $updateStatus): void
    {
        $this->changeStatus($updateStatus, SubOrderStatus::Delivered);
    }

    public function cancel(UpdateSubOrderStatus $updateStatus): void
    {
        $this->changeStatus($updateStatus, SubOrderStatus::Cancelled);
    }

    public function render(): View
    {
        $this->subOrder->loadMissing(['order.user', 'items.variant.product.media', 'items.returnRequest']);

        return view('livewire.seller.order-detail')->title("Sipariş {$this->subOrder->order->order_number}");
    }

    private function changeStatus(UpdateSubOrderStatus $updateStatus, SubOrderStatus $status): void
    {
        $this->authorize('update', $this->subOrder);

        try {
            $updateStatus->handle($this->subOrder, $status, $this->cargoCompany ?: null, $this->trackingNumber ?: null);
        } catch (InvalidStatusTransitionException|PaymentException $exception) {
            Flux::toast(variant: 'danger', text: $exception->getMessage());
            $this->subOrder->refresh();

            return;
        }

        $this->subOrder->refresh();
        Flux::toast(variant: 'success', text: "Sipariş durumu: {$status->label()}. Müşteriye haber verildi.");
    }
}
