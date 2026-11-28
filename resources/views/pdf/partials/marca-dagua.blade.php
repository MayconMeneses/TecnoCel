    @if ($watermark)
        <div class="marca-dagua" style="top: {{ $watermark['top'] }}mm; left: {{ $watermark['left'] }}mm;"><img src="{{ $watermark['uri'] }}" alt="" style="width: {{ $watermark['width'] }}mm; height: {{ $watermark['height'] }}mm;"></div>
    @endif
