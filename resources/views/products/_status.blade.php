@if ($product->stock === 0)
    <span class="inline-block rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700">Habis</span>
@elseif ($product->stock <= $product->min_stock)
    <span class="inline-block rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">Menipis</span>
@else
    <span class="inline-block rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">Aman</span>
@endif
