@if(\App\Models\Setting::isChristmasSnowEnabled())
<!-- Christmas Ambient Falling Snow Effect -->
<div class="fixed inset-0 pointer-events-none z-30 overflow-hidden select-none" aria-hidden="true" id="christmasSnowContainer">
    @for ($i = 0; $i < 38; $i++)
        <i class="fas fa-snowflake animate-snow-fall text-sky-200/75 drop-shadow-[0_1px_2px_rgba(15,23,42,0.18)]"
           style="left: {{ rand(1, 99) }}%; font-size: {{ rand(9, 20) }}px; opacity: {{ rand(30, 80) / 100 }}; animation-duration: {{ rand(7, 16) }}s; animation-delay: {{ rand(0, 12) }}s;"></i>
    @endfor
</div>
@endif
