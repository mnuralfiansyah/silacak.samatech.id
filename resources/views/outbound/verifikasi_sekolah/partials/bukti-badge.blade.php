@php($receiptStatus = \App\Models\CustomerOrder::BUKTI_TERIMA_STATUSES[$co->status_bukti_terima])
<span class="receipt-badge receipt-{{ $receiptStatus['tone'] }}">
  <i class="{{ $receiptStatus['icon'] }}" aria-hidden="true"></i> {{ $receiptStatus['label'] }}
</span>
