<?php

namespace App\Services\Reports;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Options as CsvOptions;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Siparişleri Excel veya CSV dosyasına yazar.
 */
class OrderExporter
{
    private const HEADINGS = ['Sipariş no', 'Tarih', 'Müşteri', 'E-posta', 'Şehir', 'Satıcılar', 'Ara toplam', 'İndirim', 'Kargo', 'Toplam', 'Ödeme durumu'];

    /**
     * @param  Builder<Order>  $orders
     * @param  'xlsx'|'csv'  $format
     * @return string geçici dosyanın yolu
     */
    public function export(Builder $orders, string $format): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'siparis');
        $writer = $format === 'csv' ? new CsvWriter($this->csvOptions()) : new XlsxWriter;

        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(self::HEADINGS));

        // Parça parça okunur; sipariş sayısı artsa da bellek dolmaz.
        foreach ($orders->with(['user', 'subOrders.seller'])->lazyById(200) as $order) {
            $writer->addRow(Row::fromValues($this->row($order)));
        }

        $writer->close();

        return $path;
    }

    /**
     * @return list<string|float>
     */
    private function row(Order $order): array
    {
        return [
            $order->order_number,
            (string) $order->created_at?->format('d.m.Y H:i'),
            $this->safe($order->user->name ?? 'Silinmiş hesap'),
            $this->safe($order->user->email ?? ''),
            $this->safe($order->address['city']),
            $this->safe($order->subOrders->pluck('seller.store_name')->join(', ')),
            (float) $order->subtotal,
            (float) $order->discount,
            (float) $order->shipping,
            (float) $order->total,
            $order->payment_status->label(),
        ];
    }

    /**
     * "=" gibi işaretlerle başlayan bir ad Excel'de formül olarak çalışmasın.
     */
    private function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'{$value}" : $value;
    }

    private function csvOptions(): CsvOptions
    {
        // Türkçe Excel sütunları noktalı virgülle ayırır.
        $options = new CsvOptions;
        $options->FIELD_DELIMITER = ';';

        return $options;
    }
}
